<?php
// Caixa de feedback: o recado fica guardado aqui e é entregue ao Painel Aegix (endereço interno, só no servidor).
// Não envia códigos de empresa ou colaborador, PIN, senha, IP nem navegador.
const FEEDBACK_KINDS=['sugestao'=>'Sugestão','problema'=>'Algo não funcionou','elogio'=>'Elogio'];

function feedbackPage(){
    global $role;
    if($role==='staff') return 'bater-ponto';
    if($role==='admin') return isset($_GET['id'])?'mes-colaborador':(isset($_GET['cartaz'])?'cartaz':'painel');
    $m=$_GET['acesso']??(isset($_GET['ponto'])?'equipe':'');
    return in_array($m,['equipe','gestor','cadastro','pin'],true)?'entrada-'.$m:'entrada';
}
function feedbackStamp($t){return $t.'.'.substr(hash_hmac('sha256','fb|'.$t,$_SESSION['csrf']??''),0,16);}
function feedbackEnabled(){return ($GLOBALS['config']['feedback_enabled']??false)===true;}
function feedbackForm(){
    if(!feedbackEnabled()) return;
    if(empty($_SESSION['csrf'])) return;
    // Envio com erro: o formulário volta aberto e com o que a pessoa escreveu.
    $again=$_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='feedback'&&http_response_code()>=400;
    $val=fn($k,$max)=>$again&&is_string($_POST[$k]??null)?mb_substr($_POST[$k],0,$max):'';
    $kindNow=$again&&is_string($_POST['kind']??null)&&isset(FEEDBACK_KINDS[$_POST['kind']])?$_POST['kind']:'sugestao';
    echo '<details class="feedback-box" data-feedback-box'.($again?' open data-feedback-again':'').'><summary>Enviar sugestão ou problema</summary>';
    echo '<form method="post" class="feedback-form" data-feedback-form><input type="hidden" name="action" value="feedback"><input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
    echo '<input type="hidden" name="fb_t" value="'.h(feedbackStamp(time())).'">';
    echo '<p class="feedback-lead">O recado vai direto para a equipe responsável por esta instalação do '.PRODUCT.'.</p>';
    if($again&&!empty($GLOBALS['notice'])) echo '<p class="warn feedback-err" role="alert">'.h($GLOBALS['notice']).'</p>';
    echo '<fieldset class="feedback-kinds"><legend>Sobre o quê?</legend>';
    foreach(FEEDBACK_KINDS as $k=>$label) echo '<label><input type="radio" name="kind" value="'.$k.'"'.($k===$kindNow?' checked':'').'> '.h($label).'</label>';
    echo '</fieldset><label>Mensagem<textarea name="message" rows="4" minlength="10" maxlength="1500" required placeholder="Conte o que aconteceu ou o que poderia melhorar.">'.h($val('message',1500)).'</textarea></label>';
    echo '<label>Seu WhatsApp ou e-mail <span class="muted">(opcional, se quiser resposta)</span><input name="contact" maxlength="120" autocomplete="off" value="'.h($val('contact',120)).'"></label>';
    // Isca para robôs: invisível para pessoas.
    echo '<label class="fb-hp" aria-hidden="true">Site<input name="website" tabindex="-1" autocomplete="off"></label>';
    echo '<p class="muted feedback-note">Não escreva PIN, senha ou códigos de acesso.</p><button>Enviar recado</button></form></details>';
}
function feedbackText($key,$max,$min=0){
    $s=$_POST[$key]??'';
    check(is_string($s)&&mb_check_encoding($s,'UTF-8'),'Confira a mensagem.');
    $s=trim(str_replace(["\r\n","\r"],"\n",$s));
    $s=preg_replace('/[^\P{C}\n\t]/u','',$s);
    $s=preg_replace("/\n{3,}/","\n\n",$s);
    check(mb_strlen($s)<=$max,'Mensagem muito longa: use até '.$max.' caracteres.');
    check(mb_strlen($s)>=$min,$min?'Escreva um pouco mais (pelo menos '.$min.' letras).':'Confira os campos.');
    return $s;
}
function sendFeedback($me){
    check(feedbackEnabled(),'O envio de feedback está desativado nesta instalação.');
    global $company,$role,$cid;
    $back=preg_replace('/[^A-Za-z0-9=&_.%-]/','',$_SERVER['QUERY_STRING']??'');
    $back=$back!==''?'?'.$back:($role==='staff'&&!empty($company['code'])?'?ponto='.rawurlencode($company['code']):'');
    // Robôs: isca preenchida ou envio rápido demais. Responde como se tivesse dado certo.
    $stamp=is_string($_POST['fb_t']??null)?$_POST['fb_t']:'';
    $t=explode('.',$stamp)[0];
    $okStamp=ctype_digit($t)&&hash_equals(feedbackStamp((int)$t),$stamp);
    $age=time()-(int)$t;
    if(($_POST['website']??'')!==''||!$okStamp||$age<3||$age>86400){
        $_SESSION['notice']='Obrigado! Seu recado foi enviado.';
        redirect($back);
    }
    $kind=$_POST['kind']??'';
    check(is_string($kind)&&isset(FEEDBACK_KINDS[$kind]),'Escolha sobre o que é o recado.');
    $msg=feedbackText('message',1500,10);
    check(preg_match_all('~https?://|www\.~i',$msg)<=2,'Use no máximo dois links na mensagem.');
    $contact=feedbackText('contact',120);
    // Limites contam só recados válidos: por endereço (5 por hora) e no total (300 por dia).
    $ip=clientIp();
    limitAttempts('feedback|'.$ip,5,3600,'Você já mandou vários recados nesta hora. Tente de novo mais tarde.');
    limitAttempts('feedback-all',300,86400,'Recebemos muitos recados hoje. Tente de novo amanhã.');
    query('INSERT INTO feedbacks(cid,role,kind,page,message,contact,company_name,created) VALUES(?,?,?,?,?,?,?,?)',
        $me?$cid:null,$role==='admin'?'gestor':($role==='staff'?'colaborador':'visitante'),$kind,feedbackPage(),$msg,$contact!==''?$contact:null,
        $me?($company['name']??null):null,gmdate('Y-m-d H:i:s'));
    feedbackDeliver();
    $_SESSION['notice']='Obrigado! Seu recado foi enviado para a equipe responsável por esta instalação.';
    redirect($back);
}
function feedbackToken(){
    global $config;
    $dir=getenv('CREDENTIALS_DIRECTORY');
    if($dir&&is_readable($dir.'/painel-feedback')) return trim((string)file_get_contents($dir.'/painel-feedback'));
    return is_string($config['painel_feedback_token']??null)?$config['painel_feedback_token']:'';
}
// Entrega ao painel: até 10 pendentes por vez; para no primeiro erro (painel fora do ar) e tenta de novo depois.
function feedbackDeliver($limit=10){
    if(!feedbackEnabled()) return;
    global $config;
    $url=$config['painel_feedback_url']??'';
    $token=feedbackToken();
    if(!is_string($url)||!preg_match('~^http://127\.0\.0\.1:[0-9]{2,5}/~',$url)||strlen($token)<32) return;
    $origin=($config['ambiente']??'')==='producao'?'producao':'dev';
    foreach(query('SELECT * FROM feedbacks WHERE delivered IS NULL AND attempts<50 ORDER BY id LIMIT '.(int)$limit)->fetchAll() as $f){
        $body=json_encode(['origem'=>$origin,'externo_id'=>(int)$f['id'],'papel'=>$f['role'],'tipo'=>$f['kind'],'pagina'=>$f['page'],
            'mensagem'=>$f['message'],'contato'=>$f['contact'],'empresa'=>$f['company_name'],'criado_em'=>$f['created'].'Z'],JSON_UNESCAPED_UNICODE);
        $ctx=stream_context_create(['http'=>['method'=>'POST','timeout'=>2,'ignore_errors'=>true,'content'=>$body,
            'header'=>"Content-Type: application/json\r\nAccept: application/json\r\nX-Jornada-Token: $token\r\n"]]);
        $ok=@file_get_contents($url,false,$ctx)!==false;
        $head=function_exists('http_get_last_response_headers')?(http_get_last_response_headers()??[]):[];
        $ok=$ok&&preg_match('~^HTTP/\S+\s+2\d\d~',$head[0]??'');
        $now=gmdate('Y-m-d H:i:s');
        if($ok){query('UPDATE feedbacks SET delivered=?,tried=? WHERE id=?',$now,$now,$f['id']);continue;}
        query('UPDATE feedbacks SET attempts=attempts+1,tried=? WHERE id=?',$now,$f['id']);
        break;
    }
}
// Nova tentativa para pendentes: no máximo a cada 10 minutos, ao abrir o painel do gestor.
function feedbackRetry(){
    if(!feedbackEnabled()) return;
    $p=one('SELECT MAX(tried) AS t, COUNT(*) AS n FROM feedbacks WHERE delivered IS NULL AND attempts<50');
    if(!$p||!(int)$p['n']) return;
    if($p['t']&&strtotime($p['t'].' UTC')>time()-600) return;
    feedbackDeliver();
}
