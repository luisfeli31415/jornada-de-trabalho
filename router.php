<?php
// Roteador exclusivo do servidor PHP de desenvolvimento.
$path=parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if($path==='/' || $path==='/index.php') {require __DIR__.'/public/index.php';return true;}
if($path==='/app' || $path==='/app/' || $path==='/app/index.php') {require __DIR__.'/public/app/index.php';return true;}
if($path==='/inicio.php' || $path==='/style.php' || preg_match('~^/assets/[A-Za-z0-9._-]+$~D',$path??'')){
    if(is_file(__DIR__.'/public'.$path)) return false;
}
http_response_code(404);
echo 'Página não encontrada.';
