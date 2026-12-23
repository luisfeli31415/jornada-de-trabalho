<?php
// Sprint 09 — dados salariais só no escopo do admin, fora dos relatórios de ponto e snapshots comuns.
const SALARY_NOTICE='2026-12-v1';
function salaryAvailable(){
    global $config;
    return in_array($config['ambiente']??'',['dev','teste'],true)||($config['salario_publico']??false)===true;
}
function salaryEnabled(){
    global $role,$cid;
    if($role!=='admin'||!$cid||!salaryAvailable()) return false;
    return (bool)(one('SELECT enabled FROM salary_policy WHERE cid=? AND notice_version=?',$cid,SALARY_NOTICE)['enabled']??0);
}
function changeSalaryPolicy($action){
    global $role,$cid,$sqlite,$returnTo;
    check($role==='admin'&&$cid,'Acesso negado.');
    check(salaryAvailable(),'Este recurso ainda não está disponível.');
    $on=$action==='salary_enable';
    if($on){
        check(($_POST['notice']??null)===SALARY_NOTICE,'Leia e confirme o aviso de privacidade.');
        $sql=$sqlite?'ON CONFLICT(cid) DO UPDATE SET enabled=excluded.enabled,notice_version=excluded.notice_version,updated=excluded.updated'
              :'ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),notice_version=VALUES(notice_version),updated=VALUES(updated)';
        query('INSERT INTO salary_policy(cid,enabled,notice_version,updated) VALUES(?,?,?,?) '.$sql,$cid,1,SALARY_NOTICE,gmdate('Y-m-d H:i:s'));
    }else query('UPDATE salary_policy SET enabled=0,updated=? WHERE cid=?',gmdate('Y-m-d H:i:s'),$cid);
    audit($on?'salary_enable':'salary_disable',0);
    $returnTo='#salario-empresa';
    return $on?'Demonstrativo salarial ativado.':'Demonstrativo salarial desativado. Valores anteriores ficam restritos e não aparecem nos relatórios.';
}
function salaryCents($raw){
    if(preg_match('/^([0-9]{1,3}(?:\\.[0-9]{3}){1,2})(?:,([0-9]{1,2}))?$/D',$raw,$m)){
        $whole=str_replace('.','',$m[1]); $decimal=$m[2]??'';
    }else{
        check(preg_match('/^([0-9]{1,7})(?:[.,]([0-9]{1,2}))?$/D',$raw,$m),'Informe o salário em reais, por exemplo 2500,00.');
        $whole=$m[1]; $decimal=$m[2]??'';
    }
    $value=(int)$whole*100+(int)str_pad($decimal,2,'0');
    check($value>0&&$value<=999999999,'Salário deve estar entre R$ 0,01 e R$ 9.999.999,99.');
    return $value;
}
function changeMonthlySalary($action,$id,$month){
    global $cid,$sqlite;
    check(salaryEnabled(),'Demonstrativo indisponível.');
    member($id);
    if($action==='salary_clear'){
        query('DELETE FROM salary_months WHERE cid=? AND subject=? AND period_key=?',$cid,$id,$month);
        query('DELETE FROM salary_modes WHERE cid=? AND subject=? AND period_key=? AND version_no=0',$cid,$id,$month);
        audit('salary_clear',$id);
        return salaryProfile($id)?'Este mês volta a usar o salário base do cadastro. Versões já fechadas foram preservadas.':'Valores deste mês removidos; versões já fechadas foram preservadas.';
    }
    $mode=payModeField();
    $value=salaryCents(field('salary',25));
    $divisor=number('divisor',744);
    check($divisor>=1,'Informe o divisor mensal em horas, de 1 a 744.');
    $sql=$sqlite?'ON CONFLICT(cid,subject,period_key) DO UPDATE SET salary_cents=excluded.salary_cents,divisor_hours=excluded.divisor_hours'
        :'ON DUPLICATE KEY UPDATE salary_cents=VALUES(salary_cents),divisor_hours=VALUES(divisor_hours)';
    query('INSERT INTO salary_months(cid,subject,period_key,salary_cents,divisor_hours) VALUES(?,?,?,?,?) '.$sql,$cid,$id,$month,$value,$divisor);
    query('DELETE FROM salary_modes WHERE cid=? AND subject=? AND period_key=? AND version_no=0',$cid,$id,$month);
    query('INSERT INTO salary_modes(cid,subject,period_key,version_no,pay_mode,discount_cents) VALUES(?,?,?,0,?,0)',$cid,$id,$month,$mode);
    audit('salary_save',$id);
    return 'Valores deste mês salvos.';
}
function salaryExtra($base,$divisor,$mins,$bonus){
    $den=$divisor*6000;
    return intdiv($base*$mins*(100+$bonus)+intdiv($den,2),$den);
}
function salaryData($id,$month,$version,$r){
    global $cid;
    if(!salaryEnabled()) return null;
    if($version){
        $c=one('SELECT salary_cents,divisor_hours,extra_cents FROM salary_closures WHERE cid=? AND subject=? AND period_key=? AND version_no=?',$cid,$id,$month,$version);
        if(!$c) return null;
        $m=one('SELECT pay_mode,discount_cents FROM salary_modes WHERE cid=? AND subject=? AND period_key=? AND version_no=?',$cid,$id,$month,$version);
        return $c+['pay_mode'=>payMode($m['pay_mode']??'clt'),'discount_cents'=>(int)($m['discount_cents']??0),'source'=>'version'];
    }
    $base=one('SELECT salary_cents,divisor_hours FROM salary_months WHERE cid=? AND subject=? AND period_key=?',$cid,$id,$month);
    if($base){
        $m=one('SELECT pay_mode FROM salary_modes WHERE cid=? AND subject=? AND period_key=? AND version_no=0',$cid,$id,$month);
        $base['pay_mode']=$m['pay_mode']??'clt';$source='month';
    }else{
        $base=salaryProfile($id);
        if(!$base) return null;
        $source='profile';
    }
    return salaryCompute($base,$r)+['source'=>$source];
}
function freezeSalary($id,$month,$version,$r){
    global $cid;
    if($s=salaryData($id,$month,0,$r)){
        query('INSERT INTO salary_closures(cid,subject,period_key,version_no,salary_cents,divisor_hours,extra_cents) VALUES(?,?,?,?,?,?,?)',
            $cid,$id,$month,$version,(int)$s['salary_cents'],(int)$s['divisor_hours'],(int)$s['extra_cents']);
        query('INSERT INTO salary_modes(cid,subject,period_key,version_no,pay_mode,discount_cents) VALUES(?,?,?,?,?,?)',
            $cid,$id,$month,$version,$s['pay_mode'],(int)$s['discount_cents']);
    }
}
function salaryNoticeForm(){
    echo '<p>O salário é um dado pessoal de acesso restrito ao administrador da empresa. Informe só o valor necessário para estimar o mês. Não inclua CPF, dados bancários ou informações de folha nos campos de jornada.</p>';
    echo '<p>Avise a equipe sobre o uso, restrinja o acesso aos demonstrativos e compartilhe cada arquivo só com quem pode recebê-lo. Desligar oculta os demonstrativos e suspende o cálculo. Os valores em revisão e as versões fechadas são preservados; o administrador pode remover o valor em revisão do mês.</p>';
    echo '<p class="muted">Este aviso de privacidade não substitui a definição da base legal, a política de retenção nem as obrigações da empresa. <a href="https://www.planalto.gov.br/ccivil_03/_ato2015-2018/2018/lei/l13709compilado.htm">Consultar a LGPD</a>.</p>';
    form('salary_enable',[],'stack');
    echo '<label class="remember-choice"><input type="checkbox" name="notice" value="'.SALARY_NOTICE.'" required> Li o aviso e quero ativar para a empresa.</label>';
    submit('Confirmar e ativar');
}
function salarySettings(){
    global $role,$cid;
    if($role!=='admin'||!$cid||!salaryAvailable()) return;
    $enabled=salaryEnabled();
    echo '<section id="salario-empresa" class="panel-host"><details class="panel"><summary><span class="panel-title">Demonstrativo de valores</span><small>'.($enabled?'Ativado · salário-base e extras estimados':'Opcional · desligado').'</small></summary>';
    if(salaryEnabled()){
        echo '<ol class="salary-howto"><li><b>Inclua o salário base</b> de cada pessoa no quadro da equipe, em <b>Incluir salário base</b>. Vale para todos os meses.</li><li><b>Escolha o tipo</b>: registrado (salário + horas extras) ou prestador de serviço (valor mensal com desconto das horas não cumpridas).</li><li><b>No acompanhamento mensal</b>, o demonstrativo calcula sozinho. Se um mês for diferente, ajuste só aquele mês.</li></ol>';
        echo '<p class="muted">Ao desativar, valores e demonstrativos deixam de ser exibidos; versões fechadas não são apagadas.</p>';
        form('salary_disable');submit('Desativar demonstrativos','ghost');
    }else{
        echo '<p>Estime o valor do mês a partir das horas: salário + horas extras para quem é registrado, ou valor mensal com desconto das horas não cumpridas para prestador de serviço. Não substitui a folha.</p><p class="muted">Você também pode ativar direto no quadro da equipe, em <b>Incluir salário base</b>: o aviso de privacidade aparece no mesmo passo.</p>';
        echo '<button type="button" data-salary-open hidden>Ler aviso e ativar</button>';
        echo '<dialog data-salary-dialog aria-labelledby="salary-dialog-title"><h2 id="salary-dialog-title">Privacidade e LGPD</h2>';
        salaryNoticeForm();
        echo '<form method="dialog"><button class="ghost">Cancelar</button></form></dialog>';
        echo '<details data-salary-fallback><summary>Ler aviso de privacidade e ativar</summary>';
        salaryNoticeForm();
        echo '</details>';
    }
    echo '</details></section>';
}
function salaryTotals($s,$r){
    $base=(int)$s['salary_cents'];$extra=(int)$s['extra_cents'];$hours=(int)$s['divisor_hours'];$sum=$r['sum'];
    $mode=payMode($s['pay_mode']??'clt');
    echo '<p class="pay-mode-tag">Tipo: <b>'.h(PAY_MODES[$mode][0]).'</b></p>';
    if($mode==='prestador'){
        $missing=salaryMissing($r);$discount=(int)($s['discount_cents']??0);
        echo '<dl class="salary-lines is-prestador"><div><dt>Horas previstas</dt><dd>'.hm($sum['expected']).'</dd></div>';
        echo '<div><dt>Horas cumpridas</dt><dd>'.hm($sum['worked']).'</dd></div>';
        echo '<div><dt>Horas não cumpridas</dt><dd>'.hm($missing).'</dd></div>';
        echo '<div><dt>Valor mensal de referência</dt><dd>'.money($base).'</dd></div>';
        echo '<div><dt>Desconto das horas não cumpridas</dt><dd>− '.money($discount).'</dd></div>';
        echo '<div class="salary-total"><dt>Total estimado a pagar</dt><dd>'.money(max(0,$base-$discount)).'</dd></div></dl>';
        echo '<p class="muted">Prestador de serviço: valor por hora = valor mensal ÷ divisor ('.$hours.' h) = '.money(intdiv($base+intdiv($hours,2),$hours)).'. Desconto = horas não cumpridas × valor por hora, arredondado ao centavo. Horas além do previsto compensam faltas dentro do mesmo mês e não são pagas à parte. Estimativa de referência: confira com o contrato.</p>';
        if($sum['pending']) echo '<p class="warn">Este período tem '.pendingDaysLabel((int)$sum['pending']).'. Dias incompletos não somam horas e aumentam o desconto até serem revisados.</p>';
        if(($r['until']??'')<date('Y-m-t',strtotime($r['month'].'-01'))) echo '<p class="warn">Mês parcial. O desconto considera só os dias apurados até '.h(dmy($r['until'])).'.</p>';
        return;
    }
    echo '<dl class="salary-lines"><div><dt>Horas trabalhadas</dt><dd>'.hm($sum['worked']).'</dd></div>';
    echo '<div><dt>Horas extras registradas</dt><dd>'.hm($sum['extra']).'</dd></div>';
    echo '<div><dt>Salário-base mensal informado</dt><dd>'.money($base).'</dd></div>';
    echo '<div><dt>Horas extras estimadas</dt><dd>'.money($extra).'</dd></div>';
    echo '<div class="salary-total"><dt>Total bruto estimado</dt><dd>'.money($base+$extra).'</dd></div></dl>';
    echo '<p class="muted">Extras: salário-base ÷ divisor informado ('.$hours.' h) × horas extras × (100 + '.(int)$r['rules']['bonus'].')%. O salário-base é mostrado integralmente, sem rateio por dias, faltas, descontos, impostos ou benefícios. Este valor não é líquido a receber.</p>';
    if($sum['pending']) echo '<p class="warn">Este período tem '.pendingDaysLabel((int)$sum['pending']).'. Marcações incompletas não entram no cálculo de horas extras.</p>';
    if(($r['until']??'')<date('Y-m-t',strtotime($r['month'].'-01'))) echo '<p class="warn">Mês parcial. A estimativa usa somente as horas apuradas até '.h(dmy($r['until'])).'.</p>';
}
function salaryCard($id,$month,$version,$r){
    if(!salaryEnabled()){
        if(!$version&&salaryAvailable()&&!salaryAccountEnded($id)) echo '<section class="salary-cta screen-only"><div><span class="folio">Valores do mês</span><p><b>Quer estimar quanto pagar neste mês?</b> Inclua o salário base da pessoa: registrado (salário + extras) ou prestador de serviço (desconta horas não cumpridas).</p></div>'.salaryOpenButton((int)$id,'Incluir salário base').'</section>';
        return;
    }
    $data=salaryData((int)$id,$month,$version,$r);
    if($version&&!$data) return;
    $params=['id'=>$id,'month'=>$month];
    echo '<section class="salary-card" id="demonstrativo"><div class="salary-head"><span class="folio">Gestão · valores estimados</span><h2>Demonstrativo mensal estimado</h2><span class="badge note">Não é holerite oficial · acesso administrativo</span></div>';
    if(!$version){
        $src=$data['source']??null;
        if($src==='profile') echo '<p class="salary-source"><span class="badge ok">Do cadastro</span> Usando o salário base da pessoa: <b>'.money((int)$data['salary_cents']).'</b> · '.h(PAY_MODES[$data['pay_mode']][0]).' · divisor '.(int)$data['divisor_hours'].' h. '.salaryOpenButton((int)$id,'Editar salário base','link').'</p>';
        elseif($src==='month') echo '<p class="salary-source"><span class="badge note">Só este mês</span> Este mês usa valores próprios, diferentes do salário base do cadastro.</p>';
        else echo '<p class="salary-source">Ainda sem salário base. '.salaryOpenButton((int)$id,'Incluir no cadastro da pessoa','link').' (vale para todos os meses) ou preencha só para este mês.</p>';
        echo '<details class="salary-month"'.($src?'':' open').'><summary>'.($src==='month'?'Editar os valores deste mês':'Usar valores diferentes só neste mês').'</summary>';
        salaryForm('salary_save',$params,$data,false,'Salvar valores deste mês');
        echo '</details>';
        if($src==='month'){form('salary_clear',$params);submit(salaryProfile((int)$id)?'Voltar a usar o salário base do cadastro':'Remover valores deste mês','ghost');}
    }
    if($data){
        salaryTotals($data,$r);
        echo '<a class="btn ghost" href="?id='.$id.'&amp;month='.h($month).'&amp;v='.$version.'&amp;export=salary_print">Imprimir demonstrativo / salvar PDF</a>';
    }
    echo '</section>';
}
function salaryPrint($id,$month,$version,$r,$label){
    $data=salaryData($id,$month,$version,$r);
    check($data,'Demonstrativo indisponível para este mês.');
    layout('Demonstrativo mensal estimado');
    echo '<p class="screen-only document-actions"><a href="?id='.$id.'&amp;month='.h($month).'&amp;v='.$version.'#demonstrativo">← Voltar ao demonstrativo</a><button type="button" data-print hidden>Imprimir</button><span>Documento privado · Imprimir → Salvar como PDF</span></p><script defer src="'.h(asset('equipe.js')).'"></script>';
    echo '<section class="print salary-card"><header class="sheet-head"><span class="sheet-brand"><img class="sheet-mark" src="'.h(asset('jornada-marca-escura.svg')).'" width="16" height="16" alt="">'.PRODUCT.'</span><span>Demonstrativo mensal estimado</span></header><p class="eyebrow">'.h($label).' · gerado em '.gmdate('d/m/Y H:i').' UTC</p>';
    echo '<h1>'.h(ucfirst(monthLabel($month))).'</h1><p class="sheet-meta">'.h($r['rules']['name'].' · '.$r['name']).'</p>';
    echo '<p class="warn"><strong>Não é holerite oficial.</strong> Não substitui folha de pagamento. Valores brutos estimados para conferência.</p>';
    salaryTotals($data,$r);
    echo '</section>';footer();exit;
}

// Tipo de contratação: registrado (salário + extras) ou prestador (valor mensal, desconta horas não cumpridas).
const PAY_MODES=['clt'=>['Registrado (CLT)','Salário mensal + horas extras estimadas com o adicional da empresa.'],
    'prestador'=>['Prestador de serviço','Valor mensal de referência do contrato. As horas não cumpridas no mês são descontadas.']];
function payMode($m){return is_string($m)&&isset(PAY_MODES[$m])?$m:'clt';}
function payModeField(){
    $m=$_POST['pay_mode']??'';
    check(is_string($m)&&isset(PAY_MODES[$m]),'Escolha o tipo de contratação.');
    return $m;
}
function salaryProfile($id){
    global $cid;
    return one('SELECT salary_cents,divisor_hours,pay_mode FROM salary_profiles WHERE cid=? AND subject=?',$cid,$id)?:null;
}
function salaryMissing($r){return max(0,(int)$r['sum']['expected']-(int)$r['sum']['worked']);}
function salaryDiscount($base,$divisor,$mins){
    $den=$divisor*60;
    return min($base,intdiv($base*$mins+intdiv($den,2),$den));
}
function salaryCompute($base,$r){
    $mode=payMode($base['pay_mode']??'clt');$cents=(int)$base['salary_cents'];$div=(int)$base['divisor_hours'];
    return ['salary_cents'=>$cents,'divisor_hours'=>$div,'pay_mode'=>$mode,
        'extra_cents'=>$mode==='clt'?salaryExtra($cents,$div,(int)$r['sum']['extra'],(int)$r['rules']['bonus']):0,
        'discount_cents'=>$mode==='prestador'?salaryDiscount($cents,$div,salaryMissing($r)):0];
}
function salaryAccountEnded($id){
    global $cid;
    return (bool)one('SELECT subject FROM staff_breaks WHERE cid=? AND subject=? AND resumed IS NULL AND ended<?',$cid,$id,gmdate('Y-m-d'));
}
// Salário base no cadastro da pessoa; na primeira vez, ativa o recurso com o aviso de privacidade no mesmo passo.
function changeSalaryProfile($action){
    global $cid,$sqlite,$returnTo;
    check(salaryAvailable(),'Este recurso ainda não está disponível.');
    $id=number('id',2147483647);
    member($id);
    if($action==='salary_profile_clear'){
        check(salaryEnabled(),'Demonstrativo indisponível.');
        query('DELETE FROM salary_profiles WHERE cid=? AND subject=?',$cid,$id);
        audit('salary_profile_clear',$id);
        $returnTo='#pessoa-'.$id;
        return 'Salário base removido do cadastro. Meses com valores próprios e versões fechadas foram preservados.';
    }
    $mode=payModeField();
    $value=salaryCents(field('salary',25));
    $divisor=number('divisor',744);
    check($divisor>=1,'Informe o divisor mensal em horas, de 1 a 744.');
    if(!salaryEnabled()) changeSalaryPolicy('salary_enable');
    $sql=$sqlite?'ON CONFLICT(cid,subject) DO UPDATE SET salary_cents=excluded.salary_cents,divisor_hours=excluded.divisor_hours,pay_mode=excluded.pay_mode,updated=excluded.updated'
        :'ON DUPLICATE KEY UPDATE salary_cents=VALUES(salary_cents),divisor_hours=VALUES(divisor_hours),pay_mode=VALUES(pay_mode),updated=VALUES(updated)';
    query('INSERT INTO salary_profiles(cid,subject,salary_cents,divisor_hours,pay_mode,updated) VALUES(?,?,?,?,?,?) '.$sql,$cid,$id,$value,$divisor,$mode,gmdate('Y-m-d H:i:s'));
    audit('salary_profile_save',$id);
    $returnTo='#pessoa-'.$id;
    return 'Salário base salvo. O demonstrativo de cada mês já usa este valor.';
}
function salaryForm($action,$fields,$data,$notice,$label){
    form($action,$fields,'stack salary-form');
    if($notice){
        echo '<div class="salary-notice"><p><b>Antes, um aviso de privacidade.</b> Salário é dado pessoal: só o administrador vê. Informe só o valor necessário para a estimativa, avise a equipe sobre o uso e compartilhe os demonstrativos só com quem pode recebê-los. <a href="https://www.planalto.gov.br/ccivil_03/_ato2015-2018/2018/lei/l13709compilado.htm" target="_blank" rel="noopener">Consultar a LGPD</a>.</p>';
        echo '<label class="remember-choice"><input type="checkbox" name="notice" value="'.SALARY_NOTICE.'" required> Li o aviso e quero ativar os valores para a empresa.</label></div>';
    }
    $current=payMode($data['pay_mode']??'clt');
    echo '<fieldset class="pay-modes"><legend>Tipo de contratação</legend>';
    foreach(PAY_MODES as $k=>[$title,$desc]) echo '<label class="pay-mode"><input type="radio" name="pay_mode" value="'.$k.'"'.($current===$k?' checked':'').' required><span><b>'.h($title).'</b><small>'.h($desc).'</small></span></label>';
    echo '</fieldset><div class="salary-fields">';
    input('salary','Valor mensal (R$)',$data?number_format($data['salary_cents']/100,2,',','.'):'','required inputmode="decimal" maxlength="25" placeholder="Ex.: 1.200,00"');
    input('divisor','Divisor mensal (horas)',$data['divisor_hours']??'','type="number" min="1" max="744" step="1" required placeholder="Ex.: 220"');
    echo '</div><p class="muted salary-hint">Valor por hora = valor mensal ÷ divisor. Use o divisor do contrato ou o indicado pela sua contabilidade (ex.: 220 h).</p>';
    submit($label);
}
// Botão que abre o pop-up do salário base da pessoa; sem suporte a pop-up, leva ao cadastro dela no quadro.
function salaryOpenButton($id,$label,$style='btn'){
    return '<button type="button" class="'.($style==='link'?'linkish':'').'" data-dialog-open="sal-'.$id.'" hidden>'.h($label).'</button><a class="salary-open-fallback" data-dialog-fallback="sal-'.$id.'" href="#pessoa-'.$id.'">'.h($label).'</a>';
}
function salaryPersonEntry($p){
    if(!salaryAvailable()) return;
    $id=(int)$p['id'];$on=salaryEnabled();$prof=$on?salaryProfile($id):null;
    $label=$prof?'Salário base · '.money((int)$prof['salary_cents']).' · '.($prof['pay_mode']==='prestador'?'prestador':'registrado'):'Incluir salário base';
    echo '<button type="button" class="salary-open" data-dialog-open="sal-'.$id.'" hidden>'.h($label).'</button>';
    echo '<dialog class="salary-dialog" data-dialog="sal-'.$id.'" aria-labelledby="sal-t-'.$id.'"><div class="salary-dialog-head"><span class="folio">Salário base</span><h2 id="sal-t-'.$id.'">'.h($p['nickname']).'</h2><p>Vale para todos os meses. Se um mês for diferente, ajuste só aquele mês no acompanhamento mensal.</p></div>';
    salaryForm('salary_profile_save',['id'=>$id],$prof,!$on,'Salvar salário base');
    if($prof){form('salary_profile_clear',['id'=>$id],'salary-remove');submit('Remover salário base','ghost');}
    echo '<form method="dialog" class="dialog-close"><button class="ghost">Cancelar</button></form></dialog>';
    echo '<details data-dialog-fallback="sal-'.$id.'"><summary>'.h($label).'</summary>';
    salaryForm('salary_profile_save',['id'=>$id],$prof,!$on,'Salvar salário base');
    if($prof){form('salary_profile_clear',['id'=>$id],'salary-remove');submit('Remover salário base','ghost');}
    echo '</details>';
}
