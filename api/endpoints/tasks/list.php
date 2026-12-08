<?php
require_once __DIR__ . '/../../../shared/http.php';
Http::init(['GET']);

require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../../shared/auth.php';
require_once __DIR__ . '/../../services/taskService.php';

$me = authenticate($conn);
$service = new TaskService(new TaskRepository($conn));

// ?id=5 returns one task, ?status=completed|inprogress filters the list
if (isset($_GET['id'])) {
    $task = $service->get((int)$_GET['id'], (int)$me['id']);
    Http::send(['message' => 'Task retrieved successfully', 'status' => 200, 'data' => $task], 200);
}

$tasks = $service->list((int)$me['id'], $_GET['status'] ?? null);
Http::send(['message' => 'Tasks retrieved successfully', 'status' => 200, 'data' => $tasks], 200);
