<?php
require_admin();
$message=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=$_POST['action']??'';
 try{
  if($action==='add'){
   $name=trim((string)$_POST['name']);$email=strtolower(trim((string)$_POST['email']));$role=$_POST['role']==='ADMIN'?'ADMIN':'AGENT';$password=(string)$_POST['password'];
   if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<10)throw new InvalidArgumentException('Valid email and a 10-character password are required.');
   $s=db()->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)");$s->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role]);$message='User created.';
  }elseif($action==='role'){
   $id=(int)$_POST['id'];$role=$_POST['role']==='ADMIN'?'ADMIN':'AGENT';
   $s=db()->prepare("UPDATE users SET role=? WHERE id=?");$s->execute([$role,$id]);$message='Role updated.';
  }elseif($action==='deactivate'){
   $id=(int)$_POST['id'];$activeAdmins=(int)db()->query("SELECT COUNT(*) FROM users WHERE role='ADMIN' AND active=1")->fetchColumn();
   $target=db()->prepare("SELECT role,active FROM users WHERE id=?");$target->execute([$id]);$u=$target->fetch();
   if($u&&$u['role']==='ADMIN'&&$u['active']&&$activeAdmins<=1)throw new RuntimeException('The last active administrator cannot be deactivated.');
   $s=db()->prepare("UPDATE users SET active=0 WHERE id=?");$s->execute([$id]);$message='User deactivated.';
  }
 }catch(Throwable $e){$message=$e->getMessage();}
}
$users=db()->query("SELECT id,name,email,role,active,last_login_at,created_at FROM users ORDER BY created_at DESC")->fetchAll();
?>
<?php if($message):?><div class="alert alert-light"><?=e($message)?></div><?php endif?>
<button class="btn btn-brand mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#addUser">Add User</button>
<div id="addUser" class="collapse mb-3"><div class="glass-card p-3"><form method="post" class="row g-2"><?=csrf_field()?><input type="hidden" name="action" value="add"><div class="col-md-3"><input class="form-control" name="name" placeholder="Name" required></div><div class="col-md-3"><input class="form-control" name="email" type="email" placeholder="Email" required></div><div class="col-md-2"><select class="form-select" name="role"><option>AGENT</option><option>ADMIN</option></select></div><div class="col-md-2"><input class="form-control" name="password" type="password" minlength="10" placeholder="Password" required></div><div class="col-md-2"><button class="btn btn-brand w-100">Add</button></div></form></div></div>
<div class="glass-card p-3"><table class="data-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($users as$u):?><tr><td><?=e($u['name'])?></td><td><?=e($u['email'])?></td><td><?=e($u['role'])?></td><td><span class="badge-soft"><?=((int)$u['active'])?'ACTIVE':'INACTIVE'?></span></td><td><?php if($u['id']!=(int)current_user()['id']):?><form method="post" class="d-inline-flex gap-2"><?=csrf_field()?> <input type="hidden" name="id" value="<?=$u['id']?>"><input type="hidden" name="action" value="role"><select class="form-select form-select-sm" name="role"><option <?=$u['role']==='AGENT'?'selected':''?>>AGENT</option><option <?=$u['role']==='ADMIN'?'selected':''?>>ADMIN</option></select><button class="btn btn-sm btn-outline-secondary" type="submit">Save</button></form><form method="post" class="d-inline ms-1" onsubmit="return confirm('Deactivate this user?')"><?=csrf_field()?> <input type="hidden" name="id" value="<?=$u['id']?>"><input type="hidden" name="action" value="deactivate"><button class="btn btn-sm btn-outline-danger" type="submit" <?php if(!$u['active']):?>disabled<?php endif?>>Deactivate</button></form><?php endif?></td></tr><?php endforeach?></tbody></table></div>
