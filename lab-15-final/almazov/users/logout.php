<?php
/**
 * users/logout.php — выход. Только POST с CSRF-токеном: иначе чужая страница могла бы «выкинуть» пользователя
 * простой картинкой <img src=".../logout.php">.
 */
require __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
require_csrf();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $params['path'], 'httponly' => true, 'samesite' => 'Lax']);
}
session_destroy();

redirect('users/login.php?bye=1');
