<?php
/**
 * Generates a high-entropy API key for server-to-server authentication.
 * Run from the project root: php security/generate_api_key.php
 * Copy the output into API_KEY in shared/config.php or set TODO_API_KEY.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    $apiKey = 'todo_' . bin2hex(random_bytes(32));
    fwrite(STDOUT, "Generated API key (copy it now; it will not be stored automatically):\n");
    fwrite(STDOUT, $apiKey . "\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Unable to generate a secure API key: " . $exception->getMessage() . "\n");
    exit(1);
}
