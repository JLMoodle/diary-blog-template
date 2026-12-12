<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

const PER_PAGE = 5;

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function buildPostsWhere(?string $categorySlug, ?string $q, array &$params): string {
    $where = ["p.status = 'published'"];
    $params = [];

    if ($categorySlug !== null && $categorySlug !== '') {
        $where[] = 'c.slug = ?';
        $params[] = $categorySlug;
    }

    if ($q !== null && trim($q) !== '') {
        $where[] = 'MATCH(p.title, p.content) AGAINST (? IN NATURAL LANGUAGE MODE)';
        $params[] = trim($q);
    }

    return implode(' AND ', $where);
}

function getTotalPostsCount(?string $categorySlug = null, ?string $q = null): int {
    $params = [];
    $whereSql = buildPostsWhere($categorySlug, $q, $params);
    $sql = "SELECT COUNT(*) AS cnt
            FROM posts p
            JOIN users u ON u.id = p.user_id
            JOIN categories c ON c.id = p.category_id
            WHERE {$whereSql}";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function getPostsWithMeta(int $page = 1, int $perPage = PER_PAGE, ?string $categorySlug = null, ?string $q = null): array {
    $page = max(1, $page);
    $perPage = max(1, $perPage);
    $offset = ($page - 1) * $perPage;

    $params = [];
    $whereSql = buildPostsWhere($categorySlug, $q, $params);

    $sql = "SELECT p.id, p.title, p.content, p.created_at,
                   u.username AS author_name, c.name AS category_name, c.slug AS category_slug
            FROM posts p
            JOIN users u ON u.id = p.user_id
            JOIN categories c ON c.id = p.category_id
            WHERE {$whereSql}
            ORDER BY p.created_at DESC, p.id DESC
            LIMIT ? OFFSET ?";

    $stmt = db()->prepare($sql);
    $idx = 1;
    foreach ($params as $val) {
        $stmt->bindValue($idx++, $val, PDO::PARAM_STR);
    }
    $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($idx++, $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function getCategoryCounts(): array {
    $sql = "SELECT c.id, c.name, c.slug, COUNT(p.id) AS cnt
            FROM categories c
            LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
            GROUP BY c.id, c.name, c.slug
            ORDER BY c.name";
    return db()->query($sql)->fetchAll();
}

function getRecentComments(int $limit = 5): array {
    $limit = max(1, $limit);
    $sql = "SELECT c.id, c.body AS content, c.created_at, p.title AS post_title
            FROM comments c
            JOIN posts p ON p.id = c.post_id
            WHERE p.id IN (
                SELECT id FROM posts WHERE status = 'published'
            )
            ORDER BY c.created_at DESC, c.id DESC
            LIMIT ?";
    $stmt = db()->prepare($sql);
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function buildPageUrl(int $page, ?string $categorySlug = null, ?string $q = null): string {
    $query = ['page' => max(1, $page)];
    if ($categorySlug !== null && $categorySlug !== '') {
        $query['category'] = $categorySlug;
    }
    if ($q !== null && trim($q) !== '') {
        $query['q'] = trim($q);
    }
    return 'index.php?' . http_build_query($query);
}
