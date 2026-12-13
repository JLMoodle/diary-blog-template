<?php
/**
 * router.php — запуск для разработки:  php -S localhost:8000 -t . router.php
 * Встроенный сервер PHP отдаёт ЛЮБОЙ файл из корня, включая .env и schema.sql.
 * Этот скрипт закрывает служебные пути (в Apache то же делает .htaccess).
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);

if (preg_match('#(^|/)\.#', $path) || preg_match('#^/(includes|database|tools|tests|docs/private)(/|$)#', $path) || preg_match('#\.(sql|md|env|log|ini|json\.bak)$#i', $path)) {
    http_response_code(403);
    echo 'Доступ запрещён';
    return true;
}

return false;   // всё остальное обрабатывает встроенный сервер как обычно
