<?php
if(PHP_SAPI!=='cli') exit;
require __DIR__.'/../src/db.php';
$sql=file_get_contents(__DIR__.'/../schema.sql');
if($sqlite) $sql=str_replace('INT AUTO_INCREMENT PRIMARY KEY','INTEGER PRIMARY KEY',$sql);
foreach(explode(';',$sql) as $ddl) if(trim($ddl)) $db->exec($ddl);
echo "Migração concluída.\n";
