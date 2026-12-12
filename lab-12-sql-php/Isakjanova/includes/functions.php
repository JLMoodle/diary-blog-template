<?php
require_once __DIR__ . '/db.php';

const POSTS_PER_PAGE = 5;

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function getPostsWithMeta(int $page, string $q = '', string $categorySlug = ''): array {
    $where = ["p.status = 'published'"];
    $params = [];

    if ($q !== '') {
        $where[] = "MATCH(p.title, p.content) AGAINST (?)";
        $params[] = $q;
    }

    if ($categorySlug !== '') {
        $where[] = "c.slug = ?";
        $params[] = $categorySlug;
    }

    $sql = "
        SELECT p.id, p.title, p.content, p.created_at,
               u.username AS author_name,
               c.name AS category_name,
               c.slug AS category_slug
        FROM posts p
        JOIN users u ON u.id = p.user_id
        JOIN categories c ON c.id = p.category_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ";

    $params[] = POSTS_PER_PAGE;
    $params[] = max(0, ($page - 1) * POSTS_PER_PAGE);

    $stmt = db()->prepare($sql);

    foreach ($params as $i => $value) {
        $stmt->bindValue(
            $i + 1,
            $value,
            is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
        );
    }

    $stmt->execute();
    return $stmt->fetchAll();
}

function getTotalPostsCount(string $q = '', string $categorySlug = ''): int {
    $where = ["p.status = 'published'"];
    $params = [];

    if ($q !== '') {
        $where[] = "MATCH(p.title, p.content) AGAINST (?)";
        $params[] = $q;
    }

    if ($categorySlug !== '') {
        $where[] = "c.slug = ?";
        $params[] = $categorySlug;
    }

    $sql = "
        SELECT COUNT(*)
        FROM posts p
        JOIN categories c ON c.id = p.category_id
        WHERE " . implode(' AND ', $where);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

function getCategoryCounts(): array {
    $stmt = db()->query("
        SELECT c.id, c.name, c.slug, COUNT(p.id) AS cnt
        FROM categories c
        LEFT JOIN posts p
            ON p.category_id = c.id
            AND p.status = 'published'
        GROUP BY c.id, c.name, c.slug
        ORDER BY c.name
    ");

    return $stmt->fetchAll();
}

function getRecentComments(int $limit = 5): array {
    $stmt = db()->prepare("
        SELECT c.content, c.created_at,
               p.title AS post_title,
               u.username AS author_name
        FROM comments c
        JOIN posts p ON p.id = c.post_id
        JOIN users u ON u.id = c.user_id
        ORDER BY c.created_at DESC
        LIMIT ?
    ");

    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function getPosts(): array {
    $stmt = db()->query("
        SELECT p.*, u.username AS author_name,
               c.name AS category_name
        FROM posts p
        JOIN users u ON u.id = p.user_id
        JOIN categories c ON c.id = p.category_id
        ORDER BY p.created_at DESC
    ");

    return $stmt->fetchAll();
}
