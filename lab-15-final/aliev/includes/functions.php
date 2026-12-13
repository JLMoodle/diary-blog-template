<?php
/**
 * includes/functions.php — вспомогательные функции (лабы 7–14).
 */

// Базовый URL лабы: работает при любом расположении папки внутри DocumentRoot.
if (!defined('BASE_URL')) {
    $docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/\\'));
    $labDir  = str_replace('\\', '/', dirname(__DIR__));
    define('BASE_URL', rtrim(substr($labDir, strlen($docRoot)), '/') . '/');
}
ob_start(); // буфер вывода: header('Location') работает после подключения шапки


require_once __DIR__ . '/db.php';

/** Записей на страницу (пагинация, лаба 12). */
const POSTS_PER_PAGE = 5;

/* ---------- Безопасность (лаба 14) ---------- */

// Защитные HTTP-заголовки. CSP разрешает только свои скрипты и стили: инлайн-скрипт из XSS не выполнится.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; "
     . "base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

// Сессия нужна и для входа, и для CSRF-токена — запускаем ДО любого вывода.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,   // JavaScript не видит cookie сессии
        'samesite' => 'Lax',  // cookie не уходит с чужих сайтов при POST
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

/** CSRF-токен текущей сессии (создаётся один раз). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Скрытое поле для каждой POST-формы: <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Сравнение токена из формы с токеном сессии (hash_equals — без утечки по времени). */
function verify_csrf(): bool
{
    $sent   = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';
    return is_string($sent) && $stored !== '' && hash_equals($stored, $sent);
}

/** Прерывает любой POST без валидного токена ответом 403. */
function require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
        http_response_code(403);
        echo 'CSRF-проверка не пройдена.';
        exit;
    }
}

/* ---------- Пользователи и вход ---------- */

function findUserByEmail(string $email): ?array
{
    $stmt = db()->prepare('SELECT id, username, email, password_hash, role FROM users WHERE email = ?');
    $stmt->execute([$email]);
    return $stmt->fetch() ?: null;
}

/** Текущий пользователь из сессии (проверяется по БД) или null. */
function currentUser(): ?array
{
    static $user = false;

    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $stmt = db()->prepare('SELECT id, username, role FROM users WHERE id = ?');
            $stmt->execute([(int) $_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
            if ($user === null) {
                unset($_SESSION['user_id']); // пользователя удалили — вход недействителен
            }
        }
    }

    return $user;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

/** Пускает только вошедших; остальных отправляет на страницу входа. */
function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        header('Location: ' . BASE_URL . 'users/login.php');
        exit;
    }
    return $user;
}

/** Менять и удалять запись может её автор или администратор. */
function canModify(array $post): bool
{
    $user = currentUser();
    if ($user === null) {
        return false;
    }
    return $user['role'] === 'admin' || (int) ($post['user_id'] ?? 0) === (int) $user['id'];
}

/**
 * Политика чтения: опубликованную запись читает любой,
 * черновик (draft) — только его автор или администратор.
 */
function canReadPost(array $post): bool
{
    if (($post['status'] ?? 'published') === 'published') {
        return true;
    }
    $user = currentUser();
    if ($user === null) {
        return false;
    }
    return $user['role'] === 'admin' || (int) ($post['user_id'] ?? 0) === (int) $user['id'];
}

/**
 * SQL-условие видимости для запроса, где таблица записей называется $alias.
 * Возвращает [условие, параметры]: гость — только published,
 * автор — ещё и свои черновики, администратор — всё.
 */
function postVisibilitySql(string $alias = 'p'): array
{
    $user = currentUser();
    if ($user === null) {
        return ["$alias.status = 'published'", []];
    }
    if ($user['role'] === 'admin') {
        return ['1 = 1', []];
    }
    return ["($alias.status = 'published' OR $alias.user_id = ?)", [(int) $user['id']]];
}

/** Запрещает действие без прав: 403 и выход. */
function requireCanModify(array $post): void
{
    if (!canModify($post)) {
        http_response_code(403);
        $pageTitle = 'Нет доступа';
        require __DIR__ . '/header.php';
        echo '<main class="layout"><section><h2>Нет доступа</h2>';
        echo '<p>Изменять запись может только её автор.</p>';
        echo '<p><a href="' . e(BASE_URL) . 'index.php">На главную</a></p></section></main>';
        require __DIR__ . '/footer.php';
        exit;
    }
}

/** Одноразовое сообщение (показывается на следующей странице). */
function flash(?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }
    $text = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $text;
}

/**
 * Экранирование вывода: спецсимволы превращаются в HTML-сущности.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Записи вниз по дате. В лабе 12 заменится JOIN'ом с автором и категорией.
 */
function getPosts(): array
{
    [$visible, $params] = postVisibilitySql('p');
    $stmt = db()->prepare("SELECT p.* FROM posts p WHERE $visible ORDER BY p.created_at DESC");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Одна запись по id. Вернёт null, если такой нет (для 404 на view).
 */
function getPost(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $post = $stmt->fetch();
    return $post ?: null;
}

/**
 * Список категорий (для фильтра и для формы записи).
 */
function getCategories(): array
{
    return db()->query('SELECT id, name, slug FROM categories ORDER BY name')->fetchAll();
}

/**
 * Автор по умолчанию для новых записей (до авторизации в лабе 14).
 */
function getDefaultUserId(): ?int
{
    $id = db()->query("SELECT id FROM users ORDER BY id LIMIT 1")->fetchColumn();
    return $id === false ? null : (int) $id;
}

/**
 * Проверяет category_id из формы: пусто -> null, неизвестная категория -> false.
 *
 * @return int|null|false
 */
function parseCategoryId(mixed $raw, array $categories)
{
    $raw = trim((string) $raw);
    if ($raw === '') {
        return null;
    }
    foreach ($categories as $category) {
        if ((string) $category['id'] === $raw) {
            return (int) $category['id'];
        }
    }
    return false;
}

/**
 * Собирает WHERE и параметры из фильтров главной (лаба 12).
 * Фильтры: q — полнотекстовый поиск, category — slug категории.
 * Значения передаются только параметрами, SQL-инъекции невозможны.
 *
 * @return array{0: string, 1: array}
 */
function buildPostFilter(array $filters): array
{
    $where  = ["p.status = 'published'"];
    $params = [];

    $category = (string) ($filters['category'] ?? '');
    if ($category !== '') {
        $where[]  = 'c.slug = ?';
        $params[] = $category;
    }

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        // FULLTEXT-индекс ft_posts_search (title, content) из лабы 10
        $where[]  = 'MATCH(p.title, p.content) AGAINST (? IN NATURAL LANGUAGE MODE)';
        $params[] = $q;
    }

    return [implode(' AND ', $where), $params];
}

/**
 * Общее число записей под фильтры (для числа страниц).
 */
function countPosts(array $filters = []): int
{
    [$where, $params] = buildPostFilter($filters);

    $stmt = db()->prepare(
        "SELECT COUNT(*)
         FROM posts p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE $where"
    );
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/**
 * Записи с автором и категорией ОДНИМ SQL + пагинация LIMIT/OFFSET.
 * LEFT JOIN: запись без автора или категории не пропадает со страницы.
 */
function getPostsWithMeta(int $page, array $filters = []): array
{
    [$where, $params] = buildPostFilter($filters);

    $offset = max(0, ($page - 1) * POSTS_PER_PAGE);

    $stmt = db()->prepare(
        "SELECT p.id, p.title, p.content, p.created_at, p.user_id,
                u.username AS author_name, c.name AS category_name, c.slug AS category_slug
         FROM posts p
         LEFT JOIN users u      ON u.id = p.user_id
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE $where
         ORDER BY p.created_at DESC, p.id DESC
         LIMIT ? OFFSET ?"
    );

    // LIMIT/OFFSET должны быть целыми числами, поэтому привязываем с типом INT
    foreach ($params as $i => $value) {
        $stmt->bindValue($i + 1, $value);
    }
    $stmt->bindValue(count($params) + 1, POSTS_PER_PAGE, PDO::PARAM_INT);
    $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * «N записей в категории X» для сайдбара: один запрос с GROUP BY.
 */
function getCategoryCounts(): array
{
    $stmt = db()->query(
        "SELECT c.id, c.name, c.slug, COUNT(p.id) AS cnt
         FROM categories c
         LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
         GROUP BY c.id, c.name, c.slug
         ORDER BY c.name"
    );
    return $stmt->fetchAll();
}

/**
 * Последние комментарии для сайдбара: JOIN comments -> posts (+ автор).
 */
function getRecentComments(int $limit = 5): array
{
    [$visible, $params] = postVisibilitySql('p');
    $stmt = db()->prepare(
        "SELECT cm.id, cm.content, cm.created_at, cm.post_id,
                p.title AS post_title, u.username AS author_name
         FROM comments cm
         JOIN posts p ON p.id = cm.post_id
         LEFT JOIN users u ON u.id = cm.user_id
         WHERE $visible
         ORDER BY cm.created_at DESC, cm.id DESC
         LIMIT ?"
    );
    foreach ($params as $i => $value) {
        $stmt->bindValue($i + 1, $value, PDO::PARAM_INT);
    }
    $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Собирает строку запроса, отбрасывая пустые значения и page=1.
 * Так фильтры q и category не теряются в ссылках пагинации.
 */
function buildUrl(array $params, string $path = 'index.php'): string
{
    $clean = array_filter($params, static fn ($v) => $v !== '' && $v !== null);
    if (isset($clean['page']) && (int) $clean['page'] <= 1) {
        unset($clean['page']);
    }
    $query = http_build_query($clean, '', '&', PHP_QUERY_RFC3986);

    return $path . ($query !== '' ? '?' . $query : '');
}

/**
 * Читает id из query-строки: только целое число > 0, иначе 0.
 * "abc", "-5", "1.5", "0" и отсутствие параметра дают 0 (такой записи нет).
 */
function postIdFromQuery(): int
{
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false || $id === null ? 0 : $id;
}

/**
 * Честная страница 404: статус ставится до вывода HTML, затем exit.
 * Вызывается ДО любых изменений данных (UPDATE/DELETE) и для GET, и для POST.
 */
function abortNotFound(): never
{
    http_response_code(404);
    $pageTitle = 'Не найдено';
    require __DIR__ . '/header.php';
    echo '<main class="layout"><section><h2>Запись не найдена</h2>';
    echo '<p><a href="' . BASE_URL . 'posts/index.php">К списку записей</a></p></section></main>';
    require __DIR__ . '/footer.php';
    exit;
}
