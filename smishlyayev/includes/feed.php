<?php
const PER_PAGE = 5;

function getCategoryCounts(): array {
    return query("SELECT c.id, c.name, COUNT(p.id) AS total
        FROM categories c LEFT JOIN posts p
          ON p.category_id = c.id AND p.status = 'published'
        GROUP BY c.id, c.name ORDER BY c.name")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
}

function getRecentComments(): array {
    return query("SELECT c.content, p.title, p.id AS post_id
        FROM comments c JOIN posts p ON p.id = c.post_id
        WHERE p.status = 'published'
        ORDER BY c.created_at DESC, c.id DESC LIMIT 5")->fetchAll();
}

function getFeed(string $q, string $category, int $requestedPage): array {
    $conditions = ["p.status = 'published'"];
    $params = [];
    if ($q !== '') {
        $conditions[] = 'MATCH(p.title, p.content) AGAINST (?)';
        $params[] = $q;
    }
    if ($category !== '') {
        $conditions[] = 'p.category_id = ?';
        $params[] = $category;
    }
    $where = implode(' AND ', $conditions);
    $total = query("SELECT COUNT(*) FROM posts p WHERE $where", $params)->fetchColumn();
    $pages = max(1, (int)ceil($total / PER_PAGE));
    $page = max(1, min($requestedPage, $pages));
    $stmt = db()->prepare("SELECT p.*, u.username AS author_name, c.name AS category_name, c.slug AS category_slug
        FROM posts p
        LEFT JOIN users u ON u.id = p.user_id
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE $where ORDER BY p.created_at DESC, p.id DESC LIMIT ? OFFSET ?");
    foreach ($params as $i => $value) {
        $stmt->bindValue($i + 1, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(count($params) + 1, PER_PAGE, PDO::PARAM_INT);
    $stmt->bindValue(count($params) + 2, ($page - 1) * PER_PAGE, PDO::PARAM_INT);
    $stmt->execute();
    return [$stmt->fetchAll(), $page, $pages];
}

function feedLink(int $page, string $q, string $category): string {
    return '?' . http_build_query(['page' => $page, 'q' => $q, 'category' => $category]);
}
