<?php
// Sprint 18 · C03: encerramento do acompanhamento por intervalos, sem apagar contas, marcações ou versões.
// Cada linha de staff_breaks é um afastamento: "ended" é o último dia acompanhado (inclusive) e
// "resumed", quando preenchido, o primeiro dia acompanhado de novo. Reativar nunca apaga o intervalo,
// então a lacuna entre os dois continua fora da apuração mesmo depois de várias saídas e voltas.

// Intervalos [ended, resumed|null] de uma pessoa, ou de toda a empresa quando $id é null.
function staffGaps($id=null){
    global $cid;
    $map=[];
    $args=[$cid];
    if($id!==null) $args[]=$id;
    foreach(query('SELECT subject,ended,resumed FROM staff_breaks WHERE cid=?'.($id===null?'':' AND subject=?').' ORDER BY ended',...$args) as $b)
        $map[$b['subject']][]=[$b['ended'],$b['resumed']];
    return $id===null?$map:($map[$id]??[]);
}
// Dia fora do vínculo: depois de um "ended" e antes do "resumed" correspondente.
function inGap($date,$gaps){
    foreach($gaps as [$ended,$resumed]) if($date>$ended&&($resumed===null||$date<$resumed)) return true;
    return false;
}
// Período inteiro fora do vínculo: usado para tirar a pessoa do quadro ativo e da soma da equipe.
function gapCovers($from,$to,$gaps){
    foreach($gaps as [$ended,$resumed]) if($ended<$from&&($resumed===null||$resumed>$to)) return true;
    return false;
}
// Intervalo aberto (sem retorno registrado), se existir.
function openBreak($cidValue,$id){
    return one('SELECT ended,resumed FROM staff_breaks WHERE cid=? AND subject=? AND resumed IS NULL',$cidValue,$id)?:null;
}
// Acesso encerrado: o último dia acompanhado já passou na data local da empresa.
// Vale para login, sessão em curso e pedido de PIN; um encerramento agendado só bloqueia a partir do dia seguinte.
function staffEnded($cidValue,$id,$zone){
    $b=openBreak($cidValue,$id);
    return $b&&$b['ended']<companyTime('now',$zone)->format('Y-m-d');
}
function tenureAction($action,$id){
    global $cid,$company,$returnTo;
    $today=companyTime('now',$company['zone'])->format('Y-m-d');
    $returnTo='#equipe';
    $open=openBreak($cid,$id);
    if($action==='end_staff'){
        check(!$open,'O acompanhamento já tem um encerramento registrado.');
        check(($_POST['confirm_end']??'')==='1','Confirme o encerramento do acompanhamento.');
        $date=field('date');
        check(shiftDate($date)&&$date<=date('Y-m-d',strtotime("$today +366 days")),'Informe uma data válida, até um ano à frente.');
        $last=one('SELECT MAX(resumed) AS r FROM staff_breaks WHERE cid=? AND subject=?',$cid,$id)['r']??null;
        check($last===null||$date>=$last,'A data precisa ser igual ou posterior ao último retorno registrado.');
        query('INSERT INTO staff_breaks(cid,subject,ended,resumed) VALUES(?,?,?,NULL)',$cid,$id,$date);
        // Encerra sessões abertas e pedidos de PIN; o bloqueio por data impede novos acessos após o último dia.
        query("UPDATE accounts SET revision=revision+1 WHERE cid=? AND id=? AND kind='staff'",$cid,$id);
        query("UPDATE pin_requests SET status='closed' WHERE cid=? AND subject=?",$cid,$id);
        audit('end',$id);
        return $date<$today?'Acompanhamento encerrado. O último dia acompanhado foi '.dmy($date).'. Marcações, versões e arquivos continuam disponíveis.'
            :'Encerramento registrado. O acesso termina depois de '.dmy($date).'. Marcações, versões e arquivos continuam disponíveis.';
    }
    check($action==='reopen_staff'&&$open,'Não há encerramento em aberto para esta pessoa.');
    if($open['ended']>=$today){
        // Encerramento ainda não vigente: o retorno no dia seguinte deixa a lacuna vazia e preserva o registro.
        query('UPDATE staff_breaks SET resumed=? WHERE cid=? AND subject=? AND ended=? AND resumed IS NULL',
            date('Y-m-d',strtotime($open['ended'].' +1 day')),$cid,$id,$open['ended']);
        audit('reopen',$id);
        return 'Encerramento agendado cancelado. O acesso atual foi mantido.';
    }
    $date=field('date');
    check(shiftDate($date)&&$date>$open['ended']&&$date<=$today,'O retorno precisa ser depois de '.dmy($open['ended']).' e até hoje.');
    query('UPDATE staff_breaks SET resumed=? WHERE cid=? AND subject=? AND ended=? AND resumed IS NULL',$date,$cid,$id,$open['ended']);
    audit('reopen',$id);
    // Novo PIN temporário exibido uma única vez; o PIN anterior deixa de valer.
    return 'Acompanhamento reativado a partir de '.dmy($date).'. Os dias entre '.dmy($open['ended']).' e o retorno continuam fora da apuração. '.issue(false,$id);
}
// Ficha da pessoa no quadro da equipe: encerrar, cancelar agendamento ou reativar.
function tenureForms($id,$open,$today){
    if(!$open){
        echo '<details><summary>Encerrar acompanhamento</summary><p class="muted">Use quando a pessoa sair da equipe. Depois do último dia, o PIN deixa de entrar, os dias sem marcação não são apurados e ela sai do quadro ativo e da soma da equipe nos meses seguintes. Nada é apagado: marcações, versões fechadas e arquivos continuam disponíveis. O código numérico não pode ser reaproveitado por outra pessoa.</p>';
        form('end_staff',['id'=>$id],'inline');
        input('date','Último dia acompanhado',$today,'type="date" required');
        echo '<label class="remember-choice"><input type="checkbox" name="confirm_end" value="1" required> Confirmo o encerramento</label>';
        submit('Encerrar acompanhamento','ghost');
        echo '</details>';
        return;
    }
    if($open['ended']>=$today){
        echo '<p class="muted">Encerramento agendado: último dia '.dmy($open['ended']).'.</p><details><summary>Cancelar encerramento agendado</summary>';
        form('reopen_staff',['id'=>$id]);submit('Cancelar encerramento','ghost');
        echo '</details>';
        return;
    }
    echo '<details><summary>Reativar acompanhamento</summary><p class="muted">Gera um PIN temporário, exibido uma única vez. Os dias entre o encerramento e o retorno continuam fora da apuração.</p>';
    form('reopen_staff',['id'=>$id],'inline');
    input('date','Primeiro dia de volta',$today,'type="date" required min="'.date('Y-m-d',strtotime($open['ended'].' +1 day')).'" max="'.$today.'"');
    submit('Reativar com PIN temporário','ghost');
    echo '</details>';
}
