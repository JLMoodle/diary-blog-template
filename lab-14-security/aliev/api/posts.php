<?php
/**
 * api/posts.php — JSON-API для живого поиска (лаба 13).
 * GET ?q=текст&category=slug&page=N  ->  {"posts":[...], "total":N, "page":N, "pages":N}
 * Использует те же функции и тот же FULLTEXT-поиск, что и главная страница (лаба 12).
 */

require dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$q        = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$page     = max(1, (int) ($_GET['page'] ?? 1));

// FULLTEXT не ищет слова короче 3 символов — отвечаем понятной ошибкой, а не пустым списком
if ($q !== '' && mb_strlen($q) < 3) {
    http_response_code(400);
    echo json_encode(['error' => 'Для поиска нужно минимум 3 символа.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$filters = ['q' => $q, 'category' => $category];
$total   = countPosts($filters);
$pages   = max(1, (int) ceil($total / POSTS_PER_PAGE));
$page    = min($page, $pages);

$posts = array_map(static fn (array $row): array => [
    'id'            => (int) $row['id'],
    'title'         => $row['title'],
    'excerpt'       => mb_strimwidth($row['content'], 0, 200, '…'),
    'content'       => $row['content'],
    'created_at'    => $row['created_at'],
    'category_name' => $row['category_name'] ?? 'Без категории',
    'author_name'   => $row['author_name'] ?? 'автор неизвестен',
    'can_modify'    => canModify($row),
], getPostsWithMeta($page, $filters));

echo json_encode(
    ['posts' => $posts, 'total' => $total, 'page' => $page, 'pages' => $pages],
    JSON_UNESCAPED_UNICODE
);
