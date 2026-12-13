<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';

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

function getPosts(string $q = ''): array
{
    $trimmed = trim($q);

    if ($trimmed !== '') {
        $like = '%' . $trimmed . '%';
        $stmt = db()->prepare(
            'SELECT * FROM posts
             WHERE title LIKE :q_title OR content LIKE :q_content
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute([
            ':q_title' => $like,
            ':q_content' => $like,
        ]);
        return $stmt->fetchAll();
    }

    $stmt = db()->query('SELECT * FROM posts ORDER BY created_at DESC, id DESC');
    return $stmt->fetchAll();
}

function createPost(string $title, string $content, ?int $userId = null): int
{
    $stmt = db()->prepare(
        'INSERT INTO posts (title, content, user_id, created_at)
         VALUES (:title, :content, :user_id, NOW())'
    );
    $stmt->execute([
        ':title' => $title,
        ':content' => $content,
        ':user_id' => $userId,
    ]);

    return (int) db()->lastInsertId();
}

function findUserByEmail(string $email): ?array
{
    $stmt = db()->prepare(
        'SELECT id, username, email, password_hash FROM users WHERE email = ? LIMIT 1'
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

function createUser(string $username, string $email, string $password): int
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = db()->prepare(
        'INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)'
    );
    $stmt->execute([$username, $email, $hash]);

    return (int) db()->lastInsertId();
}
