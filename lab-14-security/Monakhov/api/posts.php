<?php
/**
 * api/posts.php — JSON для живого поиска (лаба 13).
 * GET ?q=...&category=...&page=1  ->  {"total":N,"page":1,"totalPages":M,"posts":[...]}
 * Запрос к БД — тот же getPostsWithMeta() (prepared statements), вывод — только JSON.
 */

require dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$category = $_GET['category'] ?? '';
if (!is_string($category) || !array_key_exists($category, getCategories())) {
    $category = '';
}

$total      = getTotalPostsCount($q, $category);
$totalPages = max(1, (int) ceil($total / PER_PAGE));
$page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

$posts = array_map(static function (array $p): array {
    return [
        'id'             => (int) $p['id'],
        'title'          => $p['title'],
        'content'        => $p['content'],
        'date'           => $p['date'],
        'date_label'     => formatDate($p['date']),
        'category'       => $p['category'],
        'category_name'  => $p['category_name'],
        'author_name'    => $p['author_name'],
        'comments_count' => (int) $p['comments_count'],
        'can_edit'       => canModify($p['user_id'] === null ? null : (int) $p['user_id']),
    ];
}, getPostsWithMeta($page, $q, $category));

echo json_encode(
    ['total' => $total, 'page' => $page, 'totalPages' => $totalPages, 'posts' => $posts],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
