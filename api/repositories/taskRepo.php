<?php
class TaskRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Tasks of one user, newest first. Deleted tasks are never listed. */
    public function listForUser(int $userId, ?string $status = null): array
    {
        $sql = "SELECT id, userId, title, status, createdAt, updatedAt FROM tasks WHERE userId = :userId AND status <> 'deleted'";
        $params = [':userId' => $userId];
        if ($status !== null) {
            $sql .= ' AND status = :status';
            $params[':status'] = $status;
        }
        $sql .= ' ORDER BY createdAt DESC, id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT id, userId, title, status, createdAt, updatedAt FROM tasks WHERE id = :id AND userId = :userId AND status <> 'deleted'");
        $stmt->execute([':id' => $id, ':userId' => $userId]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $userId, string $title, string $status): int
    {
        $stmt = $this->db->prepare('INSERT INTO tasks (userId, title, status) VALUES (:userId, :title, :status)');
        $stmt->execute([':userId' => $userId, ':title' => $title, ':status' => $status]);
        return (int)$this->db->lastInsertId();
    }

    /** Only title and status can be changed. */
    public function update(int $id, int $userId, array $fields): void
    {
        $sets = [];
        $params = [':id' => $id, ':userId' => $userId];
        foreach (['title', 'status'] as $column) {
            if (array_key_exists($column, $fields)) {
                $sets[] = "$column = :$column";
                $params[":$column"] = $fields[$column];
            }
        }
        if (!$sets) {
            return;
        }
        $stmt = $this->db->prepare('UPDATE tasks SET ' . implode(', ', $sets) . ' WHERE id = :id AND userId = :userId');
        $stmt->execute($params);
    }
}
