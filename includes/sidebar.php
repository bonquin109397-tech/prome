<?php $page = $_GET['page'] ?? 'dashboard'; ?>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="?page=dashboard">
    <span class="brand-mark">S</span>
    <span>SMART NOTES</span>
  </a>
  <nav class="sidebar-nav" aria-label="Primary navigation">
    <a class="<?= $page === 'dashboard' ? 'active' : '' ?>" href="?page=dashboard"><i data-lucide="layout-dashboard"></i><span>Dashboard</span></a>
    <a class="<?= $page === 'quick-notes' ? 'active' : '' ?>" href="?page=quick-notes"><i data-lucide="notebook-tabs"></i><span>Quick Notes</span></a>
    <a class="<?= $page === 'ra-generator' ? 'active' : '' ?>" href="?page=ra-generator"><i data-lucide="clipboard-check"></i><span>RA Generator</span></a>
    <a class="<?= $page === 'pr-generator' ? 'active' : '' ?>" href="?page=pr-generator"><i data-lucide="timer"></i><span>PR Generator</span></a>
    <a class="<?= $page === 'client-practices' ? 'active' : '' ?>" href="?page=client-practices"><i data-lucide="library"></i><span>Client Practices</span></a>
    <a class="<?= $page === 'rule-review' ? 'active' : '' ?>" href="?page=rule-review"><i data-lucide="shield-check"></i><span>Rule Review</span></a>
    <a class="<?= $page === 'notes-history' ? 'active' : '' ?>" href="?page=notes-history"><i data-lucide="history"></i><span>Notes History</span></a>
    <?php if (is_admin()) : ?>
    <a class="<?= $page === 'user-management' ? 'active' : '' ?>" href="?page=user-management"><i data-lucide="users"></i><span>User Management</span></a>
    <?php endif ?>
  </nav>
  <div class="sidebar-footer">
    <a href="?page=settings"><i data-lucide="settings"></i><span>Settings</span></a>
    <a href="logout.php"><i data-lucide="log-out"></i><span>Logout</span></a>
  </div>
</aside>
