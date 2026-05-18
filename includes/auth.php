<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/functions.php';

function current_user(): ?array
{
    if (!empty($_SESSION['user'])) {
        return $_SESSION['user'];
    }

    if (!empty($_COOKIE['remember_token'])) {
        [$selector, $token] = array_pad(explode(':', $_COOKIE['remember_token'], 2), 2, '');
        if ($selector !== '' && $token !== '') {
            $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND status = "active"');
            $stmt->execute([(int)$selector]);
            $user = $stmt->fetch();
            if ($user && hash_equals($user['remember_token_hash'] ?? '', hash('sha256', $token))) {
                $_SESSION['user'] = user_payload($user);
                return $_SESSION['user'];
            }
        }
    }

    return null;
}

function user_payload(array $user): array
{
    return [
        'id' => (int)$user['id'],
        'full_name' => $user['full_name'],
        'username' => $user['username'],
        'role' => $user['role'],
        'district_id' => $user['district_id'] ? (int)$user['district_id'] : null,
    ];
}

function login_user(array $user, bool $remember): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = user_payload($user);
    db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);

    if ($remember) {
        $token = bin2hex(random_bytes(32));
        db()->prepare('UPDATE users SET remember_token_hash = ? WHERE id = ?')->execute([hash('sha256', $token), $user['id']]);
        setcookie('remember_token', $user['id'] . ':' . $token, time() + 60 * 60 * 24 * 30, '/', '', false, true);
    }
}

function logout_user(): void
{
    if ($user = current_user()) {
        db()->prepare('UPDATE users SET remember_token_hash = NULL WHERE id = ?')->execute([$user['id']]);
    }
    setcookie('remember_token', '', time() - 3600, '/');
    $_SESSION = [];
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('auth/login.php');
    }
    return $user;
}

function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        redirect($user['role'] . '/dashboard.php');
    }
    return $user;
}

