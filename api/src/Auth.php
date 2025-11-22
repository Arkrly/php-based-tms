<?php

declare(strict_types=1);

namespace App;

class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function login(array $user): void
    {
        $_SESSION['user'] = $user;
        session_regenerate_id(true);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_start();
    }

    public static function requireRole(array $roles = []): array
    {
        $user = self::user();
        if (!$user) {
            Response::json([
                'message' => 'Authentication required',
            ], 401);
        }

        if ($roles && !in_array($user['role'], $roles, true)) {
            Response::json([
                'message' => 'You are not allowed to perform this action',
            ], 403);
        }

        return $user;
    }
}
