<?php
declare(strict_types=1);

function current_user(): ?array
{
    return isset($_SESSION['user']) ? (array) $_SESSION['user'] : null;
}

function require_login(): void
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    $idle = (int) ($user['idle_since'] ?? time());
    if (time() - $idle > 7200) {
        logout_user();
        redirect('login.php?expired=1');
    }
    $_SESSION['user']['idle_since'] = time();
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'timezone' => $user['timezone'] ?? 'Asia/Manila',
        'theme' => $user['theme'] ?? 'light',
        'idle_since' => time(),
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
