<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $sent   = (string) ($_POST['csrf_token'] ?? '');
    $stored = (string) ($_SESSION['csrf_token'] ?? '');

    return $stored !== '' && hash_equals($stored, $sent);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        echo 'CSRF-проверка не пройдена.';
        exit;
    }
}

function findUserByEmail(string $email): ?array
{
    $stmt = db()->prepare('SELECT id, username, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    return $user !== false ? $user : null;
}

function getCategories(): array
{
    return ['study', 'hobby', 'tech', 'life'];
}

function getPosts(): array
{
    $stmt = db()->query('SELECT * FROM posts ORDER BY created_at DESC');
    return $stmt->fetchAll();
}

function getPost(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $post = $stmt->fetch();

    return $post !== false ? $post : null;
}

const PER_PAGE = 5;

function getPostsWithMeta(int $page, ?string $category = null, string $q = ''): array
{
    $page   = max(1, $page);
    $offset = ($page - 1) * PER_PAGE;

    $where  = ["p.status = 'published'"];
    $params = [];

    if ($category !== null && $category !== '') {
        $where[]  = 'c.slug = ?';
        $params[] = $category;
    }

    if ($q !== '') {
        $where[]  = 'MATCH(p.title, p.content) AGAINST (? IN NATURAL LANGUAGE MODE)';
        $params[] = $q;
    }

    $sql = '
        SELECT p.id, p.user_id,p.title, p.content, p.created_at,
               u.username AS author_name, c.name AS category_name, c.slug AS category_slug
        FROM posts p
        LEFT JOIN users u      ON u.id = p.user_id
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ';

    $stmt = db()->prepare($sql);
    $idx  = 1;
    foreach ($params as $value) {
        $stmt->bindValue($idx++, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue($idx++, PER_PAGE, PDO::PARAM_INT);
    $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalPostsCount(?string $category = null, string $q = ''): int
{
    $where  = ["p.status = 'published'"];
    $params = [];

    if ($category !== null && $category !== '') {
        $where[]  = 'c.slug = ?';
        $params[] = $category;
    }

    if ($q !== '') {
        $where[]  = 'MATCH(p.title, p.content) AGAINST (? IN NATURAL LANGUAGE MODE)';
        $params[] = $q;
    }

    $sql = '
        SELECT COUNT(*)
        FROM posts p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE ' . implode(' AND ', $where);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

function getCategoryCounts(): array
{
    $sql = "
        SELECT c.id, c.name, c.slug, COUNT(p.id) AS cnt
        FROM categories c
        LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
        GROUP BY c.id, c.name, c.slug
        ORDER BY c.name
    ";

    return db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function getRecentComments(): array
{
    $sql = '
        SELECT c.content AS body, c.created_at, p.id AS post_id, p.title
        FROM comments c
        JOIN posts p ON p.id = c.post_id
        ORDER BY c.created_at DESC
        LIMIT 5
    ';

    return db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function buildPageUrl(int $page, string $q = '', ?string $category = null): string
{
    $query = ['page' => max(1, $page)];
    if ($q !== '') {
        $query['q'] = $q;
    }
    if ($category !== null && $category !== '') {
        $query['category'] = $category;
    }

    return 'index.php?' . http_build_query($query);
}
function currentUserId(): ?int
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    return (int) $_SESSION['user_id'];
}

function requireAuth(): int
{
    $userId = currentUserId();
    if ($userId === null) {
        header('Location: /users/login.php');
        exit;
    }

    return $userId;
}

function isPostOwner(array $post, int $userId): bool
{
    return isset($post['user_id']) && (int) $post['user_id'] === $userId;
}
function require_auth_csrf(): int
{
    $userId = requireAuth();
    require_csrf();

    return $userId;
}