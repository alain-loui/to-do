<?php
require_once __DIR__ . '/../../../shared/http.php';
Http::init(['DELETE']);

require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../../shared/auth.php';
require_once __DIR__ . '/../../services/taskService.php';

$me = authenticate($conn);
if (!isset($_GET['id'])) {
    Http::fail('Invalid Data', 'Task id is required, e.g. delete.php?id=5', 400);
}

$service = new TaskService(new TaskRepository($conn));
$service->delete((int)$_GET['id'], (int)$me['id']);

Http::send(['message' => 'Task deleted successfully', 'status' => 200], 200);
