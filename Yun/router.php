<?php

$path = rawurldecode(
    explode('?', $_SERVER['REQUEST_URI'], 2)[0]
);

// Список страниц и ресурсов, доступных через браузер.
$publicPaths = [
    '/',
    '/index.php',
    '/about.php',
    '/api/posts.php',
    '/css/style.css',
    '/js/main.js',
    '/img/cover.svg',
    '/posts/index.php',
    '/posts/view.php',
    '/posts/add.php',
    '/posts/edit.php',
    '/posts/delete.php',
    '/users/login.php',
    '/users/register.php',
    '/users/logout.php',
];

// Запрещаем прямой доступ к остальным файлам.
if (!in_array($path, $publicPaths, true)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Страница не найдена';
    exit;
}

return false;
