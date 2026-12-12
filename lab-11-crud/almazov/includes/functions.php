<?php
/**
 * includes/functions.php — функции приложения (лабы 7–11).
 */
require_once __DIR__ . '/db.php';

/** Автор записей по умолчанию (до появления входа в лабе 14). */
const DEFAULT_AUTHOR_ID = 1;

set_exception_handler(function (Throwable $error): void {
    error_log($error::class . ': ' . $error->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!DOCTYPE html><meta charset="UTF-8"><title>Ошибка</title><p>Сервис временно недоступен. Попробуйте позже.</p>';
});

/* ---------- вывод ---------- */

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

/** Редирект и выход: после header() скрипт обязан остановиться (PRG). */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Страница «404»: статус отправляется ДО вывода, дальше — обычный каркас сайта. */
function abort404(string $message = 'Запись не найдена'): never
{
    http_response_code(404);
    $pageTitle = '404 — ' . $message;
    $active    = '';
    require __DIR__ . '/header.php';
    echo '<div class="layout"><main><h2>404</h2><p class="flash err">' . e($message) . '</p>'
       . '<p><a class="btn" href="' . e(url('posts/index.php')) . '">К списку записей</a></p></main><aside><h2>Что делать</h2><p>Проверьте адрес или вернитесь к списку записей.</p></aside></div>';
    require __DIR__ . '/footer.php';
    exit;
}

/* ---------- данные ---------- */

/** Справочник категорий: id => название. */
function getCategoryMap(): array
{
    $map = [];
    foreach (db()->query('SELECT id, name FROM categories ORDER BY name') as $row) {
        $map[(int) $row['id']] = $row['name'];
    }

    return $map;
}

/**
 * Безопасно превращает значение из запроса в положительный id.
 * ?id=abc, ?id=0, ?id=-5, ?id[]=1, ?id=1.5 → 0 (то есть «записи нет»).
 */
function parseId(mixed $raw): int
{
    $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $id === false ? 0 : $id;
}

function findPost(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $post = $stmt->fetch();

    return $post === false ? null : $post;
}

/** Опубликованные записи для главной; $q — необязательный поиск. */
function getPublishedPosts(string $q = ''): array
{
    if ($q === '') {
        return db()->query("SELECT * FROM posts WHERE status = 'published' ORDER BY created_at DESC")->fetchAll();
    }

    $stmt = db()->prepare(
        "SELECT * FROM posts WHERE status = 'published' AND (title LIKE ? OR content LIKE ?) ORDER BY created_at DESC"
    );
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $stmt->execute([$like, $like]);

    return $stmt->fetchAll();
}

function getAllPosts(): array
{
    return db()->query('SELECT * FROM posts ORDER BY created_at DESC')->fetchAll();
}

function getComments(int $postId): array
{
    $stmt = db()->prepare(
        'SELECT c.content, c.created_at, u.username
         FROM comments c LEFT JOIN users u ON u.id = c.user_id
         WHERE c.post_id = ? ORDER BY c.created_at'
    );
    $stmt->execute([$postId]);

    return $stmt->fetchAll();
}

/* ---------- ввод и валидация ---------- */

/** Достаёт из массива запроса только нужные поля и приводит их к строкам. */
function postInput(array $source): array
{
    $str = fn (string $key): string => is_string($source[$key] ?? null) ? trim($source[$key]) : '';

    return [
        'title'       => $str('title'),
        'category_id' => $str('category_id'),
        'content'     => $str('content'),
        'status'      => $str('status') ?: 'published',
    ];
}

/** Серверная валидация. Возвращает ассоциативный массив ошибок (пустой — всё хорошо). */
function validatePostInput(array $data, array $categoryMap): array
{
    $errors = [];

    if (mb_strlen($data['title']) < 3) {
        $errors['title'] = 'Заголовок: минимум 3 символа.';
    } elseif (mb_strlen($data['title']) > 200) {
        $errors['title'] = 'Заголовок: максимум 200 символов.';
    }

    $categoryId = parseId($data['category_id']);
    if ($categoryId === 0 || !isset($categoryMap[$categoryId])) {
        $errors['category_id'] = 'Выберите категорию из списка.';
    }

    if (mb_strlen($data['content']) < 20) {
        $errors['content'] = 'Текст: минимум 20 символов.';
    }

    if (!in_array($data['status'], ['draft', 'published'], true)) {
        $errors['status'] = 'Недопустимый статус.';
    }

    return $errors;
}
