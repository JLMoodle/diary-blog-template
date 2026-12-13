<?php
/**
 * router.php — маршрутизатор для встроенного сервера PHP (лаба 15).
 * Запуск:  php -S localhost:8000 -t . router.php
 * Встроенный сервер отдаёт ЛЮБОЙ файл из папки как статику, в том числе .env с паролем БД.
 * Этот скрипт закрывает служебные файлы и папки (404), остальное отдаёт как обычно.
 * На настоящем хостинге то же делается настройкой веб-сервера (см. .htaccess).
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);

$blocked = '#(^|/)\.(?!well-known)|^/(includes|database|tests)(/|$)|\.(md|sql|sh|example)$|^/router\.php$#i';

if (preg_match($blocked, $path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Not found';
    return true;
}

return false;   // всё остальное — как обычно (файлы и *.php)
