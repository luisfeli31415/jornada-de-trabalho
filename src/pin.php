<?php
function pinOpen(){
    global $config;
    return array_key_exists('pedidos_pin',$config) ? $config['pedidos_pin']===true
        : in_array($config['ambiente']??'', ['dev','teste'],true);
}
function cleanPins(){
    query('DELETE FROM pin_requests WHERE expires<=?',time());
    query('DELETE FROM pin_limits WHERE expires<=?',time());
}
function pinAllowed($key,$max){
    global $sqlite;
    $window=intdiv(time(),900);
    $bucket=hash('sha256',$key.'|'.$window);
    query('INSERT INTO pin_limits(bucket,hits,expires) VALUES(?,1,?) '.
        ($sqlite?'ON CONFLICT(bucket) DO UPDATE SET hits=hits+1':'ON DUPLICATE KEY UPDATE hits=hits+1'),
        $bucket,($window+1)*900);
    return one('SELECT hits FROM pin_limits WHERE bucket=?',$bucket)['hits']<=$max;
}
function requestPin(){
    global $db,$sqlite;
    check(pinOpen(),'Recurso indisponível.');
    cleanPins();
    $code=is_string($_POST['code']??null)?strtoupper(trim($_POST['code'])):'';
    $login=is_string($_POST['login']??null)?trim($_POST['login']):'';
    if(pinAllowed('ip|'.($_SERVER['REMOTE_ADDR']??''),20)
        && preg_match('/^[A-Z0-9]{1,16}$/D',$code) && preg_match('/^[0-9]{1,32}$/D',$login)
        && pinAllowed("pair|$code|$login",3)){
        $db->beginTransaction();
        $row=one("SELECT a.cid,a.id,c.zone FROM companies c JOIN accounts a ON a.cid=c.id
            WHERE c.active=1 AND c.code=? AND a.login=? AND a.kind='staff'".($sqlite?'':' FOR UPDATE'),$code,$login);
        // S18 · C03: pedido de quem saiu é descartado em silêncio; a resposta é a mesma de sempre.
        if($row&&!staffEnded($row['cid'],$row['id'],$row['zone'])){
            query("INSERT INTO pin_requests(cid,subject,created,status,expires) VALUES(?,?,?,'pending',?) ".
                ($sqlite?'ON CONFLICT(cid,subject) DO NOTHING':'ON DUPLICATE KEY UPDATE subject=subject'),
                $row['cid'],$row['id'],time(),time()+86400);
        }
        $db->commit();
    }
    $_SESSION['notice']='Se os códigos forem válidos, o administrador poderá conferir o pedido. Fale com ele por um canal conhecido. Nenhum PIN foi alterado.';
    redirect('?acesso=equipe');
}
function decidePin($action){
    global $cid;
    $id=member((int)field('id'))['id'];
    $pending=pinOpen()?one("SELECT created FROM pin_requests WHERE cid=? AND subject=? AND status='pending' AND expires>?", $cid,$id,time()):false;
    if($action!=='reset'||$pending){
        check($pending && (string)$pending['created']===($_POST['created']??null),'Confira o pedido no painel.');
        query("UPDATE pin_requests SET status='closed',expires=? WHERE cid=? AND subject=?",time()+900,$cid,$id);
        if($action==='pin_dismiss'){
            audit('pin_dismiss',$id);
            return 'Pedido dispensado. PIN mantido.';
        }
        check(($_POST['verified']??'')==='1','Confirme a identidade antes de gerar o PIN.');
    }
    return issue(false,$id);
}
function pinPanel(){
    global $cid,$company;
    if(!pinOpen()) return;
    cleanPins();
    $where=" FROM pin_requests p JOIN accounts a ON a.cid=p.cid AND a.id=p.subject
        WHERE p.cid=? AND p.status='pending' AND a.kind='staff' AND p.expires>?";
    $now=time();
    $count=(int)one('SELECT COUNT(*) AS n'.$where,$cid,$now)['n'];
    if(!$count) return;
    echo '<details class="pin-panel"><summary><span aria-hidden="true">●</span> Pedidos de novo PIN ('.$count.')</summary>
    <p>O pedido não prova identidade. Confirme a pessoa por um canal conhecido. O PIN temporário aparece uma vez, encerra o acesso anterior e exige troca. Entregue em privado.</p>';
    if($count>5) echo '<p>Mostrando os 5 mais antigos. Ao decidir, você verá os próximos.</p>';
    foreach(query('SELECT p.subject,p.created,a.nickname,a.login'.$where.' ORDER BY p.created,p.subject LIMIT 5',$cid,$now) as $r){
        $date=(new DateTimeImmutable('@'.$r['created']))->setTimezone(new DateTimeZone($company['zone']));
        echo '<p><b>'.h($r['nickname']).'</b> · código '.h($r['login']).' · '.$date->format('d/m H:i').'</p>';
        $fields=['id'=>$r['subject'],'created'=>$r['created']];
        form('pin_issue',$fields);
        echo '<label class="remember-choice"><input required type="checkbox" name="verified" value="1">Confirmei a identidade por canal conhecido</label>';
        submit('Gerar novo PIN temporário');
        form('pin_dismiss',$fields);
        submit('Dispensar sem alterar PIN','ghost');
    }
    echo '</details>';
}
