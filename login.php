<?php
require_once __DIR__ . '/config/app.php';

try {
    if ((int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) redirect('setup.php');
} catch (Throwable) {}
if (current_user()) redirect('index.php');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email and password.';
    } else {
        try {
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND active = 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if (!$user || !password_verify($password, (string) $user['password_hash'])) {
                $error = 'Invalid login credentials.';
            } else {
                login_user($user);
                redirect('index.php');
            }
        } catch (Throwable $e) {
            log_error('Login failed', ['error' => $e->getMessage()]);
            $error = 'The service is temporarily unavailable.';
        }
    }
}
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in - <?= e(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-page">
  <main class="auth-card glass-card">
    <div class="brand-mark large">S</div>
    <h1>Welcome back</h1>
    <p>Sign in to <?= e(APP_NAME) ?></p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <label class="form-label" for="email">Email address</label>
      <input class="form-control" id="email" name="email" type="email" autocomplete="email" required>
      <label class="form-label mt-3" for="password">Password</label>
      <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
      <button class="btn btn-brand w-100 mt-4" type="submit">Sign in</button>
    </form>
  </main>
</body>
</html>
