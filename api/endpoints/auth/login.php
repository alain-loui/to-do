<?php
require_once __DIR__ . '/../../../shared/http.php';
Http::init(['POST']);

require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../../shared/config.php';
require_once __DIR__ . '/../../../shared/auth.php';
require_once __DIR__ . '/../../services/authService.php';

$service = new AuthService(new UserRepository($conn), new JWT(JWT_SECRET_KEY));
$result = $service->login(Http::body());
setAuthCookie($result['token']);

Http::send([
    'message' => 'Login successful',
    'status' => 200,
    'data' => $result['user'],
], 200);
