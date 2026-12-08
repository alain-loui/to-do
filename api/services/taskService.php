<?php
require_once __DIR__ . '/../repositories/taskRepo.php';
require_once __DIR__ . '/../models/taskModels.php';
require_once __DIR__ . '/../../shared/http.php';

class TaskService
{
    private TaskRepository $tasks;

    public function __construct(TaskRepository $tasks)
    {
        $this->tasks = $tasks;
    }

    private static function titleError(string $title): ?string
    {
        if ($title === '') return 'Title is required';
        if (Http::len($title) > 255) return 'Title must be 255 characters or fewer';
        return null;
    }

    private static function statusError(mixed $status): ?string
    {
        return TaskStatus::isValid($status) ? null : 'Status must be one of: ' . implode(', ', TaskStatus::ALL);
    }

    public function list(int $userId, ?string $status): array
    {
        if ($status !== null && $status !== '') {
            if (!in_array($status, [TaskStatus::COMPLETED, TaskStatus::IN_PROGRESS], true)) {
                throw new ApiException('Invalid Data', 'Filter status must be completed or inprogress', 400);
            }
        } else {
            $status = null;
        }
        return $this->tasks->listForUser($userId, $status);
    }

    public function get(int $id, int $userId): array
    {
        $task = $this->tasks->find($id, $userId);
        if (!$task) {
            throw new ApiException('Not Found', 'Task not found', 404);
        }
        return $task;
    }

    public function create(int $userId, array $data): array
    {
        $title = trim((string)($data['title'] ?? ''));
        $status = $data['status'] ?? TaskStatus::IN_PROGRESS;

        HttpValidation::assert([
            'title' => self::titleError($title),
            'status' => self::statusError($status),
        ]);

        $id = $this->tasks->create($userId, $title, $status);
        return $this->get($id, $userId);
    }

    /** PATCH: only title and status are accepted. */
    public function update(int $id, int $userId, array $data): array
    {
        $unknown = array_diff(array_keys($data), ['title', 'status']);
        if ($unknown) {
            throw new ApiException('Invalid Data', 'Only title and status can be updated', 400, ['fields' => array_values($unknown)]);
        }
        if (!$data) {
            throw new ApiException('Invalid Data', 'Send title, status, or both', 400);
        }

        $this->get($id, $userId); // 404 if missing or not yours

        $fields = [];
        $errors = [];
        if (array_key_exists('title', $data)) {
            $fields['title'] = trim((string)$data['title']);
            $errors['title'] = self::titleError($fields['title']);
        }
        if (array_key_exists('status', $data)) {
            $fields['status'] = $data['status'];
            $errors['status'] = self::statusError($data['status']);
        }
        HttpValidation::assert($errors);

        $this->tasks->update($id, $userId, $fields);

        // A task set to "deleted" is no longer visible, so return what we know.
        $task = $this->tasks->find($id, $userId);
        return $task ?? ['id' => $id, 'status' => TaskStatus::DELETED];
    }

    /** Deleting marks the task as "deleted"; it disappears from every list. */
    public function delete(int $id, int $userId): void
    {
        $this->get($id, $userId);
        $this->tasks->update($id, $userId, ['status' => TaskStatus::DELETED]);
    }
}
