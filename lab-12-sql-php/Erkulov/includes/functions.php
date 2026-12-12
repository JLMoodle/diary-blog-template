<?php
require_once __DIR__ . '/db.php';

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// 1. Записи с автором и категорией (JOIN) + пагинация + фильтр по категории
function getPostsWithMeta(int $page, int $perPage = 5, string $q = '', string $category = ''): array {
    $offset = ($page - 1) * $perPage;
    
    $sql = "SELECT p.id, p.title, p.content, p.created_at,
                   u.username AS author_name, c.name AS category_name
            FROM posts p
            JOIN users u ON u.id = p.user_id
            JOIN categories c ON c.id = p.category_id
            WHERE p.status = 'published'";

    $params = [];
    if ($q !== '') {
        $sql .= " AND MATCH(p.title, p.content) AGAINST (? IN BOOLEAN MODE)";
        $params[] = $q;
    }
    if ($category !== '') {
        $sql .= " AND c.slug = ?";
        $params[] = $category;
    }

    $sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    
    $stmt = db()->prepare($sql);
    
    $paramIndex = 1;
    if ($q !== '') {
        $stmt->bindValue($paramIndex++, $q, PDO::PARAM_STR);
    }
    if ($category !== '') {
        $stmt->bindValue($paramIndex++, $category, PDO::PARAM_STR);
    }
    $stmt->bindValue($paramIndex++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($paramIndex++, $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    return $stmt->fetchAll();
}

// 2. Общее количество записей (для пагинации) с учётом фильтров
function getTotalPostsCount(string $q = '', string $category = ''): int {
    $sql = "SELECT COUNT(*) FROM posts p JOIN categories c ON c.id = p.category_id WHERE p.status = 'published'";
    $params = [];
    if ($q !== '') {
        $sql .= " AND MATCH(p.title, p.content) AGAINST (? IN BOOLEAN MODE)";
        $params[] = $q;
    }
    if ($category !== '') {
        $sql .= " AND c.slug = ?";
        $params[] = $category;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

// 3. Счётчики категорий (LEFT JOIN + GROUP BY)
function getCategoryCounts(): array {
    $sql = "SELECT c.name, c.slug, COUNT(p.id) AS cnt
            FROM categories c
            LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
            GROUP BY c.id, c.name, c.slug
            ORDER BY c.name";
    return db()->query($sql)->fetchAll();
}

// 4. Свежие комментарии (JOIN)
function getRecentComments(): array {
    $sql = "SELECT c.content, c.created_at, p.title
            FROM comments c
            JOIN posts p ON p.id = c.post_id
            ORDER BY c.created_at DESC
            LIMIT 5";
    return db()->query($sql)->fetchAll();
}