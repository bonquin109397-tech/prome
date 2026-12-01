<?php
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_admin();verify_csrf();
 $id=(int)($_POST['rule_id']??0);$action=$_POST['action']??'';
 try{
  if($action==='verify')db()->prepare("UPDATE exam_rules SET verification_status='VERIFIED',active=1,updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$id]);
  elseif($action==='reject')db()->prepare("UPDATE exam_rules SET verification_status='NOT_VERIFIED',active=0,updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$id]);
  elseif($action==='delete')db()->prepare("UPDATE exam_rules SET deleted_at=CURRENT_TIMESTAMP,active=0 WHERE id=?")->execute([$id]);
 }catch(Throwable $e){log_error('Rule review action failed',['error'=>$e->getMessage()]);}
}
$rules=db()->query("SELECT r.*,e.name exam_name,p.name practice_name FROM exam_rules r JOIN exams e ON e.id=r.exam_id JOIN client_practices p ON p.id=r.practice_id WHERE r.deleted_at IS NULL ORDER BY r.updated_at DESC")->fetchAll();
?>
<div class="toolbar"><input id="ruleSearch" class="form-control" type="search" placeholder="Search rules"><select id="ruleStatus" class="form-select"><option value="">All statuses</option><option>VERIFIED</option><option>NEEDS_REVIEW</option><option>NOT_VERIFIED</option></select></div>
<div class="glass-card p-3">
<table class="data-table"><thead><tr><th>Practice / Exam</th><th>Category</th><th>Rule</th><th>Status</th><th>Source Evidence</th><th>Actions</th></tr></thead><tbody>
<?php if(!$rules):?><tr><td colspan="6" class="text-muted">No extracted rules require review.</td></tr><?php endif?>
<?php foreach($rules as $rule):?>
<tr data-status="<?=e($rule['verification_status'])?>" data-search="<?=e(strtolower($rule['practice_name'].' '.$rule['exam_name'].' '.$rule['description']))?>">
<td><b><?=e($rule['practice_name'])?></b><div><span><?=e($rule['exam_name'])?></span></div></td><td><?=e($rule['category'])?></td><td><?=e($rule['description'])?></td><td><span class="badge-soft"><?=e($rule['verification_status'])?></span></td><td><small><?=e(substr($rule['source_text'],0,180))?></small></td>
<td><?php if(is_admin()):?><div class="d-flex gap-1"><form method="post" class="d-inline"><?=csrf_field()?> <input type="hidden" name="rule_id" value="<?=$rule['id']?>"><input type="hidden" name="action" value="verify"><button class="btn btn-sm btn-success">Verify</button></form><form method="post" class="d-inline"><?=csrf_field()?> <input type="hidden" name="rule_id" value="<?=$rule['id']?>"><input type="hidden" name="action" value="reject"><button class="btn btn-sm btn-warning">Reject</button></form><form method="post" class="d-inline" onsubmit="return confirm('Delete this extracted rule?')"><?=csrf_field()?> <input type="hidden" name="rule_id" value="<?=$rule['id']?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-danger">Delete</button></form></div><?php endif?></td>
</tr>
<?php endforeach?>
</tbody></table></div>
<script>
const search=document.getElementById('ruleSearch'),status=document.getElementById('ruleStatus');
function filterRules(){const q=search.value.toLower(),s=status.value;document.querySelectorAll('tbody tr[data-status]').forEach(r=>r.hidden=!!((q&&!r.dataset.search.includes(q))||(s&&r.dataset.status!==s)));}
search.addEventListener('input',filterRules);status.addEventListener('change',filterRules);
</script>
