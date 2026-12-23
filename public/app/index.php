<?php
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
// Link da empresa enviado à equipe: ?ponto=CODIGO leva direto a bater o ponto.
if(is_string($_GET['ponto']??null)&&!isset($_GET['acesso'])){$_GET['acesso']='equipe';$_GET['empresa']=$_GET['ponto'];}
require __DIR__.'/../../src/db.php';
require __DIR__.'/../../src/access.php';
require __DIR__.'/../../src/pin.php';
require __DIR__.'/../../src/journey.php';
require __DIR__.'/../../src/feedback.php';
// Atalho na tela inicial: manifesto por empresa, abre direto em bater ponto.
if(isset($_GET['manifesto'])){
    $code=is_string($_GET['manifesto'])&&preg_match('/^[A-Za-z0-9]{1,16}$/D',$_GET['manifesto'])?strtoupper($_GET['manifesto']):'';
    $name=$code!==''?(one('SELECT name FROM companies WHERE code=? AND active=1',$code)['name']??''):'';
    if($name==='') $code='';
    header('Content-Type: application/manifest+json; charset=utf-8');
    echo json_encode(['name'=>'Bater ponto · '.($name!==''?$name:PRODUCT),'short_name'=>'Bater ponto','description'=>'Ponto pelo celular · '.PRODUCT.' · edição comunitária',
        'start_url'=>$base.'app/'.($code!==''?'?ponto='.rawurlencode($code):'?acesso=equipe'),'scope'=>$base.'app/','display'=>'standalone',
        'background_color'=>'#091735','theme_color'=>'#091735','lang'=>'pt-BR',
        'icons'=>[['src'=>asset('icone-192.png'),'sizes'=>'192x192','type'=>'image/png'],['src'=>asset('icone-512.png'),'sizes'=>'512x512','type'=>'image/png','purpose'=>'any maskable']]],
        JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
session_name('JORNADA'.substr(md5($base),0,8));
session_start(['use_strict_mode'=>1,'cookie_path'=>$base,'cookie_httponly'=>1,'cookie_samesite'=>'Lax','cookie_secure'=>$config['secure']??true]);
if(!isset($_SESSION['csrf'])||($_SESSION['last']??time())<time()-3600) rotate();
$_SESSION['last']=time();
$cid=(int)$_SESSION['cid'];
$uid=(int)$_SESSION['id'];
function currentAccount($lock=false){
    global $cid,$uid,$sqlite,$company;
    $suffix=$lock&&!$sqlite?' FOR UPDATE':'';
    // Serializa alterações e fechamentos da mesma empresa.
    $company=one('SELECT * FROM companies WHERE id=? AND active=1'.$suffix,$cid);
    if($cid&&!$company) return false;
    $a=one('SELECT * FROM accounts WHERE cid=? AND id=? AND revision=?'.$suffix,$cid,$uid,$_SESSION['rev']);
    // S18 · C03: sessão aberta antes do fim agendado termina quando o último dia acompanhado passa.
    if($a&&$a['kind']==='staff'&&staffEnded($cid,$uid,$company['zone'])) return false;
    return $a;
}
$me=currentAccount();
$role=$me['kind']??'';
$notice=$_SESSION['notice']??'';
// Recados que não chegaram ao painel: nova tentativa ao abrir o painel do gestor (no máximo a cada 10 min).
if($role==='admin'&&$_SERVER['REQUEST_METHOD']==='GET'){try{feedbackRetry();}catch(Throwable $e){}}
unset($_SESSION['notice']);
try{
    if($_SERVER['REQUEST_METHOD']==='POST'){
        check(hash_equals($_SESSION['csrf'],field('csrf')),'Sessão expirada.');
        $action=field('action');
        if($action==='switch_access'){
            $target=field('target');
            check($me && in_array($target,['cadastro','gestor','equipe','pin','master'],true));
            rotate();
            redirect('?acesso='.$target);
        }
        if($action==='login') check(!$me,'Você já está conectado. Saia para trocar de acesso.');
        if($action==='logout'){rotate();redirect($role==='staff'?(!empty($company['code'])?'?ponto='.rawurlencode($company['code']):'?acesso=equipe'):'');}
        if($action==='forget_codes'){
            teamCodesCookie('');
            if($role==='staff') rotate();
            redirect('?acesso=equipe');
        }
        // Sprint 07: cadastro livre usa transação própria e termina em redirect ou exceção.
        if($action==='signup') signup($me);
        // Caixa de feedback: aceita com ou sem login; termina em redirect ou exceção.
        if($action==='feedback') sendFeedback($me);
        if(!$me && $action==='pin_request') requestPin();
        if($action==='login'){
            $entry=$_GET['acesso']??'';
            $team=($_POST['team_access']??'')==='1';
            $mode=$_POST['login_mode']??'';
            check(match($entry){
                'equipe'=>$team && $mode==='',
                'gestor'=>!$team && $mode==='company',
                'master'=>!$team && $mode==='master',
                ''=>true, // formulários anteriores em /app/
                default=>false,
            },'Confira o tipo de acesso e tente novamente.');
            authenticate();
        }
        $db->beginTransaction();
        $me=currentAccount(true);
        check($me,'Entre novamente.');
        $message=manage($action);
        $db->commit();
        if(!empty($issued)){
            // Exibe uma vez, sem persistir o segredo na sessão.
            $notice=$message;
            $cid=(int)$_SESSION['cid'];
            $_SESSION['csrf']=bin2hex(random_bytes(32));
        }else{
            $_SESSION['notice']=$message;
            redirect($returnTo??($role==='staff'&&!empty($company['code'])?'?ponto='.rawurlencode($company['code']):''));
        }
    }
    if(isset($_GET['export'])) {
        check($me&&!$me['temporary']&&$cid,'Acesso negado.');
        exportReport();
    }
}catch(DomainException|PDOException $e){
    if($db->inTransaction()) $db->rollBack();
    if($e instanceof PDOException && $e->getCode()!='23000') throw $e;
    http_response_code(isset($_GET['export'])?403:422);
    $notice=$e instanceof DomainException?$e->getMessage():'Código já cadastrado ou operação já registrada.';
    if(isset($_GET['export'])) exit(h($notice));
    $cid=(int)$_SESSION['cid'];
}
require __DIR__.'/../../src/views.php';
