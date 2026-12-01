<?php
$params=[];$where='WHERE n.deleted_at IS NULL';
if(!is_admin()){$where.=' AND n.created_by=?';$params[]=(int)current_user()['id'];}
if(!empty($_GET['type'])){$where.=" AND n.note_type=?";$params[]=$_GET['type'];}
$pageNo=max(1,(int)($_GET['p']??1));$perPage=20;$offset=($pageNo-1)*$perPage;
$count=db()->prepare("SELECT COUNT(*) FROM generated_notes n $where");$count->execute($params);$total=(int)$count->fetchColumn();
$sql="SELECT n.*,u.name creator FROM generated_notes n JOIN users u ON u.id=n.created_by $where ORDER BY n.created_at DESC LIMIT $perPage OFFSET $offset";
$stmt=db()->prepare($sql);$stmt->execute($params);$notes=$stmt->fetchAll();
?>
<form class="toolbar" method="get"><input type="hidden" name="page" value="notes-history"><select name="type" class="form-select" onchange="this.form.submit()"><option value="">All types</option><?php foreach(['RA','PR','QUICK']as$t):?><option <?=($_GET['type']??'')==$t?'selected':''?>><?=$t?></option><?php endforeach?></select></form>
<div class="glass-card p-3"><table class="data-table"><thead><tr><th>Type</th><th>Exam</th><th>Generated Note</th><th>Created By</th><th>Date</th></tr></thead><tbody>
<?php if(!$notes):?><tr><td colspan="5" class="text-muted">No generated notes found.</td></tr><?php endif?>
<?php foreach($notes as$n):?><tr><td><span class="badge-soft"><?=e($n['note_type'])?></span></td><td><?=e($n['exam_name']?:'Quick Note')?></td><td><span><?=e(substr($n['generated_text'],0,140))?></span></td><td><?=e($n['creator'])?></td><td><?=e(date('M j, Y g:i A',strtotime($n['created_at'])))?></td></tr><?php endforeach?>
</tbody></table></div>
