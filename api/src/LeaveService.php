<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;

class LeaveService
{
    public const STATUSES = ['pending', 'approved', 'rejected'];

    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    public function listForUser(int $userId): array
    {
        $statement = $this->database->pdo()->prepare('SELECT id, subject, message, status, created_at, updated_at FROM leaves WHERE user_id = :user ORDER BY created_at DESC');
        $statement->execute(['user' => $userId]);

        return $statement->fetchAll();
    }

    public function listAll(): array
    {
        $sql = 'SELECT leaves.id, leaves.user_id, leaves.subject, leaves.message, leaves.status, leaves.created_at, leaves.updated_at, users.name AS requester_name FROM leaves JOIN users ON users.id = leaves.user_id ORDER BY leaves.created_at DESC';
        $statement = $this->database->pdo()->query($sql);
        return $statement->fetchAll();
    }

    public function create(int $userId, array $data): array
    {
        Validator::requireFields($data, ['subject', 'message']);
        Validator::length($data['subject'], 3, 120, 'subject');

        $sql = 'INSERT INTO leaves (user_id, subject, message) VALUES (:user, :subject, :message) RETURNING id, user_id, subject, message, status, created_at, updated_at';
        $statement = $this->database->pdo()->prepare($sql);
        $statement->execute([
            'user' => $userId,
            'subject' => trim($data['subject']),
            'message' => trim($data['message']),
        ]);

        return $statement->fetch();
    }

    public function updateStatus(int $leaveId, string $status): array
    {
        $this->assertStatus($status);
        $leave = $this->find($leaveId);
        if (!$leave) {
            Response::json(['message' => 'Leave request not found'], 404);
        }

        $sql = 'UPDATE leaves SET status = :status, updated_at = :updated WHERE id = :id RETURNING id, user_id, subject, message, status, created_at, updated_at';
        $statement = $this->database->pdo()->prepare($sql);
        $statement->execute([
            'status' => $status,
            'updated' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'id' => $leaveId,
        ]);

        return $statement->fetch();
    }

    private function find(int $leaveId): ?array
    {
        $statement = $this->database->pdo()->prepare('SELECT * FROM leaves WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $leaveId]);
        $leave = $statement->fetch();
        if (!$leave) {
            return null;
        }

        $leave['id'] = (int) $leave['id'];
        $leave['user_id'] = (int) $leave['user_id'];

        return $leave;
    }

    private function assertStatus(string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            Response::json([
                'message' => 'Unsupported leave status',
                'allowed' => self::STATUSES,
            ], 422);
        }
    }
}
