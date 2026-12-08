<?php
require_once __DIR__ . '/bootstrap.php';

/**
 * Calls the API and returns:
 * ['ok' => bool, 'status' => int, 'message' => string, 'data' => mixed, 'details' => array]
 *
 * This uses PHP's built-in HTTP stream wrapper instead of the cURL extension.
 * The browser's HttpOnly authentication cookie is forwarded by the PHP server,
 * never exposed to JavaScript, and any API Set-Cookie response is copied back
 * to the browser as an HttpOnly cookie.
 */
function api(string $method, string $path, ?array $body = null, bool $auth = true): array
{
    if (!filter_var((string)ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        return api_transport_error('PHP setting allow_url_fopen is disabled. Enable it in php.ini and restart Apache.');
    }

    $url = API_BASE . '/' . ltrim($path, '/');
    $headers = [
        'Accept: application/json',
        'Connection: close',
    ];

    $options = [
        'method' => strtoupper($method),
        'header' => $headers,
        'timeout' => 10,
        'ignore_errors' => true,
        'follow_location' => 0,
        'max_redirects' => 0,
        'protocol_version' => 1.1,
    ];

    if ($auth && !empty($_COOKIE[AUTH_COOKIE])) {
        $token = (string)$_COOKIE[AUTH_COOKIE];

        // JWT cookie values only need these URL-safe characters. Reject anything
        // else rather than allowing a malformed Cookie header to be forwarded.
        if (preg_match('/^[A-Za-z0-9._~-]+$/', $token)) {
            $options['header'][] = 'Cookie: ' . AUTH_COOKIE . '=' . $token;
        }
    }

    if ($body !== null) {
        $jsonBody = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($jsonBody === false) {
            return api_transport_error('The request data could not be encoded as JSON.');
        }

        $options['header'][] = 'Content-Type: application/json; charset=utf-8';
        $options['content'] = $jsonBody;
    }

    $context = stream_context_create(['http' => $options]);
    $raw = @file_get_contents($url, false, $context);
    $responseHeaders = $http_response_header ?? [];

    // With ignore_errors=true, HTTP 4xx/5xx response bodies are still available.
    // A false result therefore indicates a transport-level failure.
    if ($raw === false) {
        return api_transport_error(
            'Could not reach the API. Check that Apache is running, API_BASE is correct, and URL fopen is enabled.'
        );
    }

    $status = api_response_status($responseHeaders);
    forward_auth_cookie($responseHeaders);

    $json = json_decode($raw, true);
    $json = is_array($json) ? $json : [];

    if ($auth && $status === 401) {
        sign_out_locally();
        flash_set('error', 'Your session has ended. Please sign in again.');
        redirect('signin.php');
    }

    return [
        'ok' => $status >= 200 && $status < 400,
        'status' => $status,
        'message' => (string)($json['message'] ?? 'Unexpected response from the server.'),
        'data' => $json['data'] ?? null,
        'details' => is_array($json['details'] ?? null) ? $json['details'] : [],
    ];
}

/** Builds the standard transport-error result used by api(). */
function api_transport_error(string $message): array
{
    return [
        'ok' => false,
        'status' => 0,
        'data' => null,
        'details' => [],
        'message' => $message,
    ];
}

/** Returns the HTTP status code from the response headers. */
function api_response_status(array $headers): int
{
    $status = 0;

    foreach ($headers as $line) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/i', $line, $matches)) {
            $status = (int)$matches[1];
        }
    }

    return $status;
}

/**
 * Copies the API's login cookie (set or cleared) onto the browser, still HttpOnly.
 * The cookie is set by this PHP application, not by JavaScript.
 */
function forward_auth_cookie(array $responseHeaders): void
{
    foreach ($responseHeaders as $line) {
        if (stripos($line, 'Set-Cookie:') !== 0) {
            continue;
        }

        $parts = array_map('trim', explode(';', trim(substr($line, 11))));
        $first = array_shift($parts);
        if ($first === null || strpos($first, '=') === false) {
            continue;
        }

        [$name, $value] = explode('=', $first, 2);
        if ($name !== AUTH_COOKIE) {
            continue;
        }

        $expires = 0;
        $maxAge = null;

        foreach ($parts as $attribute) {
            if (stripos($attribute, 'expires=') === 0) {
                $parsedExpiry = strtotime(trim(substr($attribute, 8)));
                if ($parsedExpiry !== false) {
                    $expires = $parsedExpiry;
                }
            } elseif (stripos($attribute, 'max-age=') === 0) {
                $maxAge = (int)trim(substr($attribute, 8));
            }
        }

        if ($maxAge !== null) {
            $expires = time() + $maxAge;
        }

        $value = rawurldecode($value);
        if ($value === '' || ($expires !== 0 && $expires <= time())) {
            drop_auth_cookie();
            continue;
        }

        setcookie(AUTH_COOKIE, $value, cookie_options($expires));
        $_COOKIE[AUTH_COOKIE] = $value;
    }
}

/** Turns a failed API result into one readable line. */
function api_error_text(array $res): string
{
    $parts = [];
    foreach ($res['details'] as $detail) {
        if (is_string($detail)) {
            $parts[] = $detail;
        }
    }
    return $parts ? implode(' ', $parts) : $res['message'];
}
