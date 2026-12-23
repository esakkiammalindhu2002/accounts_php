<?php require '../includes/functions.php'; $error='';
if(user()['role']!=='admin'){http_response_code(403);exit('Admins only');}
if($_SERVER['REQUEST_METHOD']==='POST'){checkPost();$error=atomic(function(){
 $role=pick(post('role'),['admin','accountant','staff']);$name=need('username');$p=is_string($_POST['password']??null)?$_POST['password']:'';
 if($p!==''&&strlen($p)<10)throw new InvalidArgumentException('Password needs 10 or more characters.');
 $u=q('SELECT id FROM users WHERE username=?',[$name])->fetch();$on=post('status')==='Active'?1:0;
 if($u){if($u['id']==user()['id']&&($role!=='admin'||!$on))throw new InvalidArgumentException('You cannot remove your own admin access.');
  q('UPDATE users SET role=?,active=? WHERE id=?',[$role,$on,$u['id']]);if($p!=='')q('UPDATE users SET password_hash=? WHERE id=?',[password_hash($p,PASSWORD_DEFAULT),$u['id']]);$id=$u['id'];}
 else{if($p==='')throw new InvalidArgumentException('Enter a password.');q('INSERT INTO users(username,password_hash,role,active) VALUES(?,?,?,?)',[$name,password_hash($p,PASSWORD_DEFAULT),$role,$on]);$id=db()->lastInsertId();}
 audit('save user',$id);});
 if(!$error){header('Location: index.php');exit;}}
require '../includes/header.php';echo '<h1 class="h3">Users</h1><p>Enter an existing username to change that user. Leave the password empty to keep it.</p>';
opened();field('username','Username','text',true);field('password','Password','password');select('role','Role',['staff','accountant','admin']);select('status','Status',['Active','Inactive']);closed('Save user');
table(['Username','Role','Status'],rows("SELECT username,role,IF(active,'Active','Inactive') FROM users"));
require '../includes/footer.php';
