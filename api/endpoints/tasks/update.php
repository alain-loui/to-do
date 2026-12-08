<?php
require_once __DIR__ . '/../../../shared/http.php';
Http::init(['PATCH']);

require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../../shared/auth.php';
require_once __DIR__ . '/../../services/taskService.php';

$me = authenticate($conn);
if (!isset($_GET['id'])) {
    Http::fail('Invalid Data', 'Task id is required, e.g. update.php?id=5', 400);
}

$service = new TaskService(new TaskRepository($conn));
$task = $service->update((int)$_GET['id'], (int)$me['id'], Http::body());

Http::send(['message' => 'Task updated successfully', 'status' => 200, 'data' => $task], 200);
