<?php
// Sprint 18 · C06: o colaborador avisa o gestor sobre um dia pendente do próprio mês.
// O aviso nunca grava em punches nem em previsões: só o gestor corrige. Sem e-mail, SMS ou outro disparo externo.
// Lista fechada de motivos e horário opcional, sem texto livre, para não coletar dados pessoais.
const NOTE_REASONS=[1=>'Esqueci de bater',2=>'Bati errado',3=>'Não trabalhei neste dia'];
const NOTE_STATES=['open'=>'Aguardando o gestor','resolved'=>'Resolvido com ajuste do gestor','dismissed'=>'Conferido pelo gestor sem ajuste'];
function dayNotes($id,$month){
    global $cid;
    $map=[];
    foreach(query('SELECT day_key,reason_code,hint,created,status FROM day_notes WHERE cid=? AND subject=? AND day_key LIKE ?',$cid,$id,$month.'-%') as $n)
        $map[$n['day_key']]=$n;
    return $map;
}
function dayNoteAction(){
    global $role,$uid,$cid,$returnTo;
    check($role==='staff','Acesso negado.');
    $day=field('day',10);
    check(shiftDate($day),'Escolha um dia pendente.');
    $month=substr($day,0,7);
    $returnTo='?month='.$month.'&avisar=1#avisar-gestor';
    $reason=number('reason',3);
    check(isset(NOTE_REASONS[$reason]),'Escolha o motivo do aviso.');
    $hint=field('hint',5,true);
    check($hint===''||preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$hint),'Informe o horário em HH:MM ou deixe em branco.');
    // Mesma apuração do relatório: só dias pendentes, apurados e do próprio colaborador.
    $r=report(member($uid),$month);
    check(!empty($r['days'][$day]['pending']),'Só é possível avisar sobre um dia pendente do seu mês.');
    check(!one('SELECT day_key FROM day_notes WHERE cid=? AND subject=? AND day_key=?',$cid,$uid,$day),'Você já avisou sobre este dia. Aguarde o gestor.');
    query('INSERT INTO day_notes(cid,subject,day_key,reason_code,hint,created,status) VALUES(?,?,?,?,?,?,?)',
        $cid,$uid,$day,$reason,$hint===''?null:$hint,gmdate('Y-m-d H:i:s'),'open');
    audit('day_note',$uid);
    return 'Aviso enviado ao gestor sobre '.dmy($day).'. Seu registro não foi alterado.';
}
// Ajuste ou previsão do gestor naquele dia resolvem o aviso; a marcação original continua no histórico.
function resolveNotes($id,$day,$status='resolved'){
    global $cid;
    if(shiftDate($day)) query("UPDATE day_notes SET status=? WHERE cid=? AND subject=? AND day_key=? AND status='open'",$status,$cid,$id,$day);
}
function dayNoteClose($id){
    global $cid,$returnTo;
    $day=field('day',10);
    check(shiftDate($day)&&one("SELECT day_key FROM day_notes WHERE cid=? AND subject=? AND day_key=? AND status='open'",$cid,$id,$day),'Aviso indisponível.');
    resolveNotes($id,$day,'dismissed');
    audit('note_close',$id);
    $returnTo='?id='.$id.'&month='.substr($day,0,7).'&revisar=1#corrigir-marcacoes';
    return 'Aviso marcado como conferido, sem alterar marcações.';
}
function noteText($n){
    return NOTE_REASONS[(int)$n['reason_code']]??'Aviso';
}
// Painel do colaborador abaixo de "Meu mês".
function staffNotes($r,$notes){
    global $company;
    $open=[];
    foreach($r['days'] as $date=>$d) if($d['pending']&&!isset($notes[$date])) $open[]=$date;
    if(!$open&&!$notes) return;
    echo '<details id="avisar-gestor" class="day-notes panel"'.(($_GET['avisar']??'')==='1'?' open':'').'><summary><span class="panel-title">Avisar o gestor sobre um dia pendente</span><small>'.($open?count($open).(count($open)===1?' dia pendente sem aviso':' dias pendentes sem aviso'):'Nenhum dia pendente sem aviso').($notes?' · '.count($notes).' enviado'.(count($notes)===1?'':'s'):'').'</small></summary>';
    echo '<p class="muted">O aviso não altera seu registro. O gestor confere e, se for o caso, faz o ajuste. Um aviso por dia. Não escreva dados pessoais.</p>';
    if($open){
        form('day_note',[],'inline note-form');
        echo '<label>Dia pendente<select name="day" required>';
        foreach($open as $date) echo '<option value="'.h($date).'">'.dmy($date).'</option>';
        echo '</select></label><label>Motivo<select name="reason" required>';
        foreach(NOTE_REASONS as $k=>$label) echo '<option value="'.$k.'">'.h($label).'</option>';
        echo '</select></label>';
        input('hint','Horário que você lembra (opcional)','','type="time"');
        submit('Enviar aviso');
    }
    if($notes){
        ksort($notes);
        echo '<ul class="note-list">';
        foreach($notes as $date=>$n) echo '<li><b>'.dmy($date).'</b><span>'.h(noteText($n)).($n['hint']?' · '.h($n['hint']):'').'</span><span class="badge '.($n['status']==='open'?'note':'ok').'">'.h(NOTE_STATES[$n['status']]??$n['status']).'</span></li>';
        echo '</ul>';
    }
    echo '</details>';
}
// Fila do gestor no topo do painel, no mesmo estilo dos pedidos de PIN.
function notesPanel(){
    global $cid,$company;
    $where=" FROM day_notes n JOIN accounts a ON a.cid=n.cid AND a.id=n.subject AND a.kind='staff' WHERE n.cid=? AND n.status='open'";
    $count=(int)one('SELECT COUNT(*) AS n'.$where,$cid)['n'];
    if(!$count) return;
    echo '<details class="pin-panel notes-panel"><summary><span aria-hidden="true">●</span> Avisos de dias pendentes ('.$count.')</summary>';
    echo '<p>Enviados pela equipe. O aviso não altera marcações: abra o dia, confira e registre o ajuste, se for o caso.</p>';
    if($count>5) echo '<p>Mostrando os 5 mais antigos.</p>';
    echo '<ul>';
    foreach(query('SELECT n.subject,n.day_key,n.reason_code,n.hint,n.created,a.nickname,a.login'.$where.' ORDER BY n.created,n.subject LIMIT 5',$cid) as $n){
        $href='?id='.(int)$n['subject'].'&amp;month='.substr($n['day_key'],0,7).'&amp;revisar=1&amp;aviso='.h($n['day_key']).'#aviso-'.h($n['day_key']);
        echo '<li><b>'.h($n['nickname']).'</b> · código '.h($n['login']).' · '.dmy($n['day_key']).' · '.h(noteText($n)).($n['hint']?' · '.h($n['hint']):'').' <a href="'.$href.'">Conferir o dia</a></li>';
    }
    echo '</ul></details>';
}
// Dentro de "Corrigir marcações": o aviso aparece no dia e preenche o formulário de inclusão.
function adminNote($id,$date,$n){
    global $company;
    echo '<div class="info day-note" id="aviso-'.h($date).'"><p><b>Aviso do colaborador:</b> '.h(noteText($n)).($n['hint']?' · horário informado '.h($n['hint']):'').' · enviado em '.h(localStamp($n['created'],$company['zone'],false)).'. Não altera marcações.</p>';
    echo '<details'.(($_GET['aviso']??'')===$date?' open':'').'><summary>Incluir marcação com '.($n['hint']?'o horário informado':'este dia preenchido').'</summary>';
    adjustment($id,[],$date.'T'.($n['hint']?:'00:00'));
    echo '</details>';
    form('note_close',['id'=>$id,'day'=>$date],'inline');submit('Marcar aviso como conferido, sem ajuste','ghost');
    echo '</div>';
}
