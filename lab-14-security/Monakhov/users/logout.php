<?php
/**
 * users/logout.php — выход (лаба 14).
 * Меняет состояние (сессию), поэтому только POST и только с верным CSRF-токеном:
 * иначе чужая страница могла бы разлогинить пользователя картинкой.
 */

require dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Разрешён только POST.');
}

require_csrf();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: /index.php');
exit;
