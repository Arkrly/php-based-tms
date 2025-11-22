<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

class Database
{
    private PDO $pdo;

    public function __construct()
    {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '5432';
        $name = getenv('DB_NAME') ?: 'tms_db';
        $user = getenv('DB_USER') ?: 'tms_user';
        $password = getenv('DB_PASSWORD') ?: 'tms_password';

        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $name);

        try {
            $this->pdo = new PDO(
                $dsn,
                $user,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $exception) {
            Response::json([
                'message' => 'Database connection failed',
                'error' => $exception->getMessage(),
            ], 500);
        }
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }
}
