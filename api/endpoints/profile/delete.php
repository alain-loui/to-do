<?php
require_once __DIR__ . '/../../../shared/http.php';
Http::init(['DELETE']);

require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../../shared/auth.php';
require_once __DIR__ . '/../../services/userService.php';

$me = authenticate($conn);
$service = new UserService(new UserRepository($conn));
$service->delete((int)$me['id']); // tasks are removed by the foreign key cascade

Http::send(['message' => 'Profile deleted successfully', 'status' => 200], 200);
