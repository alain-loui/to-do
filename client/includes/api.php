<?php
require_once __DIR__ . '/bootstrap.php';

/**
 * Calls the API and returns:
 * ['ok' => bool, 'status' => int, 'message' => string, 'data' => mixed, 'details' => array, 'token' => ?string]
 * When an authenticated call comes back 401 the local session is dropped and the user is sent to sign in.
 */
function api(string $method, string $path, ?array $body = null, bool $auth = true): array
{
    $headers = ['Accept: application/json'];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
    }
    if ($auth && !empty($_SESSION['token'])) {
        $headers[] = 'Authorization: Bearer ' . $_SESSION['token'];
    }

    $ch = curl_init(API_BASE . '/' . ltrim($path, '/'));
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 10,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return [
            'ok' => false, 'status' => 0, 'data' => null, 'details' => [], 'token' => null,
            'message' => 'Could not reach the server. Check that the API is running and API_BASE is correct.',
        ];
    }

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
        'token' => $json['token'] ?? null,
    ];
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
