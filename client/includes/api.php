<?php
require_once __DIR__ . '/bootstrap.php';

/**
 * Calls the API and returns:
 * ['ok' => bool, 'status' => int, 'message' => string, 'data' => mixed, 'details' => array]
 * When an authenticated call comes back 401 the local session is dropped and the user is sent to sign in.
 */
function api(string $method, string $path, ?array $body = null, bool $auth = true): array
{
    $headers = ['Accept: application/json'];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
    }

    $ch = curl_init(API_BASE . '/' . ltrim($path, '/'));
    $setCookies = [];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$setCookies) {
            if (stripos($line, 'Set-Cookie:') === 0) {
                $setCookies[] = trim(substr($line, 11));
            }
            return strlen($line);
        },
    ]);
    // The browser's HttpOnly cookie is passed on to the API as-is
    if ($auth && !empty($_COOKIE[AUTH_COOKIE])) {
        curl_setopt($ch, CURLOPT_COOKIE, AUTH_COOKIE . '=' . $_COOKIE[AUTH_COOKIE]);
    }
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return [
            'ok' => false, 'status' => 0, 'data' => null, 'details' => [],
            'message' => 'Could not reach the server. Check that the API is running and API_BASE is correct.',
        ];
    }

    forward_auth_cookie($setCookies);

    $json = json_decode($raw, true);
    $json = is_array($json) ? $json : [];

    if ($auth && $status === 401) {
        sign_out_locally();
        flash_set('error', 'Your session has ended. Please sign in again.');
        redirect('signin.php');
        exit;
    }

    return [
        'ok' => $status >= 200 && $status < 400,
        'status' => $status,
        'message' => (string)($json['message'] ?? 'Unexpected response from the server.'),
        'data' => $json['data'] ?? null,
        'details' => is_array($json['details'] ?? null) ? $json['details'] : [],
    ];
}

/** Copies the API's login cookie (set or cleared) onto the browser, still HttpOnly. */
function forward_auth_cookie(array $setCookies): void
{
    foreach ($setCookies as $line) {
        $parts = array_map('trim', explode(';', $line));
        $first = array_shift($parts);
        if (strpos($first, '=') === false) {
            continue;
        }
        [$name, $value] = explode('=', $first, 2);
        if ($name !== AUTH_COOKIE) {
            continue;
        }

        $expires = 0;
        foreach ($parts as $attr) {
            if (stripos($attr, 'expires=') === 0) {
                $expires = (int)strtotime(substr($attr, 8));
            }
        }

        if ($value === '' || ($expires !== 0 && $expires < time())) {
            drop_auth_cookie();
        } else {
            setcookie(AUTH_COOKIE, urldecode($value), cookie_options($expires));
            $_COOKIE[AUTH_COOKIE] = urldecode($value);
        }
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
