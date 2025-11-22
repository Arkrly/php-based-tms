<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;

class TaskService
{
    public const STATUSES = ['pending', 'in_progress', 'blocked', 'completed'];
    public const PRIORITIES = ['low', 'normal', 'high'];

    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    public function listForUser(int $userId): array
    {
        $sql = 'SELECT id, user_id, title, description, start_date, end_date, status, priority, created_at, updated_at FROM tasks WHERE user_id = :user ORDER BY start_date';
        $statement = $this->database->pdo()->prepare($sql);
        $statement->execute(['user' => $userId]);

        return $statement->fetchAll();
    }

    public function listAll(): array
    {
        $sql = 'SELECT tasks.id, tasks.user_id, tasks.title, tasks.description, tasks.start_date, tasks.end_date, tasks.status, tasks.priority, tasks.created_at, tasks.updated_at, users.name AS assignee_name FROM tasks JOIN users ON users.id = tasks.user_id ORDER BY tasks.created_at DESC';
        $statement = $this->database->pdo()->query($sql);

        return $statement->fetchAll();
    }

    public function create(array $data): array
    {
        Validator::requireFields($data, ['userId', 'title', 'description', 'startDate', 'endDate', 'priority']);
        $this->assertStatus($data['status'] ?? 'pending');
        $this->assertPriority($data['priority']);

        $sql = 'INSERT INTO tasks (user_id, title, description, start_date, end_date, status, priority) VALUES (:user_id, :title, :description, :start_date, :end_date, :status, :priority) RETURNING id, user_id, title, description, start_date, end_date, status, priority, created_at, updated_at';

        $statement = $this->database->pdo()->prepare($sql);
        $statement->execute([
            'user_id' => (int) $data['userId'],
            'title' => trim($data['title']),
            'description' => trim($data['description']),
            'start_date' => $data['startDate'],
            'end_date' => $data['endDate'],
            'status' => $data['status'] ?? 'pending',
            'priority' => $data['priority'],
        ]);

        return $statement->fetch();
    }

    public function update(int $taskId, array $data): array
    {
        $task = $this->find($taskId);
        if (!$task) {
            Response::json(['message' => 'Task not found'], 404);
        }

        $payload = [
            'title' => $data['title'] ?? $task['title'],
            'description' => $data['description'] ?? $task['description'],
            'start_date' => $data['startDate'] ?? $task['start_date'],
            'end_date' => $data['endDate'] ?? $task['end_date'],
            'status' => $data['status'] ?? $task['status'],
            'priority' => $data['priority'] ?? $task['priority'],
        ];

        $this->assertStatus($payload['status']);
        $this->assertPriority($payload['priority']);

        $sql = 'UPDATE tasks SET title = :title, description = :description, start_date = :start_date, end_date = :end_date, status = :status, priority = :priority, updated_at = :updated WHERE id = :id RETURNING id, user_id, title, description, start_date, end_date, status, priority, created_at, updated_at';

        $statement = $this->database->pdo()->prepare($sql);
        $statement->execute([
            'title' => $payload['title'],
            'description' => $payload['description'],
            'start_date' => $payload['start_date'],
            'end_date' => $payload['end_date'],
            'status' => $payload['status'],
            'priority' => $payload['priority'],
            'updated' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'id' => $taskId,
        ]);

        return $statement->fetch();
    }

    public function updateStatus(int $taskId, string $status, array $actor): array
    {
        $this->assertStatus($status);
        $task = $this->find($taskId);
        if (!$task) {
            Response::json(['message' => 'Task not found'], 404);
        }

        if ($actor['role'] === 'user' && (int) $task['user_id'] !== (int) $actor['id']) {
            Response::json(['message' => 'You are not allowed to update this task'], 403);
        }

        $sql = 'UPDATE tasks SET status = :status, updated_at = :updated WHERE id = :id RETURNING id, user_id, title, description, start_date, end_date, status, priority, created_at, updated_at';
        $statement = $this->database->pdo()->prepare($sql);
        $statement->execute([
            'status' => $status,
            'updated' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'id' => $taskId,
        ]);

        return $statement->fetch();
    }

    public function delete(int $taskId): void
    {
        $statement = $this->database->pdo()->prepare('DELETE FROM tasks WHERE id = :id');
        $statement->execute(['id' => $taskId]);
    }

    public function find(int $taskId): ?array
    {
        $statement = $this->database->pdo()->prepare('SELECT * FROM tasks WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $taskId]);

        $task = $statement->fetch();
        if (!$task) {
            return null;
        }

        $task['id'] = (int) $task['id'];
        $task['user_id'] = (int) $task['user_id'];

        return $task;
    }

    private function assertStatus(string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            Response::json([
                'message' => 'Unsupported task status',
                'allowed' => self::STATUSES,
            ], 422);
        }
    }

    private function assertPriority(string $priority): void
    {
        if (!in_array($priority, self::PRIORITIES, true)) {
            Response::json([
                'message' => 'Unsupported priority level',
                'allowed' => self::PRIORITIES,
            ], 422);
        }
    }
}
