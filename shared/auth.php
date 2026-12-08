<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/jwt.php';
require_once __DIR__ . '/http.php';

/**
 * Reads the Bearer token, validates it and returns the logged-in user (id, name, email).
 * Ends the request with 401 when the token is missing, invalid, expired or the user no longer exists.
 */
function authenticate(PDO $conn): array
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($header === '' && function_exists('apache_request_headers')) {
        foreach (apache_request_headers() as $key => $value) {
            if (strtolower($key) === 'authorization') {
                $header = $value;
            }
        }
    }

    if (!preg_match('/^Bearer\s+(.+)$/i', $header, $match)) {
        Http::fail('Unauthorized', 'Missing bearer token', 401);
    }

    $claims = (new JWT(JWT_SECRET_KEY))->decode(trim($match[1]));
    if (!$claims || empty($claims['id'])) {
        Http::fail('Unauthorized', 'Invalid or expired token', 401);
    }

    $stmt = $conn->prepare('SELECT id, name, email FROM users WHERE id = :id');
    $stmt->execute([':id' => (int)$claims['id']]);
    $user = $stmt->fetch();
    if (!$user) {
        Http::fail('Unauthorized', 'This account no longer exists', 401);
    }

    return $user;
}
