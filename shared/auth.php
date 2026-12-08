<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/jwt.php';
require_once __DIR__ . '/http.php';

function isHttps(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? null) == 443);
}

/** Stores the login token in an HttpOnly cookie, so JavaScript can never read it. */
function setAuthCookie(string $token): void
{
    setcookie(AUTH_COOKIE, $token, [
        'expires' => time() + JWT_TTL,
        'path' => '/',
        'secure' => isHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clearAuthCookie(): void
{
    setcookie(AUTH_COOKIE, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => isHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Reads the login cookie, validates it and returns the logged-in user (id, name, email).
 * Ends the request with 401 when the cookie is missing, invalid, expired or the user no longer exists.
 */
function authenticate(PDO $conn): array
{
    $token = $_COOKIE[AUTH_COOKIE] ?? '';
    if ($token === '') {
        Http::fail('Unauthorized', 'Please log in first', 401);
    }

    $claims = (new JWT(JWT_SECRET_KEY))->decode($token);
    if (!$claims || empty($claims['id'])) {
        clearAuthCookie();
        Http::fail('Unauthorized', 'Invalid or expired login', 401);
    }

    $stmt = $conn->prepare('SELECT id, name, email FROM users WHERE id = :id');
    $stmt->execute([':id' => (int)$claims['id']]);
    $user = $stmt->fetch();
    if (!$user) {
        clearAuthCookie();
        Http::fail('Unauthorized', 'This account no longer exists', 401);
    }

    return $user;
}
