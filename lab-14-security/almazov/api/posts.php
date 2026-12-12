<?php
/**
 * api/posts.php — JSON-выдача записей для «живого поиска» (лаба 13).
 * Параметры те же, что у главной: q, category, page. Только GET.
 */
require __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Метод не поддерживается'], JSON_UNESCAPED_UNICODE);
    exit;
}

$filters = readFilters($_GET);
$total   = getTotalPostsCount($filters);
$pages   = max(1, (int) ceil($total / PER_PAGE));
$page    = min($filters['page'], $pages);

$posts = array_map(static function (array $post): array {
    return [
        'id'            => (int) $post['id'],
        'title'         => $post['title'],
        'excerpt'       => mb_strimwidth($post['content'], 0, 220, '…'),
        'content'       => $post['content'],
        'date'          => $post['created_at'],
        'date_label'    => formatDate($post['created_at']),
        'author'        => $post['author_name'] ?? 'автор удалён',
        'category'      => $post['category_name'] ?? 'Без категории',
        'cover'         => url('img/cat-' . ($post['category_slug'] ?? 'none') . '.svg'),
        'view_url'      => url('posts/view.php?id=' . (int) $post['id']),
        'edit_url'      => url('posts/edit.php?id=' . (int) $post['id']),
        'delete_url'    => url('posts/delete.php?id=' . (int) $post['id']),
    ];
}, getPostsWithMeta($filters, $page));

echo json_encode(['total' => $total, 'page' => $page, 'pages' => $pages, 'posts' => $posts],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
