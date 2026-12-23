<?php // run from the terminal only: php setup.php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/config/database.php';
$u=trim(readline('Admin username: '));$p=readline('Password (10+ characters, visible as you type): ');
if($u===''||strlen($p)<10)exit("Not created.\n");
try{db()->prepare("INSERT INTO users(username,password_hash,role) VALUES(?,?,'admin')")->execute([$u,password_hash($p,PASSWORD_DEFAULT)]);}catch(PDOException $x){exit("Not created: ".($x->getCode()==='23000'?'that username already exists.':$x->getMessage())."\n");}
echo "Administrator created.\n";
