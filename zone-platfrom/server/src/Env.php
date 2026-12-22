<?php

declare(strict_types=1);

namespace Zone;

final class Env
{
    public static function load(): void
    {
        // Later files win. Process environment always wins over both files.
        $values = [];
        foreach ([dirname(__DIR__, 2) . '/.env', dirname(__DIR__) . '/.env'] as $file) {
            if (!is_file($file) || !is_readable($file)) {
                continue;
            }
            $lines = file($file, FILE_IGNORE_NEW_LINES);
            if ($lines === false) {
                continue;
            }
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
                    continue;
                }
                $value = trim($value);
                if ($value !== '' && ($value[0] === '"' || $value[0] === "'") && str_ends_with($value, $value[0])) {
                    $value = substr($value, 1, -1);
                }
                $values[$key] = $value;
            }
        }
        foreach ($values as $key => $value) {
            if (getenv($key) !== false) {
                continue;
            }
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}
