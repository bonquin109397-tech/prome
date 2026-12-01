<?php
require_once __DIR__ . '/config/app.php';
try {$count=(int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();} catch(Throwable $e){$count=1;}
if($count>0)redirect('login.php');
$error=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$name=trim((string)($_POST['name']??''));$email=strtolower(trim((string)($_POST['email']??'')));$password=(string)($_POST['password']??'');
 if(strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<10){$error='Enter a name, valid email, and password of at least 10 characters.';}
 else{try{db()->beginTransaction();$s=db()->prepare("INSERT INTO users(name,email,password_hash,role,active) VALUES(?,?,?, 'ADMIN',1)");$s->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);db()->commit();redirect('login.php');}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();log_error('Initial administrator setup failed',['error'=>$e->getMessage()]);$error='Unable to create the administrator.';}}
}
?>
<!doctype html><html lang="en" data-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>First Administrator Setup</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/css/app.css"></head><body class="auth-page"><main class="auth-card glass-card"><div class="brand-mark large">S</div><h1>Initial Administrator</h1><p>Create the secure first administrator account.</p><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif?><form method="post"><?=csrf_field()?> <label class="form-label">Name</label><input class="form-control" name="name" required><label class="form-label mt-3">Email</label><input class="form-control" name="email" type="email" required><label class="form-label mt-3">Password</label><input class="form-control" name="password" type="password" minlength="10" required><button class="btn btn-brand w-100 mt-4">Create Administrator</button></form></main></body></html>
