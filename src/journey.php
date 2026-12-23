<?php
require __DIR__.'/rules.php';
require __DIR__.'/shifts.php';
require_once __DIR__.'/tenure.php';
require __DIR__.'/storedays.php';
require __DIR__.'/daynotes.php';
function number($key,$max){
    $s=field($key,10);
    check(ctype_digit($s)&&(int)$s<=$max);
    return (int)$s;
}
// Horas previstas: aceita 8:00, 8h, 8h30, 08:30 ou um número (até 24 = horas; acima = minutos).
function parseDuration($raw){
    $s=strtolower(str_replace(' ','',$raw));
    if(preg_match('/^(\d{1,2})(?::|h)(\d{1,2})?(?:m|min)?$/D',$s,$m)){
        $mm=(int)($m[2]??0);
        check($mm<60,'Os minutos vão de 00 a 59. Exemplo: 8:30.');
        return (int)$m[1]*60+$mm;
    }
    check(preg_match('/^\d{1,4}$/D',$s)===1,'Informe as horas no formato 8:00.');
    return (int)$s<=24?(int)$s*60:(int)$s;
}
function duration($key,$max=1440){
    $v=parseDuration(field($key,10));
    check($v<=$max,'Informe no máximo 24:00 por dia.');
    return $v;
}
function hmInput($min){return sprintf('%d:%02d',intdiv((int)$min,60),(int)$min%60);}
function eventsFor($id,$month){
    global $cid,$company;
    $zone=new DateTimeZone($company['zone']);
    $start=new DateTimeImmutable($month.'-01',$zone);
    $utc=new DateTimeZone('UTC');
    $list=[];
    // Sprint 03: a versão mais recente substitui somente a leitura do original.
    $sql='SELECT p.* FROM punches p WHERE p.cid=? AND p.subject=? AND p.event_type<4 AND p.moment>=? AND p.moment<?
        AND NOT EXISTS (SELECT 1 FROM punches r WHERE r.cid=p.cid AND r.subject=p.subject
        AND r.original_id=COALESCE(p.original_id,p.id) AND r.id>p.id) ORDER BY p.moment,p.id';
    foreach(query($sql,$cid,$id,$start->setTimezone($utc)->format('Y-m-d H:i:s'),$start->modify('+1 month')->setTimezone($utc)->format('Y-m-d H:i:s')) as $p){
        $local=companyTime($p['moment'],$company['zone']);
        $p['local']=$local->format('Y-m-d\TH:i');
        $list[$local->format('Y-m-d')][]=$p;
    }
    return $list;
}
function journeyAction($action){
    global $role,$uid,$cid,$company,$returnTo;
    $now=gmdate('Y-m-d H:i:s');
    $reason='';
    $original=null;
    if($action==='day_note') return dayNoteAction();
    if($action==='punch'){
        check($role==='staff');
        $id=$uid;
        $moment=$now;
        $kind=number('kind',3);
        $last=one('SELECT created,event_type FROM punches WHERE cid=? AND subject=? AND actor=? ORDER BY id DESC LIMIT 1',$cid,$uid,$uid);
        check(!$last||$last['event_type']!=$kind||time()-strtotime($last['created'])>=60,'Marcação repetida em menos de um minuto.');
    }else{
        check($role==='admin');
        if($action==='rules'){
            $plan=[];
            for($i=0;$i<7;$i++) $plan[]=duration("d$i");
            $zone=field('zone');
            check(in_array($zone,DateTimeZone::listIdentifiers(),true));
            query('UPDATE companies SET plan=?,zone=?,pause_min=?,bonus=? WHERE id=?',implode(',',$plan),$zone,number('pause',720),number('bonus',200),$cid);
            audit('rules',0);
            return 'Regras atualizadas.';
        }
        if(in_array($action,['store_day','store_day_clear'],true)) return storeDayAction($action);
        $id=(int)member(number('id',2147483647))['id'];
        if(in_array($action,['end_staff','reopen_staff'],true)) return tenureAction($action,$id);
        if($action==='note_close') return dayNoteClose($id);
        if(in_array($action,['copy_week','shift'],true)) return shiftAction($id,$action);
        if($action!=='adjust') return reportAction($action,$id);
        $reason=field('reason',255);
        $moment=toUtc(field('moment'),$company['zone']);
        $kind=number('kind',4);
        $original=number('original',2147483647)?:null;
        check($kind<4||$original);
        if($original) check(one('SELECT id FROM punches WHERE cid=? AND subject=? AND id=? AND original_id IS NULL',$cid,$id,$original));
        $returnTo='?id='.$id.'&month='.substr(field('moment'),0,7);
        resolveNotes($id,substr(field('moment'),0,10));
        audit('adjust',$id);
    }
    query('INSERT INTO punches(cid,subject,event_type,moment,created,actor,reason,original_id,token) VALUES(?,?,?,?,?,?,?,?,?)',
        $cid,$id,$kind,$moment,$now,$uid,$reason,$original,field('token',64));
    if($kind===4) return 'Marcação desconsiderada. Original preservado no histórico.';
    return EVENTS[$kind].' registrada às '.companyTime($moment,$company['zone'])->format('H:i').' · '.$company['zone'];
}
function token(){return ['token'=>bin2hex(random_bytes(16))];}
function adjustment($id,$p=[],$moment=''){
    form('adjust',['id'=>$id,'original'=>$p['original_id']??$p['id']??0]+token(),'inline');
    echo '<label>Marcação<select name="kind">';
    foreach(EVENTS as $i=>$label) echo '<option value="'.$i.'" '.(($p['event_type']??0)==$i?'selected':'').'>'.$label.'</option>';
    if($p) echo '<option value="4">Desconsiderar batida indevida</option>';
    echo '</select></label>';
    input('moment','Horário local',$p['local']??$moment,'type="datetime-local" required');
    input('reason','Motivo (sem dados pessoais)','','required maxlength="255"');submit('Registrar ajuste');
}
// Sprint 03: a tela sugere a próxima marcação, mas não bloqueia; a ordem é conferida na apuração.
function punchPanel(){
    global $uid,$company,$me;
    $now=companyTime('now',$company['zone']);
    $today=eventsFor($uid,$now->format('Y-m'))[$now->format('Y-m-d')]??[];
    $types=array_map(fn($e)=>(int)$e['event_type'],$today);
    $next=$types===array_slice([0,1,2,3],0,count($types))&&count($types)<4?count($types):-1;
    echo '<section class="punch" id="ponto"><div class="dial"><span class="folio screen-only">Ficha de turno</span><h1>Bater ponto</h1>';
    echo '<p class="punch-ident"><b>'.h($me['nickname']).'</b> · '.h($company['name']).'<br><span>Hoje, <strong>'.$now->format('H:i').'</strong> · hora do servidor</span></p>';
    echo '<div class="ticks-day" aria-hidden="true">';
    foreach(EVENTS as $i=>$label) echo '<i class="'.(in_array($i,$types,true)?'marked':'').'"></i>';
    echo '</div></div><div class="record">';
    if($next>=0){
        echo '<p class="punch-next">Próxima marcação: <b>'.EVENTS[$next].'</b>.</p>';
        form('punch',['kind'=>$next]+token(),'punch-primary');submit('Bater ponto: '.EVENTS[$next]);
    }elseif(count($types)>=4&&$types===[0,1,2,3]) echo '<p>As quatro marcações de hoje já foram registradas. Se precisar de outra, fale com o administrador.</p>';
    else echo '<p class="warn">A sequência de hoje está fora da ordem esperada e ficará pendente para revisão do administrador.</p>';
    echo '<p class="muted">'. $now->format('d/m/Y').' · '.h($company['zone']).'</p>';
    echo '<details class="punch-other"><summary>'.($next>=0?'Escolher outra marcação':'Escolher tipo de marcação').'</summary><div class="punches">';
    foreach(EVENTS as $i=>$label){if($i===$next) continue; form('punch',['kind'=>$i]+token());submit($label,'ghost');}
    echo '</div></details>';
    if($today){
        echo '<h3>Marcações de hoje</h3><ol class="today">';
        foreach($today as $p) echo '<li><b>'.substr($p['local'],11).'</b> '.EVENTS[$p['event_type']].($p['reason']?' <span class="muted">(ajuste)</span>':'').'</li>';
        echo '</ol>';
    }
    if(function_exists('installHint')) installHint();
    echo '<script defer src="'.h(asset('ponto.js')).'"></script>';
    echo '</div></section>';
}
function rulesForm(){
    global $company;
    echo '<details id="regras" class="panel"'.(($_GET['passo']??'')==='jornada'?' open':'').'><summary><span class="panel-title">Regras da empresa</span><small>Jornada prevista · pausa · fuso · adicional</small></summary>';
    echo '<p class="muted">Mudanças recalculam todos os meses em revisão; versões fechadas ficam preservadas.</p>';
    form('rules',[],'rules-form');
    echo '<fieldset class="week-plan"><legend>Jornada prevista por dia <small>horas líquidas · ex.: 8:00 ou 7:20 · 0 = folga</small></legend>';
    foreach(explode(',',$company['plan']) as $i=>$v){
        $min=(int)$v;
        echo '<label class="day-min'.($min===0?' off':'').'"><span>'.['Seg','Ter','Qua','Qui','Sex','Sáb','Dom'][$i].'</span><input name="d'.$i.'" value="'.hmInput($min).'" required maxlength="6" autocomplete="off" data-minutes aria-label="'.['Segunda','Terça','Quarta','Quinta','Sexta','Sábado','Domingo'][$i].' em horas"><output>'.($min===0?'Folga':hm($min)).'</output></label>';
    }
    echo '</fieldset><div class="rules-row">';
    input('pause','Intervalo fixo em minutos · 0 = cada pessoa marca o próprio intervalo',$company['pause_min'],'required inputmode="numeric" pattern="[0-9]{1,3}"');
    input('zone','Fuso horário da loja (ex.: America/Sao_Paulo)',$company['zone'],'required maxlength="64"');
    input('bonus','Adicional de horas extras (%)',$company['bonus'],'required inputmode="numeric" pattern="[0-9]{1,3}"');
    echo '</div>';
    submit('Salvar regras');echo '</details>';
}
function journeyView(){
    global $role;
    if($role==='admin'){rulesForm();storeDaysForm();}
    shiftView();
    reports();
    if($role==='admin') auditView();
}
require __DIR__.'/salary.php';
require __DIR__.'/reports.php';
