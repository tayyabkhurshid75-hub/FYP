<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function current_user(): ?array
{
    static $u = '__unset';

    if ($u !== '__unset') {
        return $u;
    }

    if (empty($_SESSION['user_id'])) {
        return $u = null;
    }

    return $u = db_one(
        'SELECT * FROM users WHERE id=? AND isActive=1',
        [$_SESSION['user_id']]
    );
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $u['id'];
    $_SESSION['role'] = $u['role'];
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $p['path'],
                'domain' => $p['domain'],
                'secure' => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?? 'Lax'
            ]
        );
    }

    session_destroy();
}

function require_login(): array
{
    $u = current_user();

    if (!$u) {
        redirect('/login');
    }

    return $u;
}

function require_role(array|string $roles): array
{
    $u = require_login();
    $roles = (array) $roles;

    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        exit('403 Forbidden');
    }

    return $u;
}

function user_role(): string
{
    return current_user()['role'] ?? '';
}

function role_home(string $role): string
{
    return match ($role) {
        'STUDENT' => '/dashboard/student',
        'SUPERVISOR' => '/dashboard/supervisor',
        'EXAMINER' => '/dashboard/examiner',
        'ADMINISTRATOR' => '/dashboard/admin',
        'HOD' => '/dashboard/hod',
        default => '/'
    };
}