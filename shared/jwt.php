<?php
class JWT
{
    private string $secret;

    public function __construct(string $secret)
    {
        $this->secret = $secret;
    }

    private static function encodePart(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function decodePart(string $data): string|false
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    public function encode(array $payload, int $ttl = 28800): string
    {
        $payload['iat'] = time();
        $payload['exp'] = time() + $ttl;

        $header = self::encodePart(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $body = self::encodePart(json_encode($payload));
        $signature = self::encodePart(hash_hmac('sha256', "$header.$body", $this->secret, true));

        return "$header.$body.$signature";
    }

    /** Returns the payload, or null when the token is malformed, tampered with or expired. */
    public function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $body, $signature] = $parts;
        $expected = self::encodePart(hash_hmac('sha256', "$header.$body", $this->secret, true));
        if (!hash_equals($expected, $signature)) {
            return null;
        }

        $json = self::decodePart($body);
        $payload = $json === false ? null : json_decode($json, true);
        if (!is_array($payload) || !isset($payload['exp']) || $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }
}
