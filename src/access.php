<?php
require_once __DIR__.'/demo.php';
function field($key,$max=80,$empty=false){
    $s=$_POST[$key]??'';
    check(is_string($s)&&mb_check_encoding($s,'UTF-8')&&!preg_match('/[[:cntrl:]]/',$s)&&mb_strlen($s)<=$max&&($empty||trim($s)!==''));
    return trim($s);
}
function audit($action,$subject){
    global $cid,$uid;
    query('INSERT INTO audit(cid,actor,subject,action_name,created) VALUES(?,?,?,?,?)',$cid,$uid,$subject,$action,gmdate('Y-m-d H:i:s'));
}
function rotate($account=[]){
    session_regenerate_id(true);
    $_SESSION=['csrf'=>bin2hex(random_bytes(32)),'id'=>$account['id']??0,'cid'=>$account['cid']??0,'rev'=>$account['revision']??0];
}
function redirect($suffix=''){
    global $base;
    header('Location: '.$base.'app/'.$suffix,true,303);
    exit;
}
// Janela fixa persistente no banco, independente da sessão. O login mantém o formato original de 15 minutos.
function limitAttempts($key,$max,$window=900,$msg='Muitas tentativas. Aguarde 15 minutos.'){
    global $sqlite;
    $key=hash('sha256',$key.'|'.intdiv(time(),$window).($window===900?'':'|'.$window));
    query('INSERT INTO attempts(bucket,hits) VALUES(?,1) '.($sqlite?'ON CONFLICT(bucket) DO UPDATE SET hits=hits+1':'ON DUPLICATE KEY UPDATE hits=hits+1'),$key);
    check(one('SELECT hits FROM attempts WHERE bucket=?',$key)['hits']<=$max,$msg);
}
// Código opaco e aleatório: identifica a empresa no login, nunca autentica sozinho.
function companyCode(){return strtoupper(bin2hex(random_bytes(5)));}
// Celular opcional para recuperação futura. Não verificado, nunca usado nesta autenticação.
function recoveryPhone(){
    $phone=field('mobile',28,true);
    if($phone==='') return '';
    check(preg_match('/^\+?[0-9() .-]+$/D',$phone),'Confira o celular com DDD ou deixe em branco.');
    $digits=preg_replace('/[^0-9]/','',$phone);
    if(strlen($digits)===13&&str_starts_with($digits,'55')) $digits=substr($digits,2);
    check(preg_match('/^[1-9][0-9]9[0-9]{8}$/D',$digits),'Informe um celular brasileiro com DDD ou deixe em branco.');
    return '+55'.$digits;
}
// Cadastro livre: identidade, papel e estado vêm do servidor; celular opcional não verificado.
function signup($me){
    global $db;
    check(signupOpen(),'O cadastro aberto não está disponível neste ambiente.');
    check(!$me,'Você já está conectado. Saia antes de cadastrar outra empresa.');
    // REMOTE_ADDR do servidor PHP, nunca cabeçalhos enviados pelo cliente. Atrás de proxy vira limite global.
    $ip=clientIp();
    // Conta toda tentativa, inclusive inválida, fora da transação para persistir mesmo com erro.
    limitAttempts('signup-try|'.$ip,setting('cadastro_tentativas_15min',20),900,'Muitas tentativas de cadastro. Aguarde 15 minutos.');
    $name=field('name',100);
    check(mb_strlen($name)>=2,'Informe o nome comercial com pelo menos 2 caracteres.');
    $mobile=recoveryPhone();
    $pass=field('password');
    check($pass===$_POST['password'],'Evite espaços nas extremidades da senha.');
    check(is_string($_POST['confirm']??null)&&hash_equals($pass,$_POST['confirm']),'A confirmação não confere com a senha.');
    try{strength($pass);}
    catch(DomainException $e){throw new DomainException('Senha fraca. '.$e->getMessage());}
    $hash=password_hash($pass,PASSWORD_DEFAULT);
    unset($pass);
    $now=gmdate('Y-m-d H:i:s');
    // Empresa, administrador e evento de criação na mesma transação.
    $db->beginTransaction();
    $code=companyCode();
    query('INSERT INTO companies(code,name,contact,active) VALUES(?,?,?,1)',$code,$name,$mobile);
    $newCid=(int)$db->lastInsertId();
    query("INSERT INTO accounts(cid,login,nickname,kind,secret,temporary,revision) VALUES(?,'admin','Administrador','admin',?,0,1)",$newCid,$hash);
    $newUid=(int)$db->lastInsertId();
    query('INSERT INTO audit(cid,actor,subject,action_name,created) VALUES(?,?,?,?,?)',$newCid,$newUid,0,'signup',$now);
    $ref=is_string($_POST['ref']??null)&&preg_match('/^[a-z0-9-]{1,40}$/D',$_POST['ref'])?$_POST['ref']:'direto';
    query('INSERT INTO company_origins(cid,ref,created) VALUES(?,?,?)',$newCid,$ref,$now);
    // Limites de criação conferidos depois das inserções, dentro da transação:
    // estourar desfaz empresa, conta e evento juntos e não consome o contador.
    $full='Limite de novos cadastros atingido. Tente novamente mais tarde.';
    limitAttempts('signup-ok|'.$ip,setting('cadastro_por_ip_hora',5),3600,$full);
    limitAttempts('signup-ok-all',setting('cadastro_global_dia',30),86400,$full);
    // Identidade lida somente do registro recém-criado.
    $a=one("SELECT * FROM accounts WHERE cid=? AND id=? AND kind='admin'",$newCid,$newUid);
    check($a&&one('SELECT id FROM companies WHERE id=? AND code=? AND active=1',$newCid,$code),'Não foi possível concluir o cadastro. Tente novamente.');
    $db->commit();
    rotate($a);
    $_SESSION['notice']="Empresa cadastrada. Seu acesso: código da empresa $code e a senha que você escolheu. Guarde-os em local seguro.";
    redirect();
}
function savePrintName($id){
    global $cid;
    if(!array_key_exists('print_name',$_POST)) return;
    $value=field('print_name',80,true);
    query('DELETE FROM print_names WHERE cid=? AND subject=?',$cid,$id);
    if($value!=='') query('INSERT INTO print_names VALUES(?,?,?)',$cid,$id,$value);
}
function renameMember(){
    global $cid;
    $a=member((int)field('id'));
    query("UPDATE accounts SET nickname=? WHERE cid=? AND id=? AND kind='staff'",field('nickname'),$cid,$a['id']);
    savePrintName($a['id']);
    audit('rename',(int)$a['id']);
    return 'Apelido atualizado.';
}
function authenticate(){
    limitAttempts('ip'.clientIp(),60);
    $code=strtoupper(field('code',16,true));
    $mode=$_POST['login_mode']??'';
    if($mode==='company'){
        check($code!=='','Informe o código da empresa.');
        $login='admin';
    }elseif($mode==='master'){
        check($code==='');
        $login=field('login',32);
    }elseif(($_POST['team_access']??null)==='1'){
        check($code!==''&&preg_match('/^[0-9]{1,32}$/D',$login=field('login',32)),'Confira os códigos da empresa e do colaborador.');
    }else{
        // Compatibilidade com formulários anteriores; sem código nunca vira admin de empresa.
        $login=field('login',32,true);
        if($login===''&&$code!=='') $login='admin';
    }
    check(preg_match('/^[A-Z0-9]*$/D',$code)&&preg_match('/^[a-zA-Z0-9]+$/D',$login));
    limitAttempts($code.'|'.strtolower($login),10);
    $company=$code===''?0:(one('SELECT id FROM companies WHERE code=? AND active=1',$code)['id']??-1);
    $a=one('SELECT * FROM accounts WHERE cid=? AND login=?',$company,$login);
    $pass=field('password');
    check($pass===$_POST['password'],'Evite espaços nas extremidades.');
    check($a && strlen($pass)<=72 && password_verify($pass,$a['secret']),'Acesso inválido ou empresa inativa.');
    // S18 · C03: depois do último dia acompanhado o PIN deixa de entrar, com a mesma mensagem genérica.
    if($a['kind']==='staff'){
        $zone=one('SELECT zone FROM companies WHERE id=?',$a['cid'])['zone']??'UTC';
        check(!staffEnded($a['cid'],$a['id'],$zone),'Acesso inválido ou empresa inativa.');
    }
    if($a['kind']==='staff'&&($_POST['team_access']??null)==='1'){
        $pair=$code.'|'.$a['login'];
        $previous=$_COOKIE[teamCodesName()]??null;
        if(($_POST['remember_codes']??null)==='1') teamCodesCookie($pair);
        elseif($previous!==null&&$previous!==$pair) teamCodesCookie('');
    }
    rotate($a);
    redirect($a['kind']==='staff'?'?ponto='.rawurlencode($code):'');
}
// Sprint 08: só identificadores. Este cookie não cria sessão e não é lido pela autenticação.
function teamCodesName(){return 'JornadaEquipe'.substr(md5($GLOBALS['base']),0,8);}
function teamCodesCookie($value){
    global $base,$config;
    $name=teamCodesName();
    setcookie($name,$value,['expires'=>$value===''?time()-86400:time()+30*86400,
        'path'=>$base.'app/','httponly'=>true,'secure'=>$config['secure']??true,'samesite'=>'Lax']);
    if($value==='') unset($_COOKIE[$name]);
}
function teamCodes(){
    $raw=$_COOKIE[teamCodesName()]??'';
    $codes=is_string($raw)&&preg_match('/^([A-Z0-9]{1,16})\|([0-9]{1,32})$/D',$raw,$m)?[$m[1],$m[2]]:['',''];
    $link=$_GET['empresa']??null;
    $colab=$_GET['colaborador']??null;
    $colab=is_string($colab)&&preg_match('/^[0-9]{1,32}$/D',$colab)?$colab:'';
    if(is_string($link)&&preg_match('/^[A-Za-z0-9]{1,16}$/D',$link)){
        $link=strtoupper($link);
        if($link!==$codes[0]) return [$link,$colab,false];
    }
    // Link de primeiro acesso de outra pessoa no mesmo aparelho: usa o código do link, sem "lembrados".
    if($colab!==''&&$colab!==$codes[1]) return [$codes[0]!==''?$codes[0]:(is_string($link)?$link:''),$colab,false];
    return [$codes[0],$codes[1],$codes[1]!==''];
}
function member($id){
    global $cid,$role,$uid;
    check($role==='admin'||($role==='staff'&&$uid===$id),'Acesso negado.');
    $a=one("SELECT * FROM accounts WHERE cid=? AND id=? AND kind='staff'",$cid,$id);
    check($a,'Colaborador indisponível.');
    return $a;
}
function issue($admin=false,$id=0){
    global $cid,$db;
    if($admin) $secret='Az!7'.bin2hex(random_bytes(12));
    else do{$secret=sprintf('%06d',random_int(0,999999));}while(!simplePin($secret));
    $GLOBALS['issued']=true;
    if($id){
        $a=one('SELECT * FROM accounts WHERE cid=? AND id=? AND kind=?',$cid,$id,$admin?'admin':'staff');
        check($a);
        if(!$admin) guardDemoChange($a);
        // S18 · C03: sem PIN novo para quem está com o acompanhamento encerrado; reative antes.
        if(!$admin) check(!staffEnded($cid,$id,$GLOBALS['company']['zone']),'Acompanhamento encerrado. Reative a pessoa para gerar um PIN temporário.');
        query('UPDATE accounts SET secret=?,temporary=1,revision=revision+1 WHERE cid=? AND id=?',password_hash($secret,PASSWORD_DEFAULT),$cid,$id);
        audit('reset',$id);
        $login=$a['login'];
    }else{
        $login=$admin?'admin':field('login',32);
        check($admin||preg_match('/^\d+$/D',$login));
        account($cid,$login,$admin?'Administrador':field('nickname'),$admin?'admin':'staff',$secret);
        $subject=$admin?0:(int)$db->lastInsertId();
        if(!$admin) savePrintName($subject);
        audit($admin?'create':'hire',$subject);
    }
    // Pop-up de entrega: PIN só nesta resposta (nunca em sessão ou log). No link ele vai no fragmento (#pin=),
    // que o navegador não envia ao servidor; a tela de bater ponto preenche o campo e apaga o fragmento.
    if(!$admin){
        $nick=$id?$a['nickname']:field('nickname');
        $GLOBALS['issuedKit']=['login'=>$login,'nickname'=>$nick,'pin'=>$secret,'first'=>!$id];
        return $id?"Novo PIN temporário de $nick gerado. Agora envie o novo acesso.":"Cadastro de $nick concluído. Agora envie o primeiro acesso.";
    }
    return "Login $login · acesso temporário $secret · copie agora, exibido uma única vez.";
}
function manage($action){
    global $cid,$db,$role,$uid,$me;
    if($action==='change'){
        guardDemoChange($me);
        $pass=field('password');
        check($pass===$_POST['password'],'Evite espaços nas extremidades.');
        strength($pass,$role==='staff',$role==='master');
        check(!password_verify($pass,$me['secret']),'Escolha um segredo diferente.');
        query('UPDATE accounts SET secret=?,temporary=0,revision=revision+1 WHERE cid=? AND id=?',password_hash($pass,PASSWORD_DEFAULT),$cid,$uid);
        $me['revision']++;
        rotate($me);
        return 'Acesso atualizado.';
    }
    check(!$me['temporary']);
    if($role==='master'){
        if($action==='create'){
            $code=companyCode();
            query('INSERT INTO companies(code,name,contact) VALUES(?,?,?)',$code,field('name',100),field('contact',100,true));
            $cid=(int)$db->lastInsertId();
            return "Empresa $code · ".issue(true);
        }
        $cid=(int)field('company');
        check(one('SELECT id FROM companies WHERE id=?',$cid));
        if($action==='reset') return issue(true,(int)field('id'));
        if($action==='edit') query('UPDATE companies SET name=?,contact=? WHERE id=?',field('name',100),field('contact',100,true),$cid);
        elseif($action==='toggle'){
            query('UPDATE companies SET active=1-active WHERE id=?',$cid);
            query('UPDATE accounts SET revision=revision+1 WHERE cid=?',$cid);
        }else check(false);
        audit($action,$cid);
    }elseif($role==='admin' && $action==='hire') return issue();
    elseif($role==='admin' && in_array($action,['reset','pin_issue','pin_dismiss'],true)) return decidePin($action);
    elseif($role==='admin' && $action==='rename') return renameMember();
    elseif($role==='admin' && in_array($action,['salary_enable','salary_disable'],true)) return changeSalaryPolicy($action);
    elseif($role==='admin' && in_array($action,['salary_profile_save','salary_profile_clear'],true)) return changeSalaryProfile($action);
    else return journeyAction($action);
    return 'Empresa atualizada.';
}
