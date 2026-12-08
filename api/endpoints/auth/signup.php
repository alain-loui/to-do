<?php
require_once __DIR__ . '/../../../shared/http.php';
Http::init(['POST']);

require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../../shared/config.php';
require_once __DIR__ . '/../../services/authService.php';

$service = new AuthService(new UserRepository($conn), new JWT(JWT_SECRET_KEY));
$user = $service->signUp(Http::body());

Http::send(['message' => 'Account created successfully', 'status' => 201, 'data' => $user], 201);
