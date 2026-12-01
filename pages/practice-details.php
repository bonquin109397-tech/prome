<?php
$id=(int)($_GET['id']??0);
$practice=$id?db()->query("SELECT * FROM client_practices WHERE id=".(int)$id)->fetch():null;
if(!$practice){echo '<div class="alert alert-danger">Practice not found.</div>';return;}
$message=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $action=$_POST['action']??'';
 try{
  if($action==='add_exam'&&is_admin()){
   $name=trim((string)($_POST['exam_name']??''));if($name==='')throw new InvalidArgumentException('Exam name is required.');
   $s=db()->prepare("INSERT INTO exams(practice_id,name) VALUES(?,?)");$s->execute([$id,$name]);$message='Exam created.';
  }
  if($action==='analyze'&&is_admin()){
   $examId=(int)($_POST['exam_id']??0);$document=(string)($_POST['document']??'');if($examId<1||trim($document)==='')throw new InvalidArgumentException('Exam and guideline document are required.');
   db()->beginTransaction();
   $n=db()->prepare("SELECT COALESCE(MAX(version_number),0)+1 FROM client_practice_versions WHERE practice_id=?");$n->execute([$id]);$number=(int)$n->fetchColumn();
   $v=db()->prepare("INSERT INTO client_practice_versions(practice_id,version_number,original_document,analysis_status,verification_status,created_by) VALUES(?,?,?,?, 'NOT_VERIFIED',?)");
   $v->execute([$id,$number,$document,'ANALYZING',(int)current_user()['id']]);$versionId=(int)db()->lastInsertId();
   require_once __DIR__.'/../services/DocumentAnalyzer.php';$analysis=(new DocumentAnalyzer())->analyze($document);
   $r=db()->prepare("INSERT INTO exam_rules(practice_id,exam_id,version_id,category,description,source_text,rule_status,verification_status,active) VALUES(?,?,?,?,?,?,?, 'NEEDS_REVIEW',0)");
   foreach($analysis['rules'] as$rule)$r->execute([$id,$examId,$versionId,$rule['category'],$rule['description'],$rule['source_text'],$rule['rule_status']]);
   db()->prepare("UPDATE client_practice_versions SET analysis_status='NEEDS_REVIEW' WHERE id=?")->execute([$versionId]);
   db()->prepare("INSERT INTO analysis_logs(version_id,status,provider,extracted_count) VALUES(?, 'NEEDS_REVIEW','CONSERVATIVE_PATTERN_ENGINE',?)")->execute([$versionId,$analysis['extracted_count']]);db()->commit();$message='Document analyzed. '.$analysis['extracted_count'].' rule(s) require review.';
  }
 }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();$message='Unable to save: '.e($e->getMessage());}
}
$exams=db()->prepare("SELECT * FROM exams WHERE practice_id=? AND active=1 ORDER BY name");
$exams->execute([$id]);$exams=$exams->fetchAll();
$versions=db()->prepare("SELECT * FROM client_practice_versions WHERE practice_id=? ORDER BY version_number DESC");
$versions->execute([$id]);$versions=$versions->fetchAll();
?>
<?php if($message):?><div class="alert alert-light"><?=e($message)?></div><?php endif?>
<section class="glass-card p-4">
  <div class="d-flex justify-content-between"><div><span class="badge-soft">CLIENT PRACTICE</span><h2 class="mt-2"><?=e($practice['name'])?></h2><p><?=e($practice['description']?:'No description')?></p></div><a href="?page=client-practices" class="btn btn-outline-secondary">Back</a></div>
  <h3 class="mt-4">Exams</h3>
  <?php if(!$exams):?><p class="text-muted">No exams are registered.</p><?php else:?><table class="data-table"><thead><tr><th>Exam</th><th>Created</th></tr></thead><tbody><?php foreach($exams as $exam):?><tr><td><?=e($exam['name'])?></td><td><?=e($exam['created_at'])?></td></tr><?php endforeach?></tbody></table><?php endif?>
  <?php if(is_admin()):?>
  <form method="post" class="row g-2 mt-3"><?=csrf_field()?><input type="hidden" name="action" value="add_exam"><div class="col-md-8"><input class="form-control" name="exam_name" placeholder="New exam name" required></div><div class="col-md-4"><button class="btn btn-brand w-100">Add Exam</button></div></form>
  <?php if($exams):?>
  <h3 class="mt-4">Analyze Guideline Document</h3>
  <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="analyze"><label class="form-label">Exam</label><select class="form-select" name="exam_id"><?php foreach($exams as$exam):?><option value="<?=$exam['id']?>"><?=e($exam['name'])?></option><?php endforeach?></select><label class="form-label mt-3">Entire Guideline Document</label><textarea class="form-control" name="document" rows="10" required></textarea><button class="btn btn-brand mt-3">Analyze Document</button></form>
  <?php endif?>
  <?php endif?>
  <h3 class="mt-4">Guideline Versions</h3>
  <?php if(!$versions):?><p class="text-muted">No guideline documents have been stored.</p><?php else:foreach($versions as $v):?><div class="activity-row"><div><b>Version <?=e($v['version_number'])?></b><div><span><?=e($v['analysis_status'])?> / <?=e($v['verification_status'])?></span></div></div><span><?=e($v['created_at'])?></span></div><?php endforeach;endif?>
</section>
