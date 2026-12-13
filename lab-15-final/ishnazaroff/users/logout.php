<?php
/**
 * users/logout.php — выход (лаба 14).
 * Изменение состояния (сессии) идёт только через POST с CSRF-токеном.
 */

require dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Разрешён только POST.';
    exit;
}

if (!verify_csrf()) {
    http_response_code(403);
    echo 'CSRF-проверка не пройдена.';
    exit;
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}

session_destroy();

header('Location: ../index.php');
exit;
