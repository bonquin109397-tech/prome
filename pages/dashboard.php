<?php
$practiceCount = (int) db()->query("SELECT COUNT(*) FROM client_practices WHERE active=1")->fetchColumn();
$examCount = (int) db()->query("SELECT COUNT(*) FROM exams WHERE active=1")->fetchColumn();
$raCount = (int) db()->query("SELECT COUNT(*) FROM generated_notes WHERE note_type='RA'")->fetchColumn();
$prCount = (int) db()->query("SELECT COUNT(*) FROM generated_notes WHERE note_type='PR'")->fetchColumn();
try {
  $recent = db()->query("SELECT note_type,exam_name,generated_text,created_at FROM generated_notes WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 5")->fetchAll();
  $reviewCount = (int) db()->query("SELECT COUNT(*) FROM exam_rules WHERE verification_status='NEEDS_REVIEW' AND deleted_at IS NULL")->fetchColumn();
  $activity = db()->query("SELECT activity,details,created_at FROM user_activity_logs ORDER BY created_at DESC LIMIT 5")->fetchAll();
} catch (Throwable) { $recent=[];$reviewCount=0;$activity=[]; }
?>
<section class="stats-grid">
  <article class="stat-card glass-card"><div class="stat-icon"><i data-lucide="library"></i></div><strong><?= $practiceCount ?></strong><span>Total Client Practices</span></article>
  <article class="stat-card glass-card"><div class="stat-icon"><i data-lucide="book-open"></i></div><strong><?= $examCount ?></strong><span>Total Exams</span></article>
  <article class="stat-card glass-card"><div class="stat-icon"><i data-lucide="clipboard-check"></i></div><strong><?= $raCount ?></strong><span>RA Notes Generated</span></article>
  <article class="stat-card glass-card"><div class="stat-icon"><i data-lucide="timer"></i></div><strong><?= $prCount ?></strong><span>PR Notes Generated</span></article>
</section>
<section class="dashboard-grid">
  <article class="panel glass-card">
    <div class="panel-header"><h2>Recent Notes</h2><a href="?page=notes-history">View all</a></div>
    <?php if (!$recent): ?><p class="text-muted">No notes have been generated yet.</p><?php else: foreach ($recent as $note): ?>
      <div class="note-row"><div><b><?= e($note['note_type']) ?> - <?= e($note['exam_name'] ?: 'Quick Note') ?></b><div><span><?= e(substr($note['generated_text'],0,90)) ?><?= strlen($note['generated_text'])>90?'...':'' ?></span></div></div><span><?= e(date('M j, Y g:i A', strtotime($note['created_at']))) ?></span></div>
    <?php endforeach; endif ?>
  </article>
  <article class="panel glass-card">
    <div class="panel-header"><h2>Quick Actions</h2></div>
    <div class="quick-actions">
      <a class="quick-action" href="?page=ra-generator"><i data-lucide="clipboard-check"></i><span>Generate RA Notes</span></a>
      <a class="quick-action" href="?page=pr-generator"><i data-lucide="timer"></i><span>Generate PR Notes</span></a>
      <a class="quick-action" href="?page=quick-notes"><i data-lucide="notebook-tabs"></i><span>Quick Notes</span></a>
      <?php if (is_admin()): ?><a class="quick-action" href="?page=client-practices"><i data-lucide="library-plus"></i><span>Add Client Practice</span></a><?php else: ?><a class="quick-action" href="?page=notes-history"><i data-lucide="history"></i><span>View History</span></a><?php endif ?>
    </div>
  </article>
  <article class="panel glass-card">
    <div class="panel-header"><h2>Practices Requiring Review</h2><span class="badge-soft"><?= $reviewCount ?></span></div>
    <?php if (!$reviewCount): ?><p class="text-muted">All extracted rules are current.</p><?php else: ?><a class="btn btn-brand" href="?page=rule-review">Open Rule Review</a><?php endif ?>
  </article>
  <article class="panel glass-card">
    <div class="panel-header"><h2>Recent Activity</h2></div>
    <?php if (!$activity): ?><p class="text-muted">No recent activity.</p><?php else: foreach ($activity as $item): ?>
      <div class="activity-row"><b><?= e($item['activity']) ?></b><span><?= e(date('M j, g:i A', strtotime($item['created_at']))) ?></span></div>
    <?php endforeach; endif ?>
  </article>
</section>
