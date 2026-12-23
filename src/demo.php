<?php
function demoLogin($fixture=false){
    global $config,$base;
    $d=$config['demo_login']??null;
    if(!in_array($config['ambiente']??null,$fixture?['dev','test','teste']:['dev'],true)||$base!=='/jornada-visual/'||
        ($config['base_path']??null)!==$base||!is_array($d)) return null;
    foreach(['code','user','company_password','staff_pin'] as $key)
        if(!is_string($d[$key]??null)||!mb_check_encoding($d[$key],'UTF-8')) return null;
    if(!preg_match('/^[A-Z0-9]{1,16}$/D',$d['code'])||
        !preg_match('/^[0-9]{1,32}$/D',$d['user'])||
        $d['company_password']===$d['staff_pin']) return null;
    try{
        strength($d['company_password']);
        strength($d['staff_pin'],true);
    }catch(DomainException $e){return null;}
    return $d;
}

function guardDemoChange($account){
    $d=demoLogin();
    if(!$d) return;
    $secret=match($account['kind']){
        'admin'=>$account['login']==='admin'?$d['company_password']:null,
        'staff'=>$account['login']===$d['user']?$d['staff_pin']:null,
        default=>null
    };
    if($secret!==null && one('SELECT id FROM companies WHERE id=? AND code=?',$account['cid'],$d['code']))
        check(!password_verify($secret,$account['secret']),'Este acesso de demonstração é compartilhado e não pode ser alterado.');
}
