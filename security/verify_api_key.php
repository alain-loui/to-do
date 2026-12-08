<?php
require_once __DIR__ . '/../shared/config.php';
require_once __DIR__ . '/../shared/http.php';

/**
 * Validates the server-to-server API key supplied in X-API-KEY.
 * This authenticates the calling application, not the signed-in user.
 */
function requireApiKey(): void
{
    $configuredKey = defined('API_KEY') ? (string)API_KEY : '';
    if (strlen($configuredKey) < 32 || $configuredKey === 'PASTE_GENERATED_API_KEY_HERE') {
        Http::fail('Server Configuration Error', 'The API key has not been configured', 500);
    }

    $providedKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if (!is_string($providedKey) || $providedKey === '' || !hash_equals($configuredKey, $providedKey)) {
        Http::fail('Forbidden', 'The calling application must provide a valid X-API-KEY header', 403);
    }
}
