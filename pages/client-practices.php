<?php
$message=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
  verify_csrf();
  $name=trim((string)($_POST['name']??'')); $description=trim((string)($_POST['description']??''));
  if (strlen($name)<2) $message='Practice name is required.';
  else try { $s=db()->prepare("INSERT INTO client_practices(name,description,created_by) VALUES(?,?,?)");$s->execute([$name,$description,(int)current_user()['id']]);$message='Client practice created.'; } catch(Throwable $e){$message='Could not create practice. It may already exist.';}
}
$practices=db()->query("SELECT p.*,COUNT(e.id) exam_count FROM client_practices p LEFT JOIN exams e ON e.practice_id=p.id AND e.active=1 WHERE p.active=1 GROUP BY p.id ORDER BY p.updated_at DESC")->fetchAll();
?>
<?php if($message):?><div class="alert alert-light"><?=e($message)?></div><?php endif ?>
<div class="toolbar">
  <?php if(is_admin()):?><button class="btn btn-brand" type="button" data-bs-toggle="collapse" data-bs-target="#practiceForm">Add Client Practice</button><?php endif ?>
  <input class="form-control" id="practiceSearch" type="search" placeholder="Search practices">
</div>
<div id="practiceForm" class="collapse mb-3"><div class="glass-card p-3"><form method="post" class="row g-2"><?=csrf_field()?> <div class="col-md-5"><input class="form-control" name="name" placeholder="Client Practice Name" required></div><div class="col-md-5"><input class="form-control" name="description" placeholder="Description"></div><div class="col-md-2"><button class="btn btn-brand w-100" type="submit">Create</button></div></form></div></div>
<section class="page-grid" id="practiceGrid">
<?php foreach($practices as $practice):?>
  <article class="practice-card" data-name="<?=e(strtolower($practice['name']))?>">
    <span class="badge-soft"><?=$practice['exam_count']?> EXAM<?=((int)$practice['exam_count'])===1?'':'S'?></span>
    <h3><?=e($practice['name'])?></h3><p><?=e($practice['description']?:'No description')?></p>
    <a class="btn btn-sm btn-outline-secondary" href="?page=practice-details&id=<?=(int)$practice['id']?>">View Details</a>
  </article>
<?php endforeach?>
</section>
<script>document.getElementById('practiceSearch').addEventListener('input',e=>{const q=e.target.value.toLowerCase();document.querySelectorAll('.practice-card').forEach(c=>c.hidden=!c.dataset.name.includes(q));});</script>
