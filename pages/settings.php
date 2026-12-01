<?php
$message=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=$_POST['action']??'profile';
 try{
  if($action==='profile'){
   $name=trim((string)$_POST['name']);$timezone=trim((string)$_POST['timezone']);$theme=($_POST['theme']??'light')==='dark'?'dark':'light';
   if(strlen($name)<2)throw new InvalidArgumentException('Name is required.');
   $s=db()->prepare("UPDATE users SET name=?,timezone=?,theme=? WHERE id=?");$s->execute([$name,$timezone,$theme,(int)current_user()['id']]);
   $_SESSION['user']['name']=$name;$_SESSION['user']['timezone']=$timezone;$_SESSION['user']['theme']=$theme;
  }elseif($action==='password'){
   $old=(string)$_POST['old_password'];$new=(string)$_POST['new_password'];
   $s=db()->prepare("SELECT password_hash FROM users WHERE id=?");$s->execute([(int)current_user()['id']]);$u=$s->fetch();
   if(!$u||!password_verify($old,$u['password_hash']))throw new InvalidArgumentException('Current password is incorrect.');
   if(strlen($new)<10)throw new InvalidArgumentException('New password must contain at least 10 characters.');
   $s=db()->prepare("UPDATE users SET password_hash=? WHERE id=?");$s->execute([password_hash($new,PASSWORD_DEFAULT),(int)current_user()['id']]);
  }
  $message='Settings saved successfully.';
 }catch(Throwable $e){$message=$e->getMessage();}
}
?>
<?php if($message):?><div class="alert alert-light"><?=e($message)?></div><?php endif?>
<section class="dashboard-grid">
<article class="panel glass-card"><div class="panel-header"><h2>Profile & Preferences</h2></div><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="profile"><label class="form-label">Name</label><input class="form-control" name="name" value="<?=e(current_user()['name'])?>" required><label class="form-label mt-3">Timezone</label><select class="form-select" name="timezone"><option <?=current_user()['timezone']==='Asia/Manila'?'selected':''?>>Asia/Manila</option><option <?=current_user()['timezone']==='UTC'?'selected':''?>>UTC</option></select><label class="form-label mt-3">Theme</label><select class="form-select" name="theme"><option value="light" <?=(current_user()['theme']??'light')==='light'?'selected':''?>>Light</option><option value="dark" <?=(current_user()['theme']??'light')==='dark'?'selected':''?>>Dark</option></select><button class="btn btn-brand mt-3" type="submit">Save Changes</button></form></article>
<article class="panel glass-card"><div class="panel-header"><h2>Change Password</h2></div><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="password"><label class="form-label">Current Password</label><input class="form-control" name="old_password" type="password" required><label class="form-label mt-3">New Password</label><input class="form-control" name="new_password" type="password" minlength="10" required><button class="btn btn-brand mt-3" type="submit">Update Password</button></form></article>
<article class="panel glass-card"><div class="panel-header"><h2>System Status</h2></div><p><b>Application:</b> <?=e(APP_NAME)?></p><p><b>Version:</b> <?=e(APP_VERSION)?></p><p><b>Database:</b> <?=@db()->query('SELECT 1')?'Connected':'Unavailable'?></p></article>
<article class="panel glass-card" id="desktopSettings"><div class="panel-header"><h2>Desktop Assistant</h2></div><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="launchAtStartup"><label class="form-check-label" for="launchAtStartup">Launch Smart Notes when Windows starts</label></div><div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" id="exitCompletely"><label class="form-check-label" for="exitCompletely">Exit completely when closing</label></div><div class="mt-3"><b>Desktop shortcuts</b><p class="text-muted mb-0">Ctrl+Shift+S Show/Hide · Ctrl+Shift+P Pin · Ctrl+Shift+R RA · Ctrl+Shift+N Quick Notes · Ctrl+Shift+F Focus · Ctrl+Shift+M Mini</p></div></article>
</section>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 if(!window.SmartNotesDesktop)return;
 const launch=document.getElementById('launchAtStartup'), exit=document.getElementById('exitCompletely');
 window.SmartNotesDesktop.getSettingsState().then(state=>{
  launch.checked=state.launchAtStartup;exit.checked=state.exitCompletely;
 });
 launch.addEventListener('change',()=>window.SmartNotesDesktop.setStartup(launch.checked));
 exit.addEventListener('change',()=>window.SmartNotesDesktop.setExitCompletely(exit.checked));
});
</script>
