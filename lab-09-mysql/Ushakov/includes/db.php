<?php
require_once __DIR__ . '/env.php';

function env_value(string $key, ?string $default = null): ?string
{
    if (array_key_exists($key, $_ENV)) {
        return (string) $_ENV[$key];
    }

    $val = getenv($key);
    if ($val !== false) {
        return (string) $val;
    }

    return $default;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $host = env_value('DB_HOST', '127.0.0.1');
        $name = env_value('DB_NAME', 'diary_db');
        $user = env_value('DB_USER', 'root');
        $pass = env_value('DB_PASS', '');

        if ($host === '') {
            $host = '127.0.0.1';
        }
        if ($name === '') {
            $name = 'diary_db';
        }
        if ($user === '') {
            $user = 'root';
        }

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            $host,
            $name
        );

        $pdo = new PDO($dsn, $user, $pass ?? '', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}