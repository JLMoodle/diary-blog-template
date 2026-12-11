<?php
/**
 * includes/db.php — подключение к MySQL через PDO (лаба 10).
 * Параметры берутся из окружения (.env), в коде паролей нет.
 */

require_once __DIR__ . '/env.php';

/**
 * Единственное PDO-подключение на весь запрос (static $pdo).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: '127.0.0.1',
            getenv('DB_NAME') ?: 'diary_lab11'
        );

        try {
            $pdo = new PDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $ex) {
            // Не показываем пользователю текст ошибки (в нём бывают имя пользователя и хост).
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
            exit('<p>Не удалось подключиться к базе данных. Проверьте файл .env и запущен ли MySQL.</p>');
        }
    }

    return $pdo;
}
