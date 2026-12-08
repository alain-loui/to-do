<?php
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function current_user(): ?array
{
    return !empty($_COOKIE[AUTH_COOKIE]) ? ($_SESSION['user'] ?? null) : null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash_set('error', 'Please sign in to continue.');
        redirect('signin.php');
    }
    return $user;
}

function require_guest(): void
{
    if (current_user()) {
        redirect('dashboard.php');
    }
}

/** The login token itself lives only in the HttpOnly cookie; the session just keeps name and email for display. */
function sign_in_locally(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = $user;
}

function sign_out_locally(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    drop_auth_cookie();
}

function cookie_options(int $expires): array
{
    return [
        'expires' => $expires,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function drop_auth_cookie(): void
{
    if (!headers_sent()) {
        setcookie(AUTH_COOKIE, '', cookie_options(time() - 3600));
    }
    unset($_COOKIE[AUTH_COOKIE]);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('The form expired. Go back, refresh the page and try again.');
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}
