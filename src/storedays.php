<?php
// Sprint 18 · C02: folga ou feriado da loja para a equipe inteira, integrado à escala da S17.
// Prioridade por dia: Data individual › Ajuste mensal individual › Loja › Semanal individual › Empresa.
// Só altera a previsão em revisão. Batidas, fechamentos e snapshots não são tocados.
function storeDays($from,$to){
    global $cid;
    return query('SELECT day_key,minutes FROM store_days WHERE cid=? AND day_key BETWEEN ? AND ?',$cid,$from,$to)->fetchAll(PDO::FETCH_KEY_PAIR);
}
function storeDayAction($action){
    global $cid,$returnTo;
    $date=field('date');
    check(shiftDate($date),'Informe uma data válida.');
    $returnTo='?month='.substr($date,0,7).'&loja=1#folgas-loja';
    if($action==='store_day_clear'){
        check(one('SELECT day_key FROM store_days WHERE cid=? AND day_key=?',$cid,$date),'Data não encontrada.');
        query('DELETE FROM store_days WHERE cid=? AND day_key=?',$cid,$date);
        audit('store_day_clear',0);
        return 'Folga da loja removida em '.dmy($date).'. A previsão volta à escala de cada pessoa.';
    }
    $minutes=duration('minutes');
    query('DELETE FROM store_days WHERE cid=? AND day_key=?',$cid,$date);
    query('INSERT INTO store_days(cid,day_key,minutes) VALUES(?,?,?)',$cid,$date,$minutes);
    audit('store_day',0);
    return ($minutes?'Expediente reduzido da loja salvo em ':'Loja fechada em ').dmy($date).'. Regras individuais da data continuam valendo.';
}
function storeDaysForm(){
    global $company;
    $month=dashboardMonth();
    $from=$month.'-01';
    $to=date('Y-m-t',strtotime($from.' +2 months'));
    $days=storeDays($from,$to);
    echo '<details id="folgas-loja" class="panel"'.(($_GET['loja']??'')==='1'?' open':'').'><summary><span class="panel-title">Feriados e folgas da loja</span><small>'.($days?count($days).(count($days)===1?' data':' datas').' · '.h(monthLabel($month)).' a '.h(monthLabel(substr($to,0,7))):'Nenhuma data marcada').'</small></summary>';
    echo '<p class="muted">Vale para toda a equipe na data escolhida (0 = loja fechada). Regras individuais da mesma data, na escala ou na previsão do mês, continuam prevalecendo. Mudanças recalculam os meses em revisão; versões fechadas e marcações não mudam.</p>';
    form('store_day',[],'inline store-form');
    input('date','Data','','type="date" required');
    input('minutes','Horas previstas para todos (ex.: 4:00 · 0 = loja fechada)','0','required maxlength="6" autocomplete="off"');
    submit('Salvar data da loja');
    if($days){
        echo '<ul class="store-days">';
        foreach($days as $day=>$min){
            $t=strtotime($day);
            echo '<li class="'.($min?'partial':'closed').'"><span class="sd-date" aria-hidden="true"><b>'.date('d',$t).'</b><small>'.h(['','jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'][(int)date('n',$t)].' · '.['','seg','ter','qua','qui','sex','sáb','dom'][(int)date('N',$t)]).'</small></span><span class="sd-text"><span class="sr">'.dmy($day).' · </span><b>'.($min?hm($min).' previstas':'Loja fechada').'</b><small>'.($min?'Expediente reduzido':'Ninguém tem jornada prevista').'</small></span>';
            form('store_day_clear',['date'=>$day],'inline');submit('Remover','ghost');
            echo '</li>';
        }
        echo '</ul>';
    }
    echo '</details>';
}
