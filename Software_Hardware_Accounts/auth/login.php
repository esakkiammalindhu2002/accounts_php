<?php require '../includes/functions.php'; $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){checkPost(false);
 $u=q('SELECT * FROM users WHERE username=? AND active=1',[post('username')])->fetch();
 if($u&&password_verify(is_string($_POST['password']??null)?$_POST['password']:'',$u['password_hash'])){session_regenerate_id(true);$_SESSION['user']=['id'=>$u['id'],'role'=>$u['role']];header('Location: ../dashboard/index.php');exit;}
 $error='Wrong username or password.';}
require '../includes/header.php'; ?>
<form method="post" class="card card-body mx-auto" style="max-width:360px"><h1 class="h4">Log in</h1><?=csrf()?><label>Username<input class="form-control mb-2" name="username" required></label><label>Password<input class="form-control mb-3" type="password" name="password" required></label><button class="btn btn-primary">Log in</button></form>
<?php require '../includes/footer.php';
