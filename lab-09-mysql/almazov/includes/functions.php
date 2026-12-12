<?php
/**
 * includes/functions.php — вспомогательные функции (лабы 7–9).
 */
require_once __DIR__ . '/db.php';

/**
 * Любая необработанная ошибка (например, БД недоступна) показывается дружелюбно:
 * подробности — в журнал сервера, а не пользователю (в тексте PDO-ошибки бывают логин и хост).
 */
set_exception_handler(function (Throwable $error): void {
    error_log($error::class . ': ' . $error->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!DOCTYPE html><meta charset="UTF-8"><title>Ошибка</title><p>Сервис временно недоступен. Попробуйте позже.</p>';
});

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function base_url(): string
{
    static $base = null;

    if ($base === null) {
        $root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
        $doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $base = ($doc !== '' && str_starts_with($root, $doc)) ? substr($root, strlen($doc)) : '';
    }

    return $base;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function formatDate(string $datetime): string
{
    $months = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
               'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
    $time = strtotime($datetime);

    return $time === false ? $datetime : sprintf('%d %s %d', date('j', $time), $months[(int) date('n', $time) - 1], date('Y', $time));
}

/** Все записи из таблицы posts: ровно один запрос. */
function getPosts(): array
{
    return db()->query('SELECT id, title, content, created_at FROM posts ORDER BY created_at DESC')->fetchAll();
}

/** Поиск: значение пользователя попадает в запрос только параметром. */
function searchPosts(string $q): array
{
    $stmt = db()->prepare(
        'SELECT id, title, content, created_at FROM posts
         WHERE title LIKE ? OR content LIKE ?
         ORDER BY created_at DESC'
    );
    // % и _ внутри запроса пользователя экранируем, чтобы они искались как обычные символы.
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $stmt->execute([$like, $like]);

    return $stmt->fetchAll();
}
