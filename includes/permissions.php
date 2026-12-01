<?php
declare(strict_types=1);

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'ADMIN';
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        json_response(['success' => false, 'message' => 'Forbidden.'], 403);
    }
}
