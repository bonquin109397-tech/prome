<?php
require_once __DIR__ . '/config/app.php';
require_login();

$allowed = [
    'dashboard','quick-notes','ra-generator','pr-generator','client-practices',
    'practice-details','rule-review','notes-history','settings','user-management'
];
$page = $_GET['page'] ?? 'dashboard';
if (!in_array($page, $allowed, true)) $page = 'dashboard';
$file = __DIR__ . '/pages/' . $page . '.php';
if (!is_file($file)) $file = __DIR__ . '/pages/dashboard.php';

$title = APP_NAME;
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<main class="main-content">
  <header class="topbar">
    <button class="icon-button" id="sidebarToggle" type="button" aria-label="Toggle navigation"><i data-lucide="menu"></i></button>
    <div>
      <p class="breadcrumb">Workspace / <strong><?= e(str_replace('-', ' ', $page)) ?></strong></p>
      <h1><?= e(ucwords(str_replace('-', ' ', $page))) ?></h1>
    </div>
    <div class="profile-chip"><span><?= e(strtoupper(substr(current_user()['name'], 0, 1))) ?></span><div><b><?= e(current_user()['name']) ?></b><small><?= e(current_user()['role']) ?></small></div></div>
  </header>
  <?php require $file; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
