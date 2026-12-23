<?php
function report($person,$month,$version=0){
    global $cid,$company;
    $id=$person['id'];
    if($version){
        $row=one('SELECT snapshot FROM closures WHERE cid=? AND subject=? AND period_key=? AND version_no=?',$cid,$id,$month,$version);
        check($row,'Versão indisponível.');
        return json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR);
    }
    $events=eventsFor($id,$month);
    $overrides=query('SELECT day_key,minutes FROM schedules WHERE cid=? AND subject=? AND day_key LIKE ?',$cid,$id,$month.'-%')->fetchAll(PDO::FETCH_KEY_PAIR);
    $plan=explode(',',$company['plan']);
    $today=companyTime('now',$company['zone'])->format('Y-m-d');
    // Dias anteriores ao cadastro sem marcações não geram pendência (data local do registro de auditoria 'hire').
    $hired=one("SELECT MIN(created) AS c FROM audit WHERE cid=? AND subject=? AND action_name='hire'",$cid,$id)['c']??null;
    $since=$hired?companyTime($hired,$company['zone'])->format('Y-m-d'):'';
    // S18: datas da loja (C02) e intervalos fora do vínculo (C03) entram na mesma regra única.
    [$days,$sum]=monthDayTotals($month,$today,$since,$events,$overrides,$plan,(int)$company['pause_min'],shiftMap($month.'-01',$month.'-31',$id)[$id]??[],
        storeDays($month.'-01',$month.'-31'),staffGaps($id));
    $rules=array_intersect_key($company,array_flip(['name','zone','plan','pause_min','bonus']));
    $rate=$person['cents'];
    $amount=estimate($sum['extra'],$rate,$rules['bonus']);
    $name=$person['nickname'].' · '.$person['login'];
    $until=$today;
    $alias=one('SELECT alias_text FROM print_names WHERE cid=? AND subject=?',$cid,$id)['alias_text']??'';
    return compact('alias','name','month','days','rules','rate','amount','sum','until','since');
}
// Regra única de apuração, usada no detalhe individual e no painel da equipe.
// Dias antes do cadastro ou fora do vínculo (C03) só aparecem se tiverem marcações: nunca geram falta.
function monthDayTotals($month,$today,$since,$events,$overrides,$plan,$pause,$slots=[],$store=[],$gaps=[]){
    $days=[];
    $sum=['expected'=>0,'worked'=>0,'extra'=>0,'pending'=>0];
    for($i=1;$i<=date('t',strtotime($month.'-01'));$i++){
        $date=sprintf('%s-%02d',$month,$i);
        if($date>$today) break;
        if(($date<$since||inGap($date,$gaps))&&empty($events[$date])) continue;
        $shift=effectiveShift($date,$slots,$overrides,$plan,$pause,$store);
        $day=dayResult($events[$date]??[],(int)$shift['minutes'],(int)$shift['pause_min']);
        foreach($day as $key=>$value) $sum[$key]+=$value;
        $days[$date]=$day+['events'=>$events[$date]??[]];
    }
    return [$days,$sum];
}
function dashboardMonth(){
    global $company;
    $month=$_GET['month']??'';
    return validMonth($month)?$month:companyTime('now',$company['zone'])->format('Y-m');
}
function reportAction($action,$id){
    global $cid,$uid,$returnTo;
    $month=field('month');
    check(validMonth($month));
    $returnTo="?id=$id&month=$month";
    if($action==='salary_save'||$action==='salary_clear') return changeMonthlySalary($action,$id,$month);
    if($action==='rate'){
        $rate=field('rate',9,true);
        if($rate!==''){check(preg_match('/^([0-9]{1,5})(?:[.,]([0-9]{1,2}))?$/D',$rate,$m),'Informe o valor-hora em reais, por exemplo 15,50.');$rate=(int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');}
        query('UPDATE accounts SET cents=? WHERE cid=? AND id=?',$rate===''?null:$rate,$cid,$id);
        audit('rate',$id);
        return 'Simulação atualizada.';
    }
    if($action==='schedule'){
        $date=field('date');
        check(substr($date,0,7)===$month && date('Y-m-d',strtotime($date)?:0)===$date);
        query('DELETE FROM schedules WHERE cid=? AND subject=? AND day_key=?',$cid,$id,$date);
        if(field('minutes',10,true)!=='') query('INSERT INTO schedules VALUES(?,?,?,?)',$cid,$id,$date,duration('minutes'));
        resolveNotes($id,$date);
        audit('schedule',$id);
        return 'Previsão atualizada.';
    }
    check($action==='close');
    $r=report(member($id),$month);
    check($r['days'],'Mês futuro.');
    $s=$r['sum'];
    // S18 · C01: o formulário envia os totais exibidos. Se mudaram, recusa; com pendência, exige a caixa marcada.
    // Pedidos sem esse campo (formulários anteriores e testes S15/S17) mantêm o comportamento anterior.
    if(isset($_POST['apuracao'])){
        check($_POST['apuracao']===closingKey($s),'A apuração mudou desde que a tela foi aberta. Confira os totais e feche de novo.');
        check(!$s['pending']||($_POST['confirm_pending']??'')==='1','Para fechar com '.pendingDaysLabel($s['pending']).', marque a confirmação.');
    }
    $version=1+(int)one('SELECT MAX(version_no) AS v FROM closures WHERE cid=? AND subject=? AND period_key=?',$cid,$id,$month)['v'];
    query('INSERT INTO closures VALUES(?,?,?,?,?,?,?)',$cid,$id,$month,$version,$uid,gmdate('Y-m-d H:i:s'),json_encode($r,JSON_THROW_ON_ERROR));
    // Totais da versão em tabela própria: a equipe compara sem ler snapshots.
    query('INSERT INTO closure_sums(cid,subject,period_key,version_no,expected,worked,extra,pending,until_day) VALUES(?,?,?,?,?,?,?,?,?)',
        $cid,$id,$month,$version,$s['expected'],$s['worked'],$s['extra'],$s['pending'],$r['until']);
    freezeSalary($id,$month,$version,$r);
    audit('close',$id);
    return "Fechamento v$version salvo · ".pendingDaysLabel($s['pending']).'.';
}
function closingKey($s){
    return implode('-',[(int)$s['expected'],(int)$s['worked'],(int)$s['extra'],(int)$s['pending']]);
}
// Última versão fechada e seus totais, sem snapshot. 'state' compara com a apuração atual.
function lastClosure($id,$month,$now=null){
    global $cid;
    $c=one('SELECT c.version_no,c.created,s.expected,s.worked,s.extra,s.pending FROM closures c LEFT JOIN closure_sums s
        ON s.cid=c.cid AND s.subject=c.subject AND s.period_key=c.period_key AND s.version_no=c.version_no
        WHERE c.cid=? AND c.subject=? AND c.period_key=? ORDER BY c.version_no DESC LIMIT 1',$cid,$id,$month);
    return $c?$c+['state'=>closureState($c,$now)]:null;
}
function closureState($c,$now){
    if($now===null||$c['expected']===null) return 'unknown';
    foreach(['expected','worked','extra','pending'] as $k) if((int)$c[$k]!==(int)$now[$k]) return 'changed';
    return 'same';
}
// Texto informativo: diz qual versão existe e se os totais atuais ainda são os mesmos, sem afirmar conferência.
function closureNote($c,$zone,$short=false){
    $when=companyTime($c['created'],$zone)->format($short?'d/m':'d/m/Y');
    $base='v'.(int)$c['version_no'].' em '.$when;
    return match($c['state']){
        'same'=>$base.($short?' · totais iguais aos atuais':' · os totais atuais ainda são iguais aos dessa versão'),
        'changed'=>$base.($short?' · totais mudaram depois':' · os totais atuais mudaram depois dessa versão'),
        default=>$base.($short?'':' · versão anterior à comparação de totais'),
    };
}
function money($v){return $v===null?'Sem valor-hora':'R$ '.number_format($v/100,2,',','.');}
function statBox($label,$value,$hint=''){
    echo '<div class="stat"><span>'.h($label).'</span><strong>'.h($value).'</strong>'.($hint!==''?'<small>'.h($hint).'</small>':'').'</div>';
}
function pendingDaysLabel($n){
    return $n.($n==1?' dia pendente':' dias pendentes');
}
function totals($r,$interactive=false){
    $s=$r['sum'];$rules=$r['rules'];
    echo '<h2>Resumo mensal de jornada · '.h(monthLabel($r['month'])).'</h2><p><strong>'.h($interactive?$rules['name']:$rules['name'].' / '.$r['name']).'</strong> · apurado até '.h(dmy($r['until'])).(($r['since']??'')>$r['month'].'-01'?' · acompanhado desde o cadastro em '.h(dmy($r['since'])):'').'</p>';
    echo '<div class="stats">';
    statBox('Previsto',hm($s['expected']),$s['expected'].' min');
    statBox('Registrado',hm($s['worked']),$s['worked'].' min');
    statBox('Diferença',hm($s['worked']-$s['expected']),($s['worked']-$s['expected']).' min');
    statBox('Extras',hm($s['extra']),$s['extra'].' min');
    statBox('Dias pendentes',(string)$s['pending']);
    echo '</div>';
    if($s['pending']) echo '<details class="warn advice"><summary>Revise os dias pendentes · Saiba mais</summary><p><b>Dados incompletos:</b> '.pendingDaysLabel($s['pending']).'. Dias incompletos, fora de sequência, com pausa divergente ou com virada de data não somam horas e a estimativa pode estar abaixo do real até a revisão.</p></details>';
    $amount=$r['amount'];$rateText=$r['rate']?money($r['rate']).' por hora':'informe o valor-hora para estimar';
    // Sem valor-hora, o gestor vê a estimativa pelo salário base; nada disso é gravado nem aparece ao colaborador.
    if($interactive&&!$r['rate']&&($GLOBALS['role']??'')==='admin'&&!(int)($_GET['v']??0)&&(int)($_GET['id']??0)&&function_exists('salaryData')){
        $sd=salaryData((int)$_GET['id'],$r['month'],0,$r);
        if($sd&&$sd['pay_mode']==='clt'){$amount=(int)$sd['extra_cents'];$rateText='pelo salário base: '.money($sd['salary_cents']).' ÷ '.(int)$sd['divisor_hours'].' h = '.money((int)round($sd['salary_cents']/max(1,$sd['divisor_hours']))).' por hora';}
        elseif($sd){$amount=null;$rateText='prestador de serviço: horas extras compensam horas não cumpridas, veja o demonstrativo abaixo';}
    }
    echo '<div class="estimate"><div><span class="folio">Estimativa de horas extras</span><strong class="estimate-value">'.($amount===null&&isset($sd)&&$sd?'Ver demonstrativo':money($amount)).'</strong><span class="estimate-sub">'.hm($s['extra']).' de extras · '.h($rateText).' · adicional de '.(int)$rules['bonus'].'%</span></div>';
    echo '<details class="advice"><summary>Como calculamos</summary><p>Fórmula: soma dos excedentes diários ('.$s['extra'].' min) × valor-hora ('.money($r['rate']).') × (100 + '.(int)$rules['bonus'].') ÷ 6000, arredondada uma vez ao centavo. Sem compensação entre dias. Fuso '.h($rules['zone']).' · pausa padrão da empresa '.($rules['pause_min']?(int)$rules['pause_min'].' min fixa':'flexível').'.</p></details></div>';
    echo '<p class="fineprint"><b>Uso para conferência.</b> Não substitui registro oficial de ponto, folha de pagamento, holerite, documentos ou sistemas oficiais nem obrigações trabalhistas.</p>';
}
function monthLabel($m){
    static $names=['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
    return $names[(int)substr($m,5,2)-1].' de '.substr($m,0,4);
}
// S18 · C04: rótulo curto para telas estreitas; o nome acessível continua por extenso.
function monthShort($m){
    return mb_substr(monthLabel($m),0,3).' '.substr($m,0,4);
}
function monthLink($href,$m,$prev){
    $long=monthLabel($m);
    echo '<a href="'.$href.'" aria-label="'.($prev?'Mês anterior: ':'Próximo mês: ').h($long).'"><span class="m-long">'.($prev?'← ':'').h($long).($prev?'':' →').'</span><span class="m-short" aria-hidden="true">'.($prev?'← ':'').h(monthShort($m)).($prev?'':' →').'</span></a>';
}
function lines($r,$chronological=false){
    yield ['Data','Situação','Marcações locais','Previsto (min)','Registrado (min)','Diferença','Extras (min)'];
    $days=$r['days'];
    // Pendentes primeiro, depois ordem cronológica.
    if($chronological) ksort($days);
    else uksort($days,fn($a,$b)=>[$days[$b]['pending'],$a]<=>[$days[$a]['pending'],$b]);
    foreach($days as $date=>$d){
        $marks=[];
        foreach($d['events'] as $p) $marks[]=EVENTS[$p['event_type']].' '.substr($p['local'],11).($p['reason']?' *':'');
        yield [$date,$d['pending']?'Pendente':'OK',implode(' / ',$marks),$d['expected'],$d['worked'],$d['worked']-$d['expected'],$d['extra']];
    }
}
function tableReport($r,$interactive=false){
    global $role;
    totals($r,$interactive);
    if($interactive){
        echo '<nav class="strip" aria-label="Ir ao dia apurado"><strong>Dias apurados</strong> <small>! Pendente · ✓ Sem pendência · – Sem jornada prevista</small><div>';
        foreach($r['days'] as $date=>$day){
            $off=!$day['expected'] && empty($day['events']);
            [$class,$symbol,$label]=$day['pending']?['alert-day','!','Pendente']:
                ($off?['off-day','–','Sem jornada prevista']:['','✓','Sem pendência']);
            $dayNumber=substr($date,8,2);
            echo '<a href="#dia-'.h($date).'" class="'.$class.'" aria-label="Dia '.$dayNumber.' · '.$label.'">'.$dayNumber.' '.$symbol.'</a>';
        }
        echo '</div></nav>';
    }
    echo '<div class="scroll"'.($interactive?' tabindex="0" role="region" aria-label="Jornada por dia"':'').'><table><thead><tr><th>Data</th><th>Situação</th><th>Marcações locais</th><th>Previsto</th><th>Registrado</th><th>Diferença</th><th>Extras</th></tr></thead><tbody>';
    foreach(lines($r,$role==='staff' && $interactive) as $i=>$line){
        if(!$i) continue;
        [$date,$state,$marks,$exp,$worked,$diff,$extra]=$line;
        $wd=['','seg','ter','qua','qui','sex','sáb','dom'][(int)date('N',strtotime($date))];
        echo '<tr id="dia-'.h($date).'"'.($state==='Pendente'?' class="pending"':'').'><td>'.h(substr($date,8,2).'/'.substr($date,5,2)).' <span class="muted">'.$wd.'</span></td><td>'.badge($state==='OK',$state,$state).'</td><td>'.h($marks?:'—').'</td>';
        foreach([$exp,$worked,$diff,$extra] as $v) echo '<td class="num">'.hm($v).'</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div><p class="muted">* Ajuste manual com motivo registrado no histórico.</p>';
}
function csvRow($file,$line){
    foreach($line as &$v) if(is_string($v)&&preg_match('/^[\s\p{Z}\p{Cf}]*[=+@-]/u',$v)) $v="'".$v;
    fputcsv($file,$line,';','"','');
}
function exportReport(){
    if(($_GET['export']??'')==='salary_print') check(salaryEnabled(),'Demonstrativo indisponível.');
    $a=member((int)($_GET['id']??0));
    $month=$_GET['month']??'';
    check(validMonth($month));
    $v=(int)($_GET['v']??0);
    $r=report($a,$month,$v);
    $label=$v?"Versão $v":'Em revisão';
    if(in_array($_GET['export'],['print','salary_print','pdf'],true)&&($r['alias']??'')!=='') $r['name']=$r['alias'].' · '.$r['name'];
    if($_GET['export']==='salary_print') salaryPrint((int)$a['id'],$month,$v,$r,$label);
    if($_GET['export']==='pdf'){
        require_once __DIR__.'/pdf.php';
        $pdf=monthPdf($r,$label);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="jornada-'.$month.'-v'.$v.'.pdf"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }
    if($_GET['export']==='print'){
        layout('Resumo mensal de jornada');
        echo '<p class="screen-only warn">Use o menu do navegador: Imprimir → Salvar como PDF. O arquivo contém informações privadas; restrinja sua circulação.</p>';
        echo '<p class="screen-only document-actions"><a href="?id='.(int)$a['id'].'&amp;month='.h($month).'&amp;v='.$v.'#documentos">← Voltar ao mês</a><button type="button" data-print hidden>Imprimir</button></p><script defer src="'.h(asset('equipe.js')).'"></script>';
        echo '<section class="print"><p class="eyebrow">Resumo mensal · '.h($label).' · gerado em '.h(localStamp(gmdate('Y-m-d H:i:s'),$r['rules']['zone'])).'</p>';
        printMonth($r);
        echo '</section>';
        footer();
        exit;
    }
    check($_GET['export']==='csv');
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=resumo-$month.csv");
    $file=fopen('php://output','w');
    echo "\xEF\xBB\xBF";
    csvRow($file,['Resumo mensal de jornada',$r['rules']['name'],$r['name'],$month,$label,$r['until'],$r['rules']['zone']]);
    csvRow($file,['Não substitui documentos ou sistemas oficiais. Pendências excluídas do registrado.']);
    foreach(lines($r) as $line) csvRow($file,$line);
    $s=$r['sum'];
    csvRow($file,['Total',$s['pending']?pendingDaysLabel($s['pending']):'Sem pendências','',$s['expected'],$s['worked'],$s['worked']-$s['expected'],$s['extra']]);
    csvRow($file,['Estimativa de horas extras',money($r['amount']),$r['rate']===null?'Sem valor-hora':money($r['rate']).'/h',$r['rules']['bonus'].'%']);
    exit;
}
function reports(){
    global $role,$uid,$cid,$company;
    $month=dashboardMonth();
    $id=$role==='staff'?$uid:(int)($_GET['id']??0);
    $prev=date('Y-m',strtotime($month.'-01 -1 month'));
    $next=date('Y-m',strtotime($month.'-01 +1 month'));
    $q=$id&&$role==='admin'?'id='.$id.'&amp;':'';
    echo '<section id="jornada-mensal"><div class="head"><h2>'.($role==='staff'?'Meu mês':'Acompanhamento mensal').'</h2><nav class="months" aria-label="Meses">';
    monthLink('?'.$q.'month='.$prev.'#jornada-mensal',$prev,true);
    monthLink('?'.$q.'month='.$next.'#jornada-mensal',$next,false);
    echo '</nav></div>';
    if($id) echo '<details class="month-options"><summary><span class="mo-ico" aria-hidden="true"></span>Alterar '.($role==='admin'?'mês ou colaborador':'mês').' <small>'.h(monthLabel($month)).'</small></summary>';
    echo '<form method="get" action="#jornada-mensal" class="inline month-filter">';
    input('month','Mês',$month,'type="month" required');
    if($role==='admin'){
        $open=[];
        foreach(query('SELECT subject,ended FROM staff_breaks WHERE cid=? AND resumed IS NULL',$cid) as $b) $open[$b['subject']]=$b['ended'];
        echo '<label>Colaborador<select name="id"><option value="0">Toda a equipe</option>';
        foreach(query("SELECT id,nickname,login FROM accounts WHERE cid=? AND kind='staff' ORDER BY nickname",$cid) as $a)
            echo '<option value="'.$a['id'].'" '.($id==$a['id']?'selected':'').'>'.h($a['nickname'].' · '.$a['login']).(isset($open[$a['id']])?' · encerrado em '.dmy($open[$a['id']]):'').'</option>';
        echo '</select></label>';
    }
    submit('Consultar');
    if($id) echo '</details>';
    if(!$id){teamOverview($month);echo '</section>';return;}
    $v=(int)($_GET['v']??0);
    try{$person=member($id);$r=report($person,$month,$v);}
    catch(DomainException){echo '<p class="warn">Consulta indisponível.</p></section>';return;}
    $params=compact('id','month');
    $url='?id='.$id.'&amp;month='.$month;
    $editable=$role==='admin'&&!$v;
    $state=$v?"Versão $v (fechada)":'Em revisão';
    // S18 · C01: a apuração atual e a última versão fechada aparecem separadas, como informação.
    $last=$v?null:lastClosure($id,$month,$r['sum']);
    echo '<div class="poster"><div><span class="folio">'.h(monthLabel($month)).' · '.$state.'</span><h3>'.h($r['name']).'</h3>';
    if($last) echo '<p class="poster-note">Última versão fechada: <a href="'.$url.'&amp;v='.(int)$last['version_no'].'#jornada-mensal">'.h(closureNote($last,$company['zone'])).'</a></p>';
    elseif(!$v) echo '<p class="poster-note">Nenhuma versão fechada deste mês.</p>';
    echo '</div><nav aria-label="Atalhos do mês"><a href="#documentos">Arquivos</a>';
    if($editable) echo '<a href="'.$url.'&amp;revisar=1#corrigir-marcacoes">Ajustes · '.pendingDaysLabel($r['sum']['pending']).'</a><a href="#fechamento">Fechamento</a>';
    elseif($v) echo '<a href="'.$url.'#jornada-mensal">Voltar à revisão</a>';
    echo '</nav></div>';
    // S18 · C03: aviso de vínculo encerrado; dias depois do último dia só aparecem se tiverem marcações.
    $gap=openBreak($cid,$id);
    if($gap&&!$v) echo '<p class="info" role="note">'.($gap['ended']<companyTime('now',$company['zone'])->format('Y-m-d')?'Acompanhamento encerrado':'Encerramento agendado').': último dia acompanhado '.dmy($gap['ended']).'. Os dias seguintes sem marcações não são apurados.</p>';
    if(!$r['days']) echo '<p class="info">Nenhum dia apurado neste mês. Confira o período selecionado.</p>';
    if($r['days']) tableReport($r,true);
    else totals($r,true);
    if($role==='staff'&&!$v) staffNotes($r,dayNotes($id,$month));
    echo '<div id="documentos" class="ticket"><div><span class="folio">Arquivo · '.h(monthLabel($month)).'</span><h3>'.$state.'</h3><b>'.h($r['name']).'</b>';
    echo '<div class="row document-actions"><a class="btn ghost" href="'.$url.'&amp;v='.$v.'&amp;export=csv">Baixar CSV</a><a class="btn ghost" href="'.$url.'&amp;v='.$v.'&amp;export=print">Imprimir</a><a class="btn" href="'.$url.'&amp;v='.$v.'&amp;export=pdf">Baixar PDF</a></div>';
    echo '<small>Os arquivos contêm informações privadas. Não servem como backup.</small></div>';
    echo '<div class="versions" tabindex="0" role="region" aria-label="Versões do mês"><strong>Versões</strong>'.($v?'<a href="'.$url.'#jornada-mensal">Em revisão</a>':'<b>Em revisão</b>');
    $hasVersions=false;
    foreach(query('SELECT version_no,created FROM closures WHERE cid=? AND subject=? AND period_key=? ORDER BY version_no DESC',$cid,$id,$month) as $c){
        $hasVersions=true;
        $label='v'.$c['version_no'].' · '.h(localStamp($c['created'],$company['zone']));
        echo $v==$c['version_no']?'<b>'.$label.'</b>':'<a href="'.$url.'&amp;v='.$c['version_no'].'#jornada-mensal">'.$label.'</a>';
    }
    if(!$hasVersions) echo '<small>Nenhuma versão fechada neste mês.</small>';
    echo '</div></div></section>';
    if($role==='admin') salaryCard($id,$month,$v,$r);
    if($role!=='admin'||$v) return;
    echo '<section class="desk"><span class="folio">'.h(monthLabel($month)).' · Em revisão</span><h2>Gestão · '.h($person['nickname']).'</h2>';
    echo '<details id="corrigir-marcacoes"'.(($_GET['revisar']??'')==='1'?' open':'').'><summary>Corrigir marcações do mês</summary><p class="muted">A marcação original é preservada; o ajuste registra autor, motivo e horário. Para faltas, inclua apenas horários conhecidos.</p>';
    echo '<details><summary>Incluir marcação faltante</summary>';adjustment($id);echo '</details>';
    echo '<a href="#fechamento">Ir ao fechamento</a>';
    $groups=0;
    // S18 · C06: avisos abertos do colaborador aparecem no próprio dia; nada é gravado sem ação do gestor.
    $notes=array_filter(dayNotes($id,$month),fn($n)=>$n['status']==='open');
    foreach([true,false] as $pending) foreach($r['days'] as $date=>$d){
        $note=$notes[$date]??null;
        if((bool)$d['pending']!==$pending||(!$pending&&!$d['events']&&!$note)) continue;
        $groups++;
        $openGroup=($pending&&$groups===1)||($_GET['aviso']??'')===$date;
        echo '<details class="shift"'.($openGroup?' open':'').'><summary>'.h(date('d/m/Y',strtotime($date))).' · '.count($d['events']).(count($d['events'])===1?' marcação':' marcações').' '.badge(!$pending,'OK','Pendente').($note?' <span class="badge note">Aviso do colaborador</span>':'').'</summary>';
        if($note) adminNote($id,$date,$note);
        if(!$d['events']) echo '<p>Sem marcações neste dia.</p>';
        if($pending){echo '<details class="day-add"'.(!$d['events']?' open':'').'><summary>Incluir marcação neste dia</summary>';adjustment($id,[],$date.'T'.($d['events']?substr(end($d['events'])['local'],11,5):'08:00'));echo '</details>';}
        foreach($d['events'] as $p){
            echo '<details><summary>Corrigir '.h(str_replace('T',' ',$p['local']).' · '.EVENTS[$p['event_type']]).'</summary>';
            adjustment($id,$p);
            echo '</details>';
        }
        echo '</details>';
    }
    echo '</details>';
    echo '<details><summary>Previsão de um dia (feriado, folga, troca)</summary>';
    echo '<p>Na escala semanal, uma regra específica da data prevalece sobre este ajuste.</p>';
    form('schedule',$params,'inline');input('date','Dia do mês selecionado','','type="date" required min="'.$month.'-01" max="'.$month.'-'.date('t',strtotime($month.'-01')).'"');input('minutes','Horas previstas (ex.: 6:00 · 0 = folga ou feriado · vazio = padrão da semana)','','maxlength="6" autocomplete="off"');submit('Ajustar previsão');
    echo '</details>';
    echo '<details><summary>Valor-hora e acesso</summary>';
    form('rate',$params,'inline');input('rate','Valor-hora em reais (ex.: 15,50) · opcional, aparece para o colaborador',$person['cents']===null?'':number_format($person['cents']/100,2,',',''),'inputmode="decimal" maxlength="9" pattern="[0-9]{1,5}([.,][0-9]{1,2})?"');submit('Salvar valor-hora');
    echo '<p class="muted">Redefinir gera um PIN temporário novo: o PIN atual deixa de funcionar e a pessoa precisa criar outro no próximo acesso.</p>';
    form('reset',$params);submit('Redefinir PIN do colaborador','ghost');echo '</details>';
    // S18 · C04: horário local como coluna principal; o UTC gravado continua visível como referência.
    $zone=$company['zone'];
    echo '<details '.(isset($_GET['page'])?'open':'').'><summary>Histórico de marcações e ajustes · horário local ('.h($zone).')</summary>';
    $page=max(1,min(100000,(int)($_GET['page']??1)));
    $offset=($page-1)*25;
    $rows=query("SELECT p.*,a.nickname AS author FROM punches p LEFT JOIN accounts a ON a.id=p.actor WHERE p.cid=? AND p.subject=? ORDER BY p.id DESC LIMIT 26 OFFSET $offset",$cid,$id)->fetchAll();
    echo '<div class="scroll" tabindex="0" role="region" aria-label="Histórico de marcações"><table><thead><tr><th>#</th><th>Original</th><th>Marcação</th><th>Horário local</th><th>Autor</th><th>Gravado em (local)</th><th>Motivo</th><th>UTC (marcação · gravação)</th></tr></thead><tbody>';
    foreach(array_slice($rows,0,25) as $p) echo '<tr><td>'.$p['id'].'</td><td>#'.($p['original_id']??$p['id']).'</td><td>'.h(EVENTS[$p['event_type']]??'Desconsiderada').'</td><td>'.h(localStamp($p['moment'],$zone,false)).'</td><td>'.h($p['author']??'#'.$p['actor']).'</td><td>'.h(localStamp($p['created'],$zone,false)).'</td><td>'.h($p['reason']).'</td><td class="muted">'.h($p['moment'].' · '.$p['created']).'</td></tr>';
    echo '</tbody></table></div><div class="row">';
    if($page>1) echo '<a href="'.$url.'&amp;page='.($page-1).'">Anterior</a> ';
    if(count($rows)>25) echo '<a href="'.$url.'&amp;page='.($page+1).'">Próxima</a>';
    echo '</div></details>';
    // S18 · C01: os totais que serão congelados ficam junto do botão; com pendência, a confirmação é obrigatória.
    $s=$r['sum'];
    echo '<div id="fechamento" class="ticket"><div><span class="folio">'.h(monthLabel($month)).' · '.h($r['name']).'</span><h3>Fechamento</h3><strong>'.hm($s['worked']).' registradas · '.pendingDaysLabel($s['pending']).'</strong>';
    echo '<p class="close-sums" aria-label="Totais que serão congelados"><span>Previsto <b>'.hm($s['expected']).'</b></span><span>Registrado <b>'.hm($s['worked']).'</b></span><span>Extras <b>'.hm($s['extra']).'</b></span><span>Pendentes <b>'.(int)$s['pending'].'</b></span></p>';
    echo '<p>Apurado até '.h(dmy($r['until'])).' · <a href="#documentos">Consultar versões</a></p>';
    echo '<p class="muted">'.($last?'Última versão fechada: '.h(closureNote($last,$company['zone'])).'.':'Nenhuma versão fechada deste mês.').'</p></div>';
    echo '<div><p class="muted">Fechar cria uma nova versão com regras, valor-hora, marcações efetivas e totais atuais, inclusive pendências e mês parcial. Versões anteriores continuam disponíveis.</p>';
    form('close',$params+['apuracao'=>closingKey($s)]);
    if($s['pending']) echo '<label class="remember-choice close-confirm"><input type="checkbox" name="confirm_pending" value="1" required> Fechar mesmo com '.pendingDaysLabel($s['pending']).'</label>';
    submit($last?'Fechar nova versão':'Fechar este mês');echo '</div></div></section>';
}

// Sprint 10: um lote por empresa/competência. Não selecione cents, salário ou snapshots.
function teamRollup($month){
    global $cid,$company,$role;
    check($role==='admin'&&$cid&&validMonth($month),'Consulta indisponível.');
    static $cache=[];
    $key=$cid.'|'.$month;
    if(isset($cache[$key])) return $cache[$key];
    $total=['expected'=>0,'worked'=>0,'extra'=>0,'pending'=>0];
    $people=query("SELECT id,nickname,login FROM accounts WHERE cid=? AND kind='staff' ORDER BY nickname,id",$cid)->fetchAll();
    if(!$people) return $cache[$key]=['total'=>$total,'rows'=>[]];
    $zone=new DateTimeZone($company['zone']);
    $utc=new DateTimeZone('UTC');
    $start=new DateTimeImmutable($month.'-01',$zone);
    $end=$start->modify('+1 month');
    $today=companyTime('now',$company['zone'])->format('Y-m-d');
    $plan=explode(',',$company['plan']);
    $events=[];$schedule=[];$hired=[];
    // Mesma escolha de marcação efetiva de eventsFor(), com dados mínimos de contagem.
    $sql="SELECT p.subject,p.event_type,p.moment FROM punches p JOIN accounts a ON a.cid=p.cid AND a.id=p.subject AND a.kind='staff'
        WHERE p.cid=? AND p.event_type<4 AND p.moment>=? AND p.moment<?
        AND NOT EXISTS (SELECT 1 FROM punches r WHERE r.cid=p.cid AND r.subject=p.subject
        AND r.original_id=COALESCE(p.original_id,p.id) AND r.id>p.id) ORDER BY p.subject,p.moment,p.id";
    foreach(query($sql,$cid,$start->setTimezone($utc)->format('Y-m-d H:i:s'),$end->setTimezone($utc)->format('Y-m-d H:i:s')) as $p){
        $day=companyTime($p['moment'],$company['zone'])->format('Y-m-d');
        $events[$p['subject']][$day][]=['event_type'=>$p['event_type'],'moment'=>$p['moment']];
    }
    foreach(query("SELECT s.subject,s.day_key,s.minutes FROM schedules s JOIN accounts a ON a.cid=s.cid AND a.id=s.subject AND a.kind='staff'
        WHERE s.cid=? AND s.day_key>=? AND s.day_key<?",$cid,$start->format('Y-m-d'),$end->format('Y-m-d')) as $p)
        $schedule[$p['subject']][$p['day_key']]=$p['minutes'];
    foreach(query("SELECT u.subject,MIN(u.created) AS c FROM audit u JOIN accounts a ON a.cid=u.cid AND a.id=u.subject AND a.kind='staff'
        WHERE u.cid=? AND u.action_name='hire' GROUP BY u.subject",$cid) as $p)
        $hired[$p['subject']]=companyTime($p['c'],$company['zone'])->format('Y-m-d');
    $slots=shiftMap($month.'-01',$month.'-31');
    // S18: mesma regra do relatório individual — datas da loja (C02) e intervalos fora do vínculo (C03).
    $first=$month.'-01';
    $lastDay=date('Y-m-t',strtotime($first));
    $store=storeDays($first,$lastDay);
    $gaps=staffGaps();
    // S18 · C01: última versão de cada pessoa, só número, data e totais. Nunca o snapshot.
    $closed=[];
    foreach(query('SELECT c.subject,c.version_no,c.created,s.expected,s.worked,s.extra,s.pending FROM closures c
        JOIN (SELECT subject,MAX(version_no) AS v FROM closures WHERE cid=? AND period_key=? GROUP BY subject) m ON m.subject=c.subject AND m.v=c.version_no
        LEFT JOIN closure_sums s ON s.cid=c.cid AND s.subject=c.subject AND s.period_key=c.period_key AND s.version_no=c.version_no
        WHERE c.cid=? AND c.period_key=?',$cid,$month,$cid,$month) as $c) $closed[$c['subject']]=$c;
    $rows=[];
    foreach($people as $person){
        $id=(int)$person['id'];
        // Fora do vínculo o mês inteiro e sem marcações: sai do quadro ativo e da soma da equipe.
        if(gapCovers($first,$lastDay,$gaps[$id]??[])&&empty($events[$id])) continue;
        [$days,$sum]=monthDayTotals($month,$today,$hired[$id]??'',$events[$id]??[],$schedule[$id]??[],$plan,(int)$company['pause_min'],$slots[$id]??[],$store,$gaps[$id]??[]);
        foreach($total as $k=>$_) $total[$k]+=$sum[$k];
        $pending=[];
        foreach($days as $date=>$d) if($d['pending']&&count($pending)<3) $pending[]=$date;
        $closure=isset($closed[$id])?$closed[$id]+['state'=>closureState($closed[$id],$sum)]:null;
        $rows[]=$sum+['id'=>$id,'name'=>$person['nickname'].' · '.$person['login'],'pending_dates'=>$pending,'closure'=>$closure];
    }
    usort($rows,fn($a,$b)=>$b['pending']<=>$a['pending']?:strnatcasecmp($a['name'],$b['name'])?:$a['id']<=>$b['id']);
    return $cache[$key]=compact('total','rows');
}
function teamGlance($month){
    $overview=teamRollup($month);
    if(!$overview['rows']) return; // Quem ainda não cadastrou a equipe vê primeiro o onboarding.
    $s=$overview['total'];$n=count($overview['rows']);
    $closedN=count(array_filter($overview['rows'],fn($row)=>$row['closure']!==null));
    echo '<section id="resumo-equipe" class="team-glance" aria-labelledby="resumo-equipe-titulo">';
    echo '<div class="head"><div><p class="eyebrow">Visão da equipe · em revisão</p><h2 id="resumo-equipe-titulo">'.h(ucfirst(monthLabel($month))).'</h2></div>';
    echo '<p class="muted">'.$n.($n===1?' colaborador':' colaboradores').' · '.$closedN.' de '.$n.' com versão fechada</p></div><div class="stats team-glance-grid">';
    statBox('Horas trabalhadas',hm($s['worked']),'Soma da equipe');
    statBox('Horas extras',hm($s['extra']),'Sobre os dias válidos');
    statBox('Dias pendentes',(string)$s['pending'],'Contagem por pessoa');
    echo '</div><div class="team-glance-actions"><a class="btn ghost" href="?month='.$month.'#equipe-mensal">Ver equipe do mês</a>';
    if($s['pending']) echo ' <a class="btn" href="?month='.$month.'&amp;pendentes=1#equipe-mensal">Revisar pendências</a>';
    echo '</div></section>';
}
function teamOverview($month){
    $overview=teamRollup($month);
    global $company;
    $all=$overview['rows'];
    $only=($_GET['pendentes']??'')==='1';
    // S18 · C01: terceiro filtro, quem ainda não tem nenhuma versão fechada no mês.
    $unclosed=!$only&&($_GET['sem_versao']??'')==='1';
    $rows=$only?array_values(array_filter($all,fn($row)=>$row['pending']>0)):
        ($unclosed?array_values(array_filter($all,fn($row)=>$row['closure']===null)):$all);
    $count=count($rows);
    $last=max(1,(int)ceil($count/15));
    $page=max(1,min($last,(int)($_GET['team']??1)));
    $offset=($page-1)*15;
    $href='?month='.$month;
    echo '<div id="equipe-mensal"><h3>Equipe · '.h(monthLabel($month)).'</h3>';
    if(!$all){echo '<p class="muted">Cadastre o primeiro colaborador para acompanhar o mês.</p></div>';return;}
    echo '<p class="muted">Pendências da equipe inteira primeiro. Abra uma pessoa para ver detalhes ou corrigir horários.</p>';
    echo '<nav class="team-filters" aria-label="Filtro da equipe"><a '.(!$only&&!$unclosed?'aria-current="page" ':'').'href="'.$href.'#equipe-mensal">Toda a equipe</a><a '.($only?'aria-current="page" ':'').'href="'.$href.'&amp;pendentes=1#equipe-mensal">Só com pendências</a><a '.($unclosed?'aria-current="page" ':'').'href="'.$href.'&amp;sem_versao=1#equipe-mensal">Sem versão fechada</a></nav>';
    echo '<details class="advice"><summary>Confira mudanças após fechar · Saiba mais</summary><p class="muted">“Versão fechada” indica que existe uma versão congelada do mês. Não significa que a apuração atual foi conferida: ajustes posteriores aparecem como “totais mudaram depois”.</p></details>';
    if(!$count){echo '<p class="info">'.($unclosed?'Todas as pessoas têm ao menos uma versão fechada neste mês.':'Nenhuma pendência neste mês.').'</p></div>';return;}
    echo '<div class="team-month-list">';
    foreach(array_slice($rows,$offset,15) as $row){
        $personUrl=$href.'&amp;id='.$row['id'];
        $c=$row['closure'];
        echo '<details class="team-person'.($row['pending']?' has-pending':'').'"><summary><span class="team-name">'.h($row['name']).'</span>';
        echo '<span class="team-row-metric">'.hm($row['worked']).' registradas</span><span>'.badge(!$row['pending'],'Sem pendências',pendingDaysLabel($row['pending'])).'</span>';
        echo '<span class="closure-tag'.($c?' is-'.$c['state']:'').'">'.($c?'Versão fechada '.h(closureNote($c,$company['zone'],true)):'Sem versão fechada').'</span></summary>';
        echo '<div class="team-person-detail"><p><b>Previsto:</b> '.hm($row['expected']).' · <b>Trabalhado:</b> '.hm($row['worked']).' · <b>Extras:</b> '.hm($row['extra']).'</p>';
        if($c) echo '<p><a href="'.$personUrl.'&amp;v='.(int)$c['version_no'].'#jornada-mensal">Abrir a versão v'.(int)$c['version_no'].'</a></p>';
        if($row['pending_dates']){
            echo '<p><b>Dias para conferir:</b> ';
            $links=[];
            foreach($row['pending_dates'] as $date) $links[]='<a href="'.$personUrl.'#dia-'.$date.'">'.h(substr($date,8,2).'/'.substr($date,5,2)).'</a>';
            echo implode(' · ',$links).($row['pending']>count($row['pending_dates'])?' e mais '.($row['pending']-count($row['pending_dates'])):'').'</p>';
        }
        echo '<div class="team-person-actions"><a class="btn ghost" href="'.$personUrl.'#jornada-mensal">Ver mês</a>';
        if($row['pending']) echo ' <a class="btn" href="'.$personUrl.'&amp;revisar=1#corrigir-marcacoes">Corrigir marcações</a>';
        echo '</div></div></details>';
    }
    echo '</div><nav class="row" aria-label="Páginas da equipe">';
    $pager=$href.($only?'&amp;pendentes=1':($unclosed?'&amp;sem_versao=1':''));
    if($page>1) echo '<a href="'.$pager.'&amp;team='.($page-1).'#equipe-mensal">Anterior</a>';
    if($last>1) echo '<span class="muted">Página '.$page.' de '.$last.'</span>';
    if($page<$last) echo '<a href="'.$pager.'&amp;team='.($page+1).'#equipe-mensal">Próxima</a>';
    echo '</nav></div>';
}
// Sprint 03: trilha de auditoria da empresa, sem valores sensíveis, 25 por página.
function auditView(){
    global $cid;
    static $labels=['shift'=>'Escala semanal','copy_week'=>'Cópia de semana','pin_dismiss'=>'Pedido de PIN dispensado','adjust'=>'Ajuste de marcação','close'=>'Fechamento','reset'=>'Redefinição de acesso','schedule'=>'Previsão de dia','rules'=>'Regras da empresa','rate'=>'Valor-hora da simulação','hire'=>'Cadastro de colaborador','edit'=>'Dados da empresa','toggle'=>'Ativação da empresa','create'=>'Criação da empresa','signup'=>'Cadastro da empresa','rename'=>'Apelido de colaborador',
        'end'=>'Encerramento de acompanhamento','reopen'=>'Reativação ou cancelamento de encerramento','store_day'=>'Feriado ou folga da loja','store_day_clear'=>'Remoção de data da loja','salary_profile_save'=>'Salário base do cadastro','salary_profile_clear'=>'Remoção do salário base','salary_enable'=>'Ativação do demonstrativo de valores','salary_disable'=>'Desativação do demonstrativo de valores','salary_save'=>'Valores do mês de um colaborador','salary_clear'=>'Volta ao salário base do cadastro',
        'day_note'=>'Aviso de dia pendente','note_close'=>'Aviso conferido sem ajuste'];
    global $company;
    $page=max(1,min(100000,(int)($_GET['audit']??1)));
    $offset=($page-1)*25;
    $rows=query("SELECT u.*,a.nickname AS actor_name,s.nickname AS subject_name FROM audit u LEFT JOIN accounts a ON a.id=u.actor LEFT JOIN accounts s ON s.id=u.subject AND s.cid=u.cid
        WHERE u.cid=? ORDER BY u.id DESC LIMIT 26 OFFSET $offset",$cid)->fetchAll();
    echo '<section id="auditoria"><span class="folio">Registro de atividade</span><details '.(isset($_GET['audit'])?'open':'').'><summary>Trilha de auditoria · horário local ('.h($company['zone']).')</summary>';
    if(!$rows) echo '<p class="muted">Nenhum registro.</p>';
    else{
        echo '<div class="scroll" tabindex="0" role="region" aria-label="Auditoria"><table><thead><tr><th>Quando (local)</th><th>Ação</th><th>Autor</th><th>Sobre</th><th>UTC</th></tr></thead><tbody>';
        foreach(array_slice($rows,0,25) as $r) echo '<tr><td>'.h(localStamp($r['created'],$company['zone'],false)).'</td><td>'.h($labels[$r['action_name']]??'Outra alteração').'</td><td>'.h($r['actor_name']??'#'.$r['actor']).'</td><td>'.h($r['subject_name']??($r['subject']?'#'.$r['subject']:'Empresa')).'</td><td class="muted">'.h($r['created']).'</td></tr>';
        echo '</tbody></table></div>';
    }
    echo '<div class="row">';
    if($page>1) echo '<a href="?audit='.($page-1).'">Anterior</a>';
    if(count($rows)>25) echo '<a href="?audit='.($page+1).'">Próxima</a>';
    echo '</div></details></section>';
}

function printMonth($r){
    $rules=$r['rules'];
    $s=$r['sum'];
    echo '<div class="sheet"><header class="sheet-head"><span class="sheet-brand"><img class="sheet-mark" src="'.h(asset('jornada-marca-escura.svg')).'" width="16" height="16" alt="">'.PRODUCT.'</span><span>Resumo mensal de jornada</span></header>';
    echo '<h1>'.h($r['name']).'</h1><p class="sheet-meta">'.h($rules['name']).' · '.h(ucfirst(monthLabel($r['month']))).' · fuso '.h($rules['zone']).' · apurado até '.h(dmy($r['until'])).'</p>';
    echo '<dl class="sheet-sum"><div><dt>Previsto</dt><dd>'.hm($s['expected']).'</dd></div><div><dt>Registrado</dt><dd>'.hm($s['worked']).'</dd></div><div><dt>Diferença</dt><dd>'.hm($s['worked']-$s['expected']).'</dd></div><div><dt>Extras</dt><dd>'.hm($s['extra']).'</dd></div><div'.($s['pending']?' class="is-pending"':'').'><dt>Pendências</dt><dd>'.(int)$s['pending'].'</dd></div></dl>';
    echo '<div class="scroll"><table><thead><tr><th>Dia</th><th>Situação</th><th>Batidas locais</th><th>Prev.</th><th>Reg.</th><th>Dif.</th><th>Extra</th></tr></thead><tbody>';
    $values=function($d){
        foreach([$d['expected'],$d['worked'],$d['worked']-$d['expected'],$d['extra']] as $v) echo '<td>'.hm($v).'</td>';
        echo '</tr>';
    };
    ksort($r['days']);
    foreach($r['days'] as $date=>$d){
        $marks=[];
        foreach($d['events'] as $p) $marks[]=['E','I','V','S'][$p['event_type']].substr($p['local'],11).($p['reason']?'*':'');
        $status=$d['pending']?'<strong>! Pendente</strong>':($d['expected']?'OK':($marks?'Folga +':'Folga'));
        echo '<tr'.($d['pending']?' class="is-pending"':'').'><td>'.substr($date,8).'</td><td>'.$status.'</td><td>'.h(implode(' ',$marks)).'</td>';
        $values($d);
    }
    echo '<tr><th colspan="3">Total · '.($r['sum']['pending']?pendingDaysLabel($r['sum']['pending']):'Sem pendências').'</th>';
    $values($r['sum']);
    echo '</tbody></table></div><p>E = Entrada, I = Início da pausa, V = Volta, S = Saída · * ajuste · Folga + com batidas</p>';
    echo '<p>Estimativa de extras · '.h(money($r['amount'])).' · adicional de '.(int)$rules['bonus'].'%</p>';
    echo '<p>Pendências excluídas do registrado. Uso privado, sem valor de registro oficial.</p>';
    echo '<div class="sheet-sign"><p>Colaborador</p><p>Gestor</p></div><p class="sheet-foot">'.PRODUCT.' · edição comunitária · documento de conferência, não substitui registro oficial de ponto.</p></div>';
}
