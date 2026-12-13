<?php

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

try {

    // Получаем параметры запроса
    $q = formValue($_GET['q'] ?? '');
    $category = formValue($_GET['category'] ?? '');
    $page = max(1, getPostId($_GET['page'] ?? 1));

    // Подсчитываем количество страниц
    $totalPosts = getTotalPostsCount($q, $category);
    $totalPages = max(1, (int) ceil($totalPosts / PER_PAGE));

    $page = min($page, $totalPages);


    // Получаем записи из базы данных
    $posts = getPostsWithMeta($page, $q, $category);

    // Определяем права текущего пользователя
    foreach ($posts as &$post) {
        $post['can_edit'] = canEditPost($post);
    }

    unset($post);

    // Формируем JSON-ответ
    echo json_encode([
        'success' => true,
        'posts' => $posts,
        'page' => $page,
        'totalPages' => $totalPages,
        'totalPosts' => $totalPosts
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

} catch (Throwable $error) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Ошибка загрузки записей'
    ], JSON_UNESCAPED_UNICODE);
}
