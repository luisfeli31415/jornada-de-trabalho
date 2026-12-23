<?php
date_default_timezone_set('UTC');
ini_set('display_errors','0');
ini_set('log_errors','0');
set_exception_handler(function(Throwable $e){
    error_log(gmdate('c').' '.$e::class.' '.basename($e->getFile()).':'.$e->getLine()."\n",3,__DIR__.'/../errors.log');
    http_response_code(500);
    echo "Falha interna. Confira a configuração ou tente novamente.\n";
    exit(1);
});
$file=getenv('AEGIX_JORNADA_CONFIG_FILE') ?: '/etc/aegix-jornada/config.php';
$config=require $file;
$base='/'.trim(getenv('AEGIX_JORNADA_BASE') ?: $config['base_path'],'/');
if($base!='/') $base.='/';
if(!preg_match('~^/[a-zA-Z0-9_/-]*$~D',$base)||str_contains($base,'//')) throw new Exception;
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
const PRODUCT='Jornada de trabalho';
// Minutos inteiros como 8h05; o sinal é preservado para diferenças.
function hm($min){
    $min=(int)$min;
    return ($min<0?'−':'').intdiv(abs($min),60).'h'.sprintf('%02d',abs($min)%60);
}
function badge($ok,$yes,$no){return '<span class="badge '.($ok?'ok':'bad').'">'.h($ok?$yes:$no).'</span>';}
// Sprint 07: cadastro aberto. A chave cadastro_aberto só abre com true literal.
// Sem a chave, apenas ambiente dev ou teste abre; producao ou qualquer outro valor fica fechado.
function signupOpen(){
    global $config;
    if(array_key_exists('cadastro_aberto',$config)) return $config['cadastro_aberto']===true;
    return in_array($config['ambiente']??'',['dev','teste'],true);
}
// Inteiro positivo opcional da configuração; valores ausentes ou inválidos usam o padrão.
function setting($key,$default){
    global $config;
    $v=$config[$key]??$default;
    return is_int($v)&&$v>0?$v:$default;
}
// Endereço absoluto (QR code, prévia do link, cartaz). O gateway repassa Host e X-Forwarded-Proto.
// Arquivo estático com versão pelo conteúdo: troca o endereço a cada publicação (sem cache velho na Cloudflare).
function asset($file){
    static $v=[];
    $path=dirname(__DIR__).'/public/assets/'.$file;
    $v[$file]??=is_file($path)?substr(md5_file($path),0,8):'0';
    return $GLOBALS['base'].'assets/'.$file.'?v='.$v[$file];
}
// Mesmo arquivo com versão, relativo à base (para appUrl: prévia do WhatsApp e links absolutos).
function assetRel($file){return substr(asset($file),strlen($GLOBALS['base']));}
function appUrl($path=''){
    global $base,$config;
    // Produção: endereço público fixo (links, QR code e prévia), sem depender do Host recebido.
    if(!empty($config['public_url'])&&is_string($config['public_url'])) return rtrim($config['public_url'],'/').'/'.ltrim($path,'/');
    $host=$_SERVER['HTTP_HOST']??'';
    if(!is_string($host)||!preg_match('/^[A-Za-z0-9.-]+(:[0-9]{1,5})?$/D',$host)) $host='localhost';
    $https=($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https'||!empty($_SERVER['HTTPS'])||($config['secure']??true);
    return ($https?'https':'http').'://'.$host.$base.$path;
}
// Link da empresa para a equipe: curto (/p/CODIGO) quando o ambiente tem a rota; senão ?ponto=CODIGO.
function teamUrl($code){
    global $config;
    return appUrl(!empty($config['link_curto'])?'p/'.rawurlencode($code):'app/?ponto='.rawurlencode($code));
}
// IP do visitante: atrás do túnel local o REMOTE_ADDR é 127.0.0.1; só então vale o cabeçalho configurado.
function clientIp(){
    global $config;
    $ip=(string)($_SERVER['REMOTE_ADDR']??'');
    $hdr=$config['proxy_ip_header']??'';
    if($hdr&&in_array($ip,['127.0.0.1','::1'],true)){
        $v=trim((string)($_SERVER[$hdr]??''));
        if(filter_var($v,FILTER_VALIDATE_IP)) return $v;
    }
    return $ip;
}
// Tela da equipe: manifesto do atalho, ícone e prévia para WhatsApp com o nome da loja.
function teamHead(){
    global $me,$mode,$company,$base;
    $team=empty($me)?($mode??'')==='equipe':(($me['kind']??'')==='staff');
    if(!$team) return;
    $code=!empty($me)?($company['code']??''):(function_exists('teamCodes')?teamCodes()[0]:'');
    $name=!empty($me)?($company['name']??''):($code!==''&&function_exists('one')?(one('SELECT name FROM companies WHERE code=? AND active=1',$code)['name']??''):'');
    if($name==='') $code='';
    $title='Bater ponto · '.($name!==''?$name:PRODUCT);
    echo '<link rel="manifest" href="'.h($base.'app/?manifesto='.rawurlencode($code)).'">'."\n";
    echo '<meta name="theme-color" content="#091735"><link rel="apple-touch-icon" href="'.h(asset('icone-192.png')).'"><meta name="apple-mobile-web-app-title" content="Bater ponto"><meta name="apple-mobile-web-app-capable" content="yes">'."\n";
    echo '<meta property="og:type" content="website"><meta property="og:site_name" content="'.PRODUCT.'"><meta property="og:title" content="'.h($title).'">'
        .'<meta property="og:description" content="Abra para registrar entrada, intervalo e saída pelo celular. Use seu código de colaborador e seu PIN.">'
        .'<meta property="og:image" content="'.h(appUrl(assetRel('og-ponto.png'))).'"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">'
        .($code!==''?'<meta property="og:url" content="'.h(teamUrl($code)).'">':'').'<meta name="twitter:card" content="summary_large_image">'."\n";
}
function layout($title,$home=false){
    global $config,$base,$role,$me,$switching;
    $sectionMode=empty($switching)&&!$home&&!isset($_GET['export'])&&!empty($me)&&empty($me['temporary'])?($role??''):'';
    $doc=!$home&&isset($_GET['export']);
    // Sprint 01: só a home em produção é indexável; DEV e rotas internas nunca.
    $private=!$home || $config['ambiente']!=='producao';
    if($private) header('X-Robots-Tag: noindex, nofollow');
    header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($title===PRODUCT?$title:$title.' | '.PRODUCT)?></title>
<?php if($private) echo '<meta name="robots" content="noindex, nofollow">'."\n"; ?>
<link rel="icon" type="image/png" sizes="192x192" href="<?=h(asset('icone-192.png'))?>">
<?php if($home){ ?>
<meta name="description" content="Controle de horas gratuito para pequenos comércios: registre entrada, intervalo e saída, confira pendências, feche o mês e estime horas extras.">
<?php if(!$private && !empty($config['canonical'])) echo '<link rel="canonical" href="'.h($config['canonical']).'">'."\n";
} ?>
<?php if(!$home) teamHead(); ?>
<link rel="stylesheet" href="<?=$base?>style.php">
<?php if(!$home&&!$doc): ?><link rel="stylesheet" media="screen" href="<?=h(asset('editorial.css'))?>"><?php endif; ?>
</head>
<body class="<?=$home?'pg-home':'pg-app'?><?=$doc?' pg-doc':''?>">
<a class="skip" href="#conteudo">Pular para o conteúdo</a>
<header class="top"><nav aria-label="Principal">
<span class="brandline"><a class="brand" href="<?=$base?>"><span aria-hidden="true">▰</span> <?=PRODUCT?></a><?php if(!$doc) echo freeTag(); ?></span>
<?php if(!$doc): ?><div class="links">
<?php if($sectionMode==='admin'): ?>
<?php $p=isset($_GET['cartaz'])||(int)($_GET['id']??0)>0?'./':''; ?><a href="<?=$p?>#fechar-mes">Fechar o mês</a><a href="<?=$p?>#equipe">Equipe</a><a href="<?=$p?>#jornada-mensal">Acompanhamento mensal</a>
<?php elseif($sectionMode==='staff'): ?>
<a href="#ponto">Bater ponto</a><a href="#jornada-mensal">Meu mês</a>
<a href="?week=atual#escala">Minha escala</a>
<?php form('logout');submit('Sair','ghost'); ?>
<?php else: ?>
<a href="<?=$base?>app/?acesso=equipe">Bater ponto</a><a href="<?=$base?>app/?acesso=gestor">Entrar e gerir equipe</a><?php if(signupOpen()&&($GLOBALS['mode']??'')!=='equipe') echo '<a class="nav-cta" href="'.$base.'app/?acesso=cadastro">Cadastrar empresa</a>'; ?>
<?php endif; ?></div><?php endif; ?>
</nav></header>
<main id="conteudo">
<?php }
const AEGIX='https://grupoaegix.com/';
const AEGIX_ETIQUETAS='https://morvia.conveniolinklocal.com.br/etiquetas/';
const AEGIX_MORVIA='https://morvia.conveniolinklocal.com.br/';
// Conversão: selo em todas as telas deixando claro que é gratuito e oferecido pela Aegix.
function freeTag(){return '<span class="free-tag"><b>Grátis</b> · edição comunitária</span>';}
function footer(){
    echo '</main><footer class="foot">';
    if(function_exists('feedbackForm')&&!isset($_GET['export'])) feedbackForm();
    echo '<p><b>'.PRODUCT.'</b> é uma edição comunitária do projeto original da <a href="'.AEGIX.'" rel="noopener">Aegix</a>, estúdio de software para o varejo. Esta instalação é independente. Conheça também o <a href="'.AEGIX_ETIQUETAS.'" rel="noopener">Etiquetas Ads</a> e o <a href="'.AEGIX_MORVIA.'" rel="noopener">Morvia</a>.</p>'
        .'<p>Ferramenta de acompanhamento: não substitui registro oficial de ponto, folha de pagamento, holerite ou obrigações trabalhistas.</p></footer><script defer src="'.h(asset('senha.js')).'"></script><script defer src="'.h(asset('feedback.js')).'"></script></body></html>';
}
