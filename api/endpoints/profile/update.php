<?php
require_once __DIR__ . '/../../../shared/http.php';
Http::init(['PUT', 'PATCH']);

require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../../shared/auth.php';
require_once __DIR__ . '/../../services/userService.php';

$me = authenticate($conn);
$service = new UserService(new UserRepository($conn));

// Fields not sent keep their current value.
$data = array_merge(['name' => $me['name'], 'email' => $me['email']], Http::body());

Http::send(['message' => 'Profile updated successfully', 'status' => 200, 'data' => $service->update((int)$me['id'], $data)], 200);
