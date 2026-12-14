<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../conn.php';
$username=trim(readline('Registrar username (max 11 characters): '));$name=trim(readline('Full name (max 20 characters): '));$password=readline('Password (min 12 characters; visible): ');
if(!preg_match('/^[A-Za-z0-9_.-]{1,11}$/D',$username)||$name===''||strlen($name)>20||strlen($password)<12)exit("Invalid account details.\n");
$s=$conn->prepare('SELECT ID FROM usertbl WHERE username=?');$s->bind_param('s',$username);$s->execute();if($s->get_result()->num_rows)exit("Username already exists.\n");$hash=password_hash($password,PASSWORD_DEFAULT);$s=$conn->prepare("INSERT INTO usertbl(username,password,fullname,user_type) VALUES(?,?,?,'registrar')");$s->bind_param('sss',$username,$hash,$name);$s->execute();echo "Registrar created.\n";
