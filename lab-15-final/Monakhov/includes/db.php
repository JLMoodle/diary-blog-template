<?php
/**
 * includes/db.php — подключение к MySQL через PDO (лаба 10).
 * Параметры берутся из окружения (.env), в коде паролей нет.
 */

require_once __DIR__ . '/env.php';

/**
 * PDO со счётчиком обращений к БД (лаба 12): нужен, чтобы увидеть N+1 запросов
 * в цифрах — в подвале страницы выводится, сколько запросов она выполнила.
 */
class CountingPDO extends PDO
{
    public static int $queries = 0;

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        self::$queries++;
        return parent::prepare($query, $options);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        self::$queries++;
        return $fetchMode === null ? parent::query($query) : parent::query($query, $fetchMode, ...$fetchModeArgs);
    }
}

function dbQueryCount(): int
{
    return CountingPDO::$queries;
}

/**
 * Единственное PDO-подключение на весь запрос (static $pdo).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: '127.0.0.1',
            (int) (getenv('DB_PORT') ?: 3306),
            getenv('DB_NAME') ?: 'diary_lab15'
        );

        try {
            $pdo = new CountingPDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [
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
