<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';

const PER_PAGE = 5;

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';

    if (!is_string($sent) || !is_string($stored) || $stored === '') {
        return false;
    }

    return hash_equals($stored, $sent);
}

function require_valid_csrf_or_403(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
        http_response_code(403);
        echo 'CSRF-проверка не пройдена.';
        exit;
    }
}

function current_user_id(): ?int
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $id = (int) $_SESSION['user_id'];
    return $id > 0 ? $id : null;
}

function getCategories(): array
{
    $stmt = db()->query('SELECT id, name, slug FROM categories ORDER BY name');
    return $stmt->fetchAll();
}

function getCategoryCounts(): array
{
    $sql = "SELECT c.id, c.slug, c.name, COUNT(p.id) AS cnt
            FROM categories c
            LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
            GROUP BY c.id, c.slug, c.name
            ORDER BY c.name";

    $stmt = db()->query($sql);
    return $stmt->fetchAll();
}

function buildFinalFilterSql(string $q, string $categorySlug, array &$params): string
{
    $where = ["p.status = 'published'"];
    $params = [];

    if ($categorySlug !== '') {
        $where[] = 'c.slug = :category_slug';
        $params[':category_slug'] = $categorySlug;
    }

    if ($q !== '') {
        $where[] = 'MATCH(p.title, p.content) AGAINST(:q IN BOOLEAN MODE)';
        $booleanTerms = preg_split('/\s+/u', trim($q)) ?: [];
        $formatted = [];
        foreach ($booleanTerms as $term) {
            $clean = preg_replace('/[^\p{L}\p{N}_-]+/u', '', $term);
            if ($clean !== '') {
                $formatted[] = '+' . $clean . '*';
            }
        }
        $params[':q'] = $formatted !== [] ? implode(' ', $formatted) : $q;
    }

    return ' WHERE ' . implode(' AND ', $where);
}

function getTotalPublishedPosts(string $q = '', string $categorySlug = ''): int
{
    $params = [];
    $sql = 'SELECT COUNT(*) AS cnt
            FROM posts p
            JOIN users u ON u.id = p.user_id
            JOIN categories c ON c.id = p.category_id'
         . buildFinalFilterSql($q, $categorySlug, $params);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    return (int) ($row['cnt'] ?? 0);
}

function getPostsPage(int $page, string $q = '', string $categorySlug = ''): array
{
    $safePage = max(1, $page);
    $offset = ($safePage - 1) * PER_PAGE;
    $params = [];

    $sql = 'SELECT p.id, p.user_id, p.category_id, p.title, p.content, p.created_at,
                   u.username AS author_name, c.name AS category_name, c.slug AS category_slug
            FROM posts p
            JOIN users u ON u.id = p.user_id
            JOIN categories c ON c.id = p.category_id'
         . buildFinalFilterSql($q, $categorySlug, $params)
         . ' ORDER BY p.created_at DESC, p.id DESC
            LIMIT :limit OFFSET :offset';

    $stmt = db()->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', PER_PAGE, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function getPostWithMetaById(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT p.id, p.user_id, p.category_id, p.title, p.content, p.status, p.created_at,
                u.username AS author_name, c.name AS category_name, c.slug AS category_slug
         FROM posts p
         JOIN users u ON u.id = p.user_id
         JOIN categories c ON c.id = p.category_id
         WHERE p.id = ?
         LIMIT 1'
    );
    $stmt->execute([$id]);
    $post = $stmt->fetch();

    return $post === false ? null : $post;
}

function canModifyPost(array $post, ?int $userId): bool
{
    if ($userId === null) {
        return false;
    }

    return (int) ($post['user_id'] ?? 0) === $userId;
}

function validatePostData(string $title, string $content, int $categoryId): array
{
    $errors = [];

    if (mb_strlen($title) < 3) {
        $errors[] = 'Заголовок должен содержать минимум 3 символа.';
    }

    if (mb_strlen($content) < 20) {
        $errors[] = 'Текст записи должен содержать минимум 20 символов.';
    }

    if ($categoryId <= 0) {
        $errors[] = 'Выберите категорию записи.';
    } else {
        $stmt = db()->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
        $stmt->execute([$categoryId]);
        if ($stmt->fetch() === false) {
            $errors[] = 'Выбранная категория не существует.';
        }
    }

    return $errors;
}

function createPost(int $userId, int $categoryId, string $title, string $content): int
{
    $stmt = db()->prepare(
        "INSERT INTO posts (user_id, category_id, title, content, status, created_at)
         VALUES (?, ?, ?, ?, 'published', NOW())"
    );
    $stmt->execute([$userId, $categoryId, $title, $content]);

    return (int) db()->lastInsertId();
}

function updatePost(int $postId, int $categoryId, string $title, string $content): bool
{
    $stmt = db()->prepare(
        'UPDATE posts SET category_id = ?, title = ?, content = ? WHERE id = ?'
    );
    return $stmt->execute([$categoryId, $title, $content, $postId]);
}

function deletePost(int $postId): bool
{
    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    return $stmt->execute([$postId]);
}

function findUserByEmail(string $email): ?array
{
    $stmt = db()->prepare(
        'SELECT id, username, email, password_hash, role FROM users WHERE email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    return $user === false ? null : $user;
}

function isUserIdentityTaken(string $username, string $email): bool
{
    $stmt = db()->prepare(
        'SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1'
    );
    $stmt->execute([$username, $email]);

    return $stmt->fetch() !== false;
}

function registerUser(string $username, string $email, string $password): int
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = db()->prepare(
        "INSERT INTO users (username, email, password_hash, role)
         VALUES (?, ?, ?, 'user')"
    );
    $stmt->execute([$username, $email, $hash]);

    return (int) db()->lastInsertId();
}

function buildHomeUrl(array $overrides = []): string
{
    $query = [];
    foreach (['q', 'category', 'page'] as $key) {
        if (isset($_GET[$key]) && $_GET[$key] !== '') {
            $query[$key] = $_GET[$key];
        }
    }

    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }

    $qs = http_build_query($query);
    return 'index.php' . ($qs !== '' ? '?' . $qs : '');
}
