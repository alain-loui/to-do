<?php
require_once __DIR__ . '/../shared/config.php';
require_once __DIR__ . '/../shared/jwt.php';
require_once __DIR__ . '/verify_api_key.php';

/**
 * Issues an access token for a user whose credentials have already been verified.
 * API-key verification is repeated here so this helper cannot issue a token
 * unless the calling application is trusted. Never pass an unverified user id.
 */
function generateBearerToken(array $authenticatedUser): string
{
    requireApiKey();

    if (strlen(JWT_SECRET_KEY) < 32 || JWT_SECRET_KEY === 'REPLACE_WITH_A_LONG_RANDOM_SECRET') {
        Http::fail('Server Configuration Error', 'The JWT signing secret has not been configured securely', 500);
    }

    $userId = filter_var($authenticatedUser['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$userId || $userId < 1) {
        Http::fail('Unauthorized', 'A verified user is required to issue an access token', 401);
    }

    return (new JWT(JWT_SECRET_KEY))->encode([
        'id' => (int)$userId,
        'type' => 'access',
    ], JWT_TTL);
}
