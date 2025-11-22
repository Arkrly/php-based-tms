<?php

declare(strict_types=1);

namespace App;

class Validator
{
    public static function requireFields(array $payload, array $fields): void
    {
        $missing = [];
        foreach ($fields as $field) {
            if (!array_key_exists($field, $payload) || $payload[$field] === '' || $payload[$field] === null) {
                $missing[] = $field;
            }
        }

        if ($missing) {
            Response::json([
                'message' => 'Missing required fields',
                'fields' => $missing,
            ], 422);
        }
    }

    public static function email(string $email): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::json([
                'message' => 'Invalid email address',
            ], 422);
        }
    }

    public static function length(string $value, int $min = 1, ?int $max = null, string $field = 'value'): void
    {
        $len = mb_strlen($value);
        if ($len < $min || ($max !== null && $len > $max)) {
            Response::json([
                'message' => sprintf('Field %s must be between %d and %s characters', $field, $min, $max ?? '∞'),
            ], 422);
        }
    }
}
