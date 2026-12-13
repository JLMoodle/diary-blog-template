<?php
/**
 * includes/db.php — подключение к MySQL/MariaDB через PDO.
 * Доступы читаются из окружения (.env), в код они не зашиваются.
 */
require_once __DIR__ . '/env.php';

/** Одно подключение на весь запрос (static). */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: '127.0.0.1',
            (int) (getenv('DB_PORT') ?: 3306),
            getenv('DB_NAME') ?: 'diary_db'
        );

        $pdo = new PDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // ошибки SQL — исключения
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // строка — ассоциативный массив
            PDO::ATTR_EMULATE_PREPARES   => false,                    // настоящие подготовленные запросы
        ]);
    }

    return $pdo;
}
