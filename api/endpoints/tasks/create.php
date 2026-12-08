<?php
require_once __DIR__ . '/../../../shared/http.php';
Http::init(['POST']);

require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../../shared/auth.php';
require_once __DIR__ . '/../../services/taskService.php';

$me = authenticate($conn);
$service = new TaskService(new TaskRepository($conn));
$task = $service->create((int)$me['id'], Http::body());

Http::send(['message' => 'Task created successfully', 'status' => 201, 'data' => $task], 201);
