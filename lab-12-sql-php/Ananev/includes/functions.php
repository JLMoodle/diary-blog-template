<?php
session_start();
require_once __DIR__ . '/db.php';

const PER_PAGE = 5; // Количество записей на страницу

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// 1. Выборка записей с JOIN (автор + категория) и пагинацией
function getPostsWithMeta(int $page, string $q = '', string $category = ''): array {
    $offset = ($page - 1) * PER_PAGE;
    
    // Базовый запрос с JOIN
    $sql = "SELECT p.id, p.title, p.content, p.created_at, p.status,
                   u.username AS author_name, c.name AS category_name, c.id AS category_id
            FROM posts p
            JOIN users u ON u.id = p.user_id
            JOIN categories c ON c.id = p.category_id
            WHERE p.status = 'published'";
    
    $params = [];

    // Поиск через FULLTEXT (Лаба 12)
    if ($q !== '') {
        $sql .= " AND MATCH(p.title, p.content) AGAINST (? IN BOOLEAN MODE)";
        $params[] = $q . '*'; // Звездочка для поиска по началу слова
    }

    // Фильтр по категории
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

// 2. Подсчет общего количества записей (для пагинации)
function getTotalPostsCount(string $q = '', string $category = ''): int {
    $sql = "SELECT COUNT(*) FROM posts p 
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

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

// 3. Группировка (сколько записей в каждой категории)
function getCategoryCounts(): array {
    $sql = "SELECT c.id, c.name, COUNT(p.id) AS cnt
            FROM categories c
            LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
            GROUP BY c.id, c.name
            ORDER BY c.name";
    return db()->query($sql)->fetchAll();
}

// 4. Последние комментарии (подзапрос/JOIN)
function getRecentComments(): array {
    $sql = "SELECT c.content, c.created_at, p.title, u.username
            FROM comments c
            JOIN posts p ON p.id = c.post_id
            JOIN users u ON u.id = c.user_id
            ORDER BY c.created_at DESC
            LIMIT 5";
    return db()->query($sql)->fetchAll();
}