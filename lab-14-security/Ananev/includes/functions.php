<?php
session_start();
require_once __DIR__ . '/db.php';

const PER_PAGE = 5;

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// --- CSRF ---
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): void {
    echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool {
    $sent   = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';
    return $stored !== '' && hash_equals($stored, $sent);
}

// --- АВТОРИЗАЦИЯ ---
function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = db()->prepare('SELECT id, username, email FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

// --- ОСТАЛЬНЫЕ ФУНКЦИИ ---
function getCategories(): array {
    $stmt = db()->query('SELECT * FROM categories ORDER BY name ASC');
    return $stmt->fetchAll();
}

function getPostsWithMeta(int $page, string $q = '', string $category = ''): array {
    $offset = ($page - 1) * PER_PAGE;
    $sql = "SELECT p.id, p.title, p.content, p.created_at, p.status,
                   u.username AS author_name, c.name AS category_name, c.id AS category_id
            FROM posts p
            JOIN users u ON u.id = p.user_id
            JOIN categories c ON c.id = p.category_id
            WHERE p.status = 'published'";
    $params = [];

    if ($q !== '') {
        $sql .= " AND MATCH(p.title, p.content) AGAINST (? IN BOOLEAN MODE)";
        $params[] = $q . '*';
    }
    if ($category !== '') {
        $sql .= " AND c.id = ?";
        $params[] = (int)$category;
    }

    $sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    $params[] = PER_PAGE;
    $params[] = $offset;

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getTotalPostsCount(string $q = '', string $category = ''): int {
    $sql = "SELECT COUNT(*) FROM posts p JOIN categories c ON c.id = p.category_id WHERE p.status = 'published'";
    $params = [];
    if ($q !== '') {
        $sql .= " AND MATCH(p.title, p.content) AGAINST (? IN BOOLEAN MODE)";
        $params[] = $q . '*';
    }
    if ($category !== '') {
        $sql .= " AND c.id = ?";
        $params[] = (int)$category;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function getCategoryCounts(): array {
    $sql = "SELECT c.id, c.name, COUNT(p.id) AS cnt
            FROM categories c
            LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
            GROUP BY c.id, c.name
            ORDER BY c.name";
    return db()->query($sql)->fetchAll();
}

function getRecentComments(): array {
    $sql = "SELECT c.content, c.created_at, p.title, u.username
            FROM comments c
            JOIN posts p ON p.id = c.post_id
            JOIN users u ON u.id = c.user_id
            ORDER BY c.created_at DESC
            LIMIT 5";
    return db()->query($sql)->fetchAll();
}