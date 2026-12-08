<?php
require_once __DIR__ . '/../shared/config.php';
require_once __DIR__ . '/../shared/jwt.php';
require_once __DIR__ . '/../shared/http.php';

/** Reads Authorization in a way that works with common Apache/PHP setups. */
function getAuthorizationHeader(): string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

    if ($header === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp((string)$name, 'Authorization') === 0) {
                $header = (string)$value;
                break;
            }
        }
    }

    return trim((string)$header);
}

/** Validates the Bearer token and resolves it to a current user record. */
function verifyBearerToken(PDO $conn): array
{
    $authorization = getAuthorizationHeader();
    if (!preg_match('/^Bearer\s+([A-Za-z0-9._~-]+)$/i', $authorization, $matches)) {
        Http::fail('Unauthorized', 'A valid Bearer token is required in the Authorization header', 401);
    }

    if (strlen(JWT_SECRET_KEY) < 32 || JWT_SECRET_KEY === 'REPLACE_WITH_A_LONG_RANDOM_SECRET') {
        Http::fail('Server Configuration Error', 'The JWT signing secret has not been configured securely', 500);
    }

    $claims = (new JWT(JWT_SECRET_KEY))->decode($matches[1]);
    if (!$claims || ($claims['type'] ?? '') !== 'access' || empty($claims['id'])) {
        Http::fail('Unauthorized', 'The Bearer token is invalid or has expired', 401);
    }

    $stmt = $conn->prepare('SELECT id, name, email FROM users WHERE id = :id');
    $stmt->execute([':id' => (int)$claims['id']]);
    $user = $stmt->fetch();

    if (!$user) {
        Http::fail('Unauthorized', 'The account associated with this token no longer exists', 401);
    }

    return $user;
}
