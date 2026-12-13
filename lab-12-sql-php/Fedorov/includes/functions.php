<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

const PER_PAGE = 5;

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function buildPostFilterSql(string $q, string $categorySlug, array &$params): string
{
    $where = ["p.status = 'published'"];
    $params = [];

    if ($categorySlug !== '') {
        $where[] = 'c.slug = :category_slug';
        $params[':category_slug'] = $categorySlug;
    }

    if ($q !== '') {
        $where[] = 'MATCH(p.title, p.content) AGAINST(:q IN NATURAL LANGUAGE MODE)';
        $params[':q'] = $q;
    }

    return ' WHERE ' . implode(' AND ', $where);
}

function getTotalPostsCount(string $q = '', string $categorySlug = ''): int
{
    $params = [];
    $sql = 'SELECT COUNT(*) AS cnt
            FROM posts p
            JOIN users u ON u.id = p.user_id
            JOIN categories c ON c.id = p.category_id'
         . buildPostFilterSql($q, $categorySlug, $params);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    return (int) ($row['cnt'] ?? 0);
}

function getPostsWithMeta(int $page, string $q = '', string $categorySlug = ''): array
{
    $safePage = max(1, $page);
    $offset = ($safePage - 1) * PER_PAGE;
    $params = [];

    $sql = 'SELECT p.id, p.title, p.content, p.created_at,
                   u.username AS author_name, c.name AS category_name
            FROM posts p
            JOIN users u ON u.id = p.user_id
            JOIN categories c ON c.id = p.category_id'
         . buildPostFilterSql($q, $categorySlug, $params)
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

function getRecentComments(int $limit = 5): array
{
    $safeLimit = max(1, $limit);
    $sql = 'SELECT c.body, c.created_at, p.title
            FROM comments c
            JOIN posts p ON p.id = c.post_id
            ORDER BY c.created_at DESC
            LIMIT :limit';

    $stmt = db()->prepare($sql);
    $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function buildQueryUrl(array $overrides = []): string
{
    $query = $_GET;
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
