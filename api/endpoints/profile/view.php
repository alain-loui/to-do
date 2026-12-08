<?php
require_once __DIR__ . '/../../../shared/http.php';
Http::init(['GET']);

require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../../shared/auth.php';
require_once __DIR__ . '/../../services/userService.php';

$me = authenticate($conn);
$service = new UserService(new UserRepository($conn));

Http::send(['message' => 'Profile retrieved successfully', 'status' => 200, 'data' => $service->get((int)$me['id'])], 200);
