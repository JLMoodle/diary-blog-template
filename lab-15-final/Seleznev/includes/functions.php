<?php

require_once __DIR__ . '/db.php';

// Запускаем сессию до любого HTML-вывода
if (session_status() === PHP_SESSION_NONE) {

    $isHttps = !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Максимальное количество публикаций на странице
const POSTS_PER_PAGE = 5;
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function getCategories(): array
{
    $stmt = db()->query(
        'SELECT id, name, slug FROM categories ORDER BY name ASC'
    );

    return $stmt->fetchAll();
}

/**
 * Получение публикаций с учётом прав текущего пользователя.
 *
 * Гость и reader видят только опубликованные записи.
 * Author видит опубликованные записи и собственные черновики.
 * Admin видит все записи.
 */
/**
 * Получение публикаций с учётом прав текущего пользователя.
 *
 * Гость и reader видят только опубликованные записи.
 * Author видит опубликованные записи и собственные черновики.
 * Admin видит все записи.
 */
function getPosts(): array
{
    $user = currentUser();

    // Администратор видит все публикации.
    if ($user !== null && $user['role'] === 'admin') {
        $stmt = db()->query(
            "SELECT *
             FROM posts
             ORDER BY created_at DESC"
        );

        return $stmt->fetchAll();
    }

    // Автор видит опубликованные записи и собственные черновики.
    if ($user !== null && $user['role'] === 'author') {
        $stmt = db()->prepare(
            "SELECT *
             FROM posts
             WHERE status = 'published' OR user_id = ?
             ORDER BY created_at DESC"
        );

        $stmt->execute([(int) $user['id']]);

        return $stmt->fetchAll();
    }

    // Гость и обычный читатель видят только опубликованные записи.
    $stmt = db()->query(
        "SELECT *
         FROM posts
         WHERE status = 'published'
         ORDER BY created_at DESC"
    );

    return $stmt->fetchAll();
}
/**
 * Получение опубликованных записей вместе с авторами и категориями.
 * Используются JOIN, FULLTEXT, LIMIT и OFFSET.
 */
function getPostsWithMeta(
    int $page,
    string $q = '',
    string $categorySlug = ''
): array {
    $perPage = POSTS_PER_PAGE;
    $offset = max(0, ($page - 1) * $perPage);

    $conditions = ["p.status = 'published'"];
    $params = [];

    // Полнотекстовый поиск
    if ($q !== '') {
        $conditions[] = 'MATCH(p.title, p.content) AGAINST (?)';
        $params[] = $q;
    }

    // Фильтрация по категории
    if ($categorySlug !== '') {
        $conditions[] = 'c.slug = ?';
        $params[] = $categorySlug;
    }

    $sql = '
        SELECT
            p.id,
            p.title,
            p.content,
            p.created_at,
            p.user_id,
            p.slug,
            u.username AS author_name,
            c.name AS category_name,

            -- Подзапрос: количество комментариев к публикации
            (
                SELECT COUNT(*)
                FROM comments cm
                WHERE cm.post_id = p.id
            ) AS comments_count

        FROM posts p

        LEFT JOIN users u
            ON u.id = p.user_id

        LEFT JOIN categories c
            ON c.id = p.category_id

        WHERE ' . implode(' AND ', $conditions) . '

        ORDER BY p.created_at DESC, p.id DESC
        LIMIT ? OFFSET ?
    ';

    $stmt = db()->prepare($sql);

    $position = 1;

    foreach ($params as $param) {
        $stmt->bindValue($position++, $param, PDO::PARAM_STR);
    }

    $stmt->bindValue($position++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($position, $offset, PDO::PARAM_INT);

    $stmt->execute();

    return $stmt->fetchAll();
}
/**
 * Подсчёт опубликованных записей с учётом поиска и категории.
 */
function getTotalPostsCount(
    string $q = '',
    string $categorySlug = ''
): int {
    $conditions = ["p.status = 'published'"];
    $params = [];

    if ($q !== '') {
        $conditions[] = 'MATCH(p.title, p.content) AGAINST (?)';
        $params[] = $q;
    }

    if ($categorySlug !== '') {
        $conditions[] = 'c.slug = ?';
        $params[] = $categorySlug;
    }

    $sql = '
        SELECT COUNT(*)
        FROM posts p
        LEFT JOIN categories c
            ON c.id = p.category_id
        WHERE ' . implode(' AND ', $conditions);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}
/**
 * Подсчёт количества опубликованных записей в каждой категории.
 */
function getCategoryCounts(): array
{
    $stmt = db()->query(
        "SELECT
            c.id,
            c.name,
            c.slug,
            COUNT(p.id) AS cnt
         FROM categories c

         LEFT JOIN posts p
            ON p.category_id = c.id
            AND p.status = 'published'

         GROUP BY c.id, c.name, c.slug
         ORDER BY c.name"
    );

    return $stmt->fetchAll();
}
/**
 * Получение последних комментариев.
 */
function getRecentComments(int $limit = 5): array
{
    $limit = max(1, min(5, $limit));

    $stmt = db()->prepare(
        "SELECT
            c.content,
            c.created_at,
            p.title AS post_title

        FROM comments c

        JOIN posts p
            ON p.id = c.post_id
        WHERE p.status = 'published'

        ORDER BY c.created_at DESC
        LIMIT ?"
    );

    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}
/**
 * Получение одной публикации по ID.
 */
function getPost(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT * FROM posts WHERE id = ? LIMIT 1'
    );

    $stmt->execute([$id]);

    $post = $stmt->fetch();

    return $post ?: null;
}
/**
 * Получение публикации с учётом прав просмотра.
 *
 * Опубликованные записи доступны всем.
 * Черновики доступны только автору и администратору.
 */
function getVisiblePost(int $id): ?array
{
    $post = getPost($id);

    if ($post === null) {
        return null;
    }

    // Опубликованную запись может читать любой посетитель.
    if ($post['status'] === 'published') {
        return $post;
    }

    $user = currentUser();

    if ($user === null) {
        return null;
    }

    // Администратор видит все черновики.
    if ($user['role'] === 'admin') {
        return $post;
    }

    // Автор видит только собственные черновики.
    if (
        $user['role'] === 'author' &&
        $post['user_id'] !== null &&
        (int) $post['user_id'] === (int) $user['id']
    ) {
        return $post;
    }

    return null;
}
/**
 * Преобразование заголовка в URL-адрес.
 */
function slugify(string $text): string
{
    $translit = [
        'а' => 'a', 'б' => 'b', 'в' => 'v',
        'г' => 'g', 'д' => 'd', 'е' => 'e',
        'ё' => 'yo', 'ж' => 'zh', 'з' => 'z',
        'и' => 'i', 'й' => 'y', 'к' => 'k',
        'л' => 'l', 'м' => 'm', 'н' => 'n',
        'о' => 'o', 'п' => 'p', 'р' => 'r',
        'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'kh', 'ц' => 'ts',
        'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch',
        'ъ' => '', 'ы' => 'y', 'ь' => '',
        'э' => 'e', 'ю' => 'yu', 'я' => 'ya'
    ];

    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = strtr($text, $translit);

    $slug = preg_replace('/[^a-z0-9]+/', '-', $text);
    $slug = trim($slug ?? '', '-');

    return $slug !== '' ? substr($slug, 0, 170) : 'post';
}
/**
 * Создание уникального slug с проверкой базы данных.
 */
function generateUniqueSlug(string $title, ?int $excludeId = null): string
{
    $baseSlug = slugify($title);
    $slug = $baseSlug;
    $counter = 2;

    while (true) {
        $sql = 'SELECT 1 FROM posts WHERE slug = ?';
        $params = [$slug];

        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }

        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        if (!$stmt->fetchColumn()) {
            return $slug;
        }

        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }
}
/**
 * Создание CSRF-токена.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


/**
 * Создание скрытого поля CSRF для HTML-форм.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' 
        . e(csrf_token()) . '">';
}


/**
 * Проверка CSRF-токена.
 */
function verify_csrf(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';

    return is_string($sent)
        && is_string($stored)
        && $stored !== ''
        && hash_equals($stored, $sent);
}


/**
 * Прерывание запроса при неудачной CSRF-проверке.
 */
function require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
        http_response_code(403);
        echo 'CSRF-проверка не пройдена.';
        exit;
    }
}
/**
 * Поиск пользователя по электронной почте.
 */
function findUserByEmail(string $email): ?array
{
    $stmt = db()->prepare(
        'SELECT id, username, email, password_hash
         FROM users
         WHERE email = ?
         LIMIT 1'
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();

    return $user ?: null;
}


/**
 * Поиск пользователя по логину.
 */
function findUserByUsername(string $username): ?array
{
    $stmt = db()->prepare(
        'SELECT id, username
         FROM users
         WHERE username = ?
         LIMIT 1'
    );

    $stmt->execute([$username]);

    $user = $stmt->fetch();

    return $user ?: null;
}


/**
 * Проверка авторизации пользователя.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id'])
        && (int) $_SESSION['user_id'] > 0;
}


/**
 * Получение ID авторизованного пользователя.
 */
function currentUserId(): ?int
{
    return isLoggedIn()
        ? (int) $_SESSION['user_id']
        : null;
}
/**
 * Получение актуальных данных текущего пользователя из БД.
 */
function currentUser(): ?array
{
    $userId = currentUserId();

    if ($userId === null) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, username, role
         FROM users
         WHERE id = ?
         LIMIT 1'
    );

    $stmt->execute([$userId]);

    $user = $stmt->fetch();

    return $user ?: null;
}


/**
 * Проверка права управлять конкретной публикацией.
 *
 * Admin может управлять любой записью.
 * Author может управлять только собственными записями.
 */
function canManagePost(array $post, ?array $user): bool
{
    if ($user === null) {
        return false;
    }

    if ($user['role'] === 'admin') {
        return true;
    }

    return $user['role'] === 'author'
        && $post['user_id'] !== null
        && (int) $post['user_id'] === (int) $user['id'];
}


/**
 * Доступ к созданию публикаций только для авторов и администраторов.
 */
function require_author(): void
{
    require_login();

    $user = currentUser();

    if (
        $user === null ||
        !in_array($user['role'], ['author', 'admin'], true)
    ) {
        http_response_code(403);
        echo 'У вас нет прав для создания публикаций.';
        exit;
    }
}


/**
 * Проверка права редактировать или удалять публикацию.
 */
function require_post_manager(array $post): void
{
    $user = currentUser();

    if (!canManagePost($post, $user)) {
        http_response_code(403);
        echo 'У вас нет прав для изменения этой публикации.';
        exit;
    }
}

/**
 * Требование авторизации.
 */
function require_login(): void
{
    if (!isLoggedIn()) {
        header('Location: /users/login.php');
        exit;
    }
}