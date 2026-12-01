<?php
$categories = db()->query("SELECT DISTINCT category FROM quick_note_templates WHERE deleted_at IS NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
try {
  $templates = db()->query("SELECT * FROM quick_note_templates WHERE deleted_at IS NULL ORDER BY built_in DESC, usage_count DESC, name")->fetchAll();
} catch (Throwable $e) { $templates=[]; }
?>
<div class="toolbar">
  <input id="templateSearch" class="form-control" type="search" placeholder="Search templates">
  <select id="categoryFilter" class="form-select"><option value="">All categories</option><?php foreach ($categories as $category): ?><option><?= e($category) ?></option><?php endforeach ?></select>
</div>
<section class="page-grid" id="templateGrid">
<?php foreach ($templates as $template): ?>
  <article class="template-card" data-name="<?= e(strtolower($template['name'])) ?>" data-category="<?= e($template['category']) ?>">
    <span class="badge-soft"><?= e($template['category']) ?></span>
    <h3><?= e($template['name']) ?></h3>
    <p><?= e($template['note_text']) ?></p>
    <button class="btn btn-brand" type="button" data-copy="<?= e($template['note_text']) ?>">Copy Note</button>
  </article>
<?php endforeach ?>
</section>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const search=document.getElementById('templateSearch'), filter=document.getElementById('categoryFilter');
 function apply(){const q=(search.value||'').toLowerCase(),cat=filter.value;document.querySelectorAll('.template-card').forEach(card=>card.hidden=!((!q||card.dataset.name.includes(q))&&(!cat||card.dataset.category===cat)));}
 search.addEventListener('input',apply);filter.addEventListener('change',apply);
});
</script>
