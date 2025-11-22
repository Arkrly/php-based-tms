<?php

declare(strict_types=1);

namespace App;

use PDOException;

class UserService
{
    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    public function register(array $data): array
    {
        Validator::requireFields($data, ['name', 'email', 'password', 'mobile']);
        Validator::email($data['email']);
        Validator::length($data['password'], 6, 72, 'password');

        $sql = 'INSERT INTO users (name, email, password_hash, mobile) VALUES (:name, :email, :password, :mobile) RETURNING id, name, email, mobile, created_at';

        $statement = $this->database->pdo()->prepare($sql);

        try {
            $statement->execute([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'password' => password_hash($data['password'], PASSWORD_BCRYPT),
                'mobile' => trim((string) $data['mobile']),
            ]);
        } catch (PDOException $exception) {
            if ((int) $exception->getCode() === 23505 || str_contains($exception->getMessage(), 'duplicate')) {
                Response::json([
                    'message' => 'An account with this email already exists',
                ], 409);
            }

            throw $exception;
        }

        $user = $statement->fetch();

        return [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => 'user',
            'mobile' => $user['mobile'],
            'created_at' => $user['created_at'],
        ];
    }

    public function findByEmail(string $email, string $role): ?array
    {
        if ($role === 'admin') {
            $statement = $this->database->pdo()->prepare('SELECT id, name, email, password_hash, role FROM admins WHERE email = :email LIMIT 1');
        } else {
            $statement = $this->database->pdo()->prepare("SELECT id, name, email, password_hash, 'user' as role FROM users WHERE email = :email LIMIT 1");
        }

        $statement->execute(['email' => strtolower(trim($email))]);

        $user = $statement->fetch();
        if (!$user) {
            return null;
        }

        $user['id'] = (int) $user['id'];

        return $user;
    }

    public function listAssignable(): array
    {
        $statement = $this->database->pdo()->query('SELECT id, name FROM users ORDER BY name');
        return $statement->fetchAll();
    }
}
