<?php
require_once __DIR__.'/base.php';
$db=new PDO($config['db_dsn'],$config['db_user'],$config['db_password'],[
 PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
 PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$sqlite=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
function query($sql,...$args){
    global $db;
    $stmt=$db->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}
function one($sql,...$args){return query($sql,...$args)->fetch();}
function check($ok,$msg='Confira os campos informados.'){
    if(!$ok) throw new DomainException($msg);
}
// Sprint 08: menos atrito para empresas e equipe; a conta master mantém a política anterior.
function simplePin($s){
    return preg_match('/^[0-9]{6,12}$/D',$s) && count(array_unique(str_split($s)))>=3
        && !str_contains('01234567890123456789',$s) && !str_contains('98765432109876543210',$s)
        && !preg_match('/^([0-9]{1,3})\\1+$/D',$s);
}
function strength($s,$pin=false,$master=false){
    check($s===trim($s)&&!preg_match('/[[:cntrl:]]/',$s));
    if($pin){check(simplePin($s),'Escolha um PIN de pelo menos 6 números, sem sequência óbvia ou repetição.');return;}
    if($master){
        check(strlen($s)>=12&&strlen($s)<=72&&preg_match('/[A-Z]/',$s)&&preg_match('/[a-z]/',$s)&&preg_match('/\\d/',$s)&&preg_match('/[^A-Za-z0-9]/',$s),'Use de 12 a 72 bytes com maiúscula, minúscula, número e símbolo.');
        return;
    }
    $blocked=['1234567890','0123456789','9876543210','0101010101','senha12345','password123','qwerty12345','admin12345'];
    check(mb_strlen($s)>=10&&strlen($s)<=72&&!in_array(mb_strtolower($s),$blocked,true)&&!preg_match('/^(.)\\1+$/usD',$s),
        'Use pelo menos 10 caracteres e evite senhas óbvias. Não precisa misturar maiúsculas, números ou símbolos.');
}
function account($cid,$login,$name,$kind,$password){
    query('INSERT INTO accounts(cid,login,nickname,kind,secret) VALUES(?,?,?,?,?)',$cid,$login,$name,$kind,password_hash($password,PASSWORD_DEFAULT));
}
