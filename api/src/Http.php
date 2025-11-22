<?php

declare(strict_types=1);

namespace App;

class Http
{
    public static function jsonInput(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            Response::json([
                'message' => 'Invalid JSON payload',
            ], 400);
        }

        return $decoded;
    }
}
