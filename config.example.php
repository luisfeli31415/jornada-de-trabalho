<?php
// Copie para config.php, fora de public/. Nunca versione o arquivo real.
return [
    'ambiente' => 'dev',
    'base_path' => '/',
    'public_url' => 'http://127.0.0.1:8080/',
    'canonical' => '',
    'secure' => false, // APENAS desenvolvimento local. Em HTTPS use true.
    'db_dsn' => getenv('JORNADA_DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=jornada;charset=utf8mb4',
    'db_user' => getenv('JORNADA_DB_USER') ?: 'jornada',
    'db_password' => getenv('JORNADA_DB_PASSWORD') ?: '',
    'cadastro_aberto' => true,
    'pedidos_pin' => true,
    'salario_publico' => true,
    'link_curto' => false,
    'proxy_ip_header' => '',
    'landing_url' => '',
    'feedback_enabled' => false,
    'painel_feedback_url' => '',
    'painel_feedback_token' => '',
];
