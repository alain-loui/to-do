<?php
include("http.php");

class JWT{
    private $secret;

    public function __construct($secretKey){
        $this->secret = $secretKey;
    }

    public function encode($payload){
        $payload['expirationTime'] = time() + 3600;
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode($payload);
        $signature = hash_hmac('sha256', base64_encode($header) . "." . base64_encode($payload), $this->secret, true);
        return base64_encode($header) . "." . base64_encode($payload) . "." . base64_encode($signature);
    }

    public function decode($token){
        $parts = explode('.', $token);
        if(count($parts) !== 3){
            return false;
        }
        $header = json_decode(base64_decode($parts[0]), true);
        $payload = json_decode(base64_decode($parts[1]), true);
        $signature = base64_decode($parts[2]);
        $expectedSignature = hash_hmac('sha256', $parts[0] . "." . $parts[1], $this->secret, true);
        if(!hash_equals($expectedSignature, $signature)){
            return false;
        }
        if (isset($payload['expirationTime']) && $payload['expirationTime'] < time()) {
            return HttpError::error("Invalid Token", "Token has expired", 401);
        }
        return $payload;
    }

    public function setRefreshCookie(string $refreshToken, int $ttlSeconds = 3600): bool {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443);

        return setcookie('refresh_token', $refreshToken, [
            'expires'  => time() + $ttlSeconds,
            'path'     => 'to-do/endpoints/api',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    public function clearRefreshCookie(): bool {
        return $this->setRefreshCookie('', -3600);
    }

    public function issueRefreshCookie($payload, $type = "access"): bool {
        $payload['type'] = 'refresh';
        $token = $this->encode($payload);
        return $setRefreshCookie = $this->setRefreshCookie($token);
    }

    public function validateCookieToken($cookieToken): bool {
        if (empty($cookieToken)) return false;
        $payload = $this->decode($cookieToken);
        if (!isset($payload['type']) || $payload['type'] !== 'refresh') {
            return false;
        }elseif(!isset($payload['expirationTime']) || ($payload['expirationTime'] < time())) return false;
        return true;
    }
}
?>