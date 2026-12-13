<?php
/**
 * includes/functions.php — функции приложения (лабы 7–14).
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

/* ---------- сессия и заголовки безопасности (лаба 14) ---------- */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,                                   // JS не прочитает cookie (защита от кражи через XSS)
        'samesite' => 'Lax',                                  // cookie не уходит с чужих сайтов при POST
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    // Политика контента: скрипты, стили и картинки — только с нашего сайта; встроенных скриптов нет.
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
}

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

/**
 * Записи для страницы управления: опубликованные + СВОИ черновики; администратору — все.
 */
function getManageablePosts(?array $user): array
{
    if ($user !== null && $user['role'] === 'admin') {
        return db()->query('SELECT * FROM posts ORDER BY created_at DESC')->fetchAll();
    }

    $stmt = db()->prepare("SELECT * FROM posts WHERE status = 'published' OR (user_id IS NOT NULL AND user_id = ?) ORDER BY created_at DESC");
    $stmt->execute([$user['id'] ?? 0]);

    return $stmt->fetchAll();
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

/* ============================================================
 * Лаба 12: JOIN, агрегаты, пагинация, FULLTEXT
 * ============================================================ */

/** Записей на странице. */
const PER_PAGE = 4;

/** Фильтры главной из $_GET: поиск, категория (slug), страница. Всё приводится к безопасным типам. */
function readFilters(array $get): array
{
    $q        = is_string($get['q'] ?? null) ? trim($get['q']) : '';
    $category = is_string($get['category'] ?? null) ? trim($get['category']) : '';
    $page     = parseId($get['page'] ?? 1) ?: 1;

    // В slug допустимы только латиница, цифры и дефис — остальное отбрасываем.
    if (!preg_match('/^[a-z0-9-]{1,100}$/', $category)) {
        $category = '';
    }

    return ['q' => mb_substr($q, 0, 100), 'category' => $category, 'page' => $page];
}

/**
 * Превращает фразу пользователя в запрос для MATCH ... AGAINST (IN BOOLEAN MODE):
 * «phpmy базы» → «+phpmy* +базы*». Служебные символы булева режима вырезаются.
 * Возвращает null, если искать полнотекстом нечем (слова короче 3 символов).
 */
function fulltextQuery(string $q): ?string
{
    $words = preg_split('/[^\p{L}\p{N}]+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if ($words === []) {
        return null;
    }
    foreach ($words as $word) {
        if (mb_strlen($word) < 3) {          // innodb_ft_min_token_size по умолчанию = 3
            return null;
        }
    }

    return implode(' ', array_map(fn (string $w): string => '+' . $w . '*', $words));
}

/** Общая часть WHERE для списка и для счётчика — чтобы страницы и «всего» не расходились. */
function buildWhere(array $filters): array
{
    $sql    = " WHERE p.status = 'published'";
    $params = [];

    if ($filters['category'] !== '') {
        $sql     .= ' AND c.slug = ?';
        $params[] = $filters['category'];
    }

    if ($filters['q'] !== '') {
        $boolean = fulltextQuery($filters['q']);
        if ($boolean !== null) {
            $sql     .= ' AND MATCH(p.title, p.content) AGAINST (? IN BOOLEAN MODE)';
            $params[] = $boolean;
        } else {                              // слишком короткий запрос — обычный LIKE
            $like     = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $sql     .= ' AND (p.title LIKE ? OR p.content LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }
    }

    return [$sql, $params];
}

/**
 * Записи страницы с автором и категорией — ОДНИМ запросом.
 * LEFT JOIN (а не JOIN): по правилам схемы у записи может не быть автора или категории (SET NULL),
 * и обычный JOIN молча «потерял» бы такие записи.
 */
function getPostsWithMeta(array $filters, int $page): array
{
    [$where, $params] = buildWhere($filters);

    $stmt = db()->prepare(
        'SELECT p.id, p.user_id, p.title, p.content, p.created_at,
                u.username AS author_name, c.name AS category_name, c.slug AS category_slug
         FROM posts p
         LEFT JOIN users u      ON u.id = p.user_id
         LEFT JOIN categories c ON c.id = p.category_id'
        . $where . ' ORDER BY p.created_at DESC LIMIT ? OFFSET ?'
    );

    foreach ($params as $i => $value) {
        $stmt->bindValue($i + 1, $value);
    }
    $stmt->bindValue(count($params) + 1, PER_PAGE, PDO::PARAM_INT);
    $stmt->bindValue(count($params) + 2, ($page - 1) * PER_PAGE, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/** Сколько всего записей подходит под фильтры (для числа страниц). */
function getTotalPostsCount(array $filters): int
{
    [$where, $params] = buildWhere($filters);

    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM posts p LEFT JOIN categories c ON c.id = p.category_id' . $where
    );
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/** «N записей в категории X» — один запрос с GROUP BY. Группируем по c.id: имя не обязано быть уникальным. */
function getCategoryCounts(): array
{
    return db()->query(
        "SELECT c.id, c.name, c.slug, COUNT(p.id) AS cnt
         FROM categories c
         LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
         GROUP BY c.id, c.name, c.slug
         ORDER BY c.name"
    )->fetchAll();
}

/** Пять свежих комментариев к опубликованным записям. */
function getRecentComments(int $limit = 5): array
{
    $stmt = db()->prepare(
        "SELECT c.content, c.created_at, p.id AS post_id, p.title, u.username
         FROM comments c
         JOIN posts p      ON p.id = c.post_id
         LEFT JOIN users u ON u.id = c.user_id
         WHERE p.status = 'published'
         ORDER BY c.created_at DESC
         LIMIT ?"
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/** Ссылка на страницу списка с сохранением поиска и категории. */
function pageUrl(array $filters, int $page): string
{
    $query = array_filter([
        'q'        => $filters['q'],
        'category' => $filters['category'],
        'page'     => $page > 1 ? $page : null,
    ], fn ($v) => $v !== null && $v !== '');

    return url('index.php') . ($query ? '?' . http_build_query($query) : '');
}

/** Элементы пагинации: [['type'=>'link|current|gap|disabled', 'label'=>…, 'page'=>…], …]. */
function paginationItems(int $page, int $pages): array
{
    if ($pages <= 1) {
        return [];
    }

    $items   = [];
    $items[] = $page > 1
        ? ['type' => 'link', 'label' => '‹ Назад', 'page' => $page - 1]
        : ['type' => 'disabled', 'label' => '‹ Назад'];

    $shown = array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], fn (int $n): bool => $n >= 1 && $n <= $pages));
    sort($shown);
    $previous = 0;
    foreach ($shown as $n) {
        if ($n - $previous > 1) {
            $items[] = ['type' => 'gap', 'label' => '…'];
        }
        $items[] = $n === $page
            ? ['type' => 'current', 'label' => (string) $n, 'page' => $n]
            : ['type' => 'link', 'label' => (string) $n, 'page' => $n];
        $previous = $n;
    }

    $items[] = $page < $pages
        ? ['type' => 'link', 'label' => 'Вперёд ›', 'page' => $page + 1]
        : ['type' => 'disabled', 'label' => 'Вперёд ›'];

    return $items;
}


/* ============================================================
 * Лаба 14: CSRF, регистрация, вход, права доступа
 * ============================================================ */

/** Токен формы: случайные 32 байта, один на сессию. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** Скрытое поле для каждой POST-формы. */
function csrf_field(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Сравнение в постоянное время (hash_equals) — без утечки по времени ответа. */
function verify_csrf(): bool
{
    $sent   = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';

    return is_string($sent) && $stored !== '' && hash_equals($stored, $sent);
}

/** Для обработчиков POST: нет верного токена — 403 и остановка до любых действий. */
function require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
        http_response_code(403);
        echo '<!DOCTYPE html><meta charset="UTF-8"><title>403</title><p>CSRF-проверка не пройдена. Вернитесь назад, обновите страницу и повторите действие.</p>';
        exit;
    }
}

/** Текущий пользователь из сессии (одним запросом на страницу) или null. */
function currentUser(): ?array
{
    static $loaded = false, $user = null;

    if (!$loaded) {
        $loaded = true;
        $id     = (int) ($_SESSION['user_id'] ?? 0);
        if ($id > 0) {
            $stmt = db()->prepare('SELECT id, username, role FROM users WHERE id = ?');
            $stmt->execute([$id]);
            $row  = $stmt->fetch();
            $user = $row === false ? null : $row;
            if ($user === null) {
                unset($_SESSION['user_id']);          // пользователя удалили — сессия больше не действует
            }
        }
    }

    return $user;
}

/** Страница только для вошедших: гостя отправляем на вход. */
function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        redirect('users/login.php?need=1');
    }

    return $user;
}

/** Автор записи или администратор. */
function canModify(?array $user, array $post): bool
{
    if ($user === null) {
        return false;
    }

    return $user['role'] === 'admin' || ((int) $post['user_id'] === (int) $user['id'] && $post['user_id'] !== null);
}

/** 403 для вошедшего, у которого нет прав на действие. */
function abort403(string $message = 'Недостаточно прав для этого действия'): never
{
    http_response_code(403);
    $pageTitle = '403 — ' . $message;
    $active    = '';
    require __DIR__ . '/header.php';
    echo '<div class="layout"><main><h2>403</h2><p class="flash err">' . e($message) . '</p>'
       . '<p><a class="btn" href="' . e(url('index.php')) . '">На главную</a></p></main><aside><h2>Почему так</h2><p>Изменять и удалять запись может только её автор или администратор.</p></aside></div>';
    require __DIR__ . '/footer.php';
    exit;
}
