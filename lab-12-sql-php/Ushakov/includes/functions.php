<?php
require_once __DIR__ . '/db.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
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
        SELECT p.id, p.title, p.content, p.created_at,
               u.username AS author_name, c.name AS category_name, c.slug AS category_slug
        FROM posts p
        JOIN users u      ON u.id = p.user_id
        JOIN categories c ON c.id = p.category_id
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

// [Лаба 12, Шаг 1]: подсчёт общего числа опубликованных записей с учётом фильтров category и q для пагинации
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
        JOIN categories c ON c.id = p.category_id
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

// [Лаба 12, Шаг 4]: сборка ссылки пагинации и фильтров с сохранением page, q и category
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