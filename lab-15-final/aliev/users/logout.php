<?php
/**
 * users/logout.php — выход (лаба 14). Только POST с CSRF-токеном:
 * иначе чужая страница могла бы разлогинить пользователя картинкой <img src=".../logout.php">.
 */

require dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo 'Выход выполняется кнопкой «Выйти».';
    exit;
}

require_csrf();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

header('Location: ' . BASE_URL . 'index.php');
exit;
