<?php
if(PHP_SAPI!=='cli') exit;
$login=$argv[1]??'';
if(!preg_match('/^[A-Za-z0-9]{3,32}$/D',$login)){fwrite(STDERR,"Uso: php bin/bootstrap-master.php LOGIN (senha forte via stdin)\n");exit(1);}
require __DIR__.'/../src/db.php';
if(one('SELECT id FROM accounts WHERE cid=0 AND login=?',$login)) exit("Conta existente preservada.\n");
$password=rtrim((string)fgets(STDIN),"\r\n");
try{strength($password,false,true);}catch(DomainException $e){fwrite(STDERR,$e->getMessage());exit(1);}
account(0,$login,$login,'master',$password);
echo "Conta criada.\n";
