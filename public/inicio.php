<?php
// Raiz do subdomínio da equipe: escolha entre bater o ponto e gerir a equipe. Sem sessão, sem gravar nada.
require __DIR__.'/../src/base.php';
header('X-Robots-Tag: noindex, nofollow');
$me=null;$role='';
layout('Bater ponto ou gerir equipe');
$landing=is_string($config['landing_url']??null)?$config['landing_url']:'';
echo '<section class="narrow inicio"><p class="eyebrow">'.PRODUCT.' · grátis</p><h1>O que você quer fazer?</h1>';
echo '<div class="inicio-acoes"><a class="btn inicio-ponto" href="'.h($base).'app/?acesso=equipe"><b>Bater ponto</b><small>Sou da equipe: código e PIN</small></a>';
echo '<a class="btn ghost inicio-gestor" href="'.h($base).'app/?acesso=gestor"><b>Entrar e gerir equipe</b><small>Sou o gestor: código da empresa e senha</small></a></div>';
echo '<p class="muted">Primeira vez? <a href="'.h($base).'app/?acesso=cadastro&amp;ref=inicio-ponto">Cadastrar minha empresa grátis</a>'.($landing!==''?' · <a href="'.h($landing).'">Conhecer o '.PRODUCT.'</a>':'').'</p></section>';
footer();
