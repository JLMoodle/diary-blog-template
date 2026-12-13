<?php
/**
 * users/logout.php — безопасный выход из аккаунта.
 */

require dirname(__DIR__) . '/includes/functions.php';

// Выход разрешён только через POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo 'Разрешён только POST.';
    exit;
}

// Проверяем CSRF-токен
require_csrf();

// Очищаем данные сессии
$_SESSION = [];

// Удаляем cookie сессии
$cookieParams = session_get_cookie_params();

setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => $cookieParams['path'],
    'domain' => $cookieParams['domain'],
    'secure' => $cookieParams['secure'],
    'httponly' => $cookieParams['httponly'],
    'samesite' => $cookieParams['samesite'] ?? 'Lax'
]);

// Уничтожаем сессию
session_destroy();

// Возвращаемся на главную
header('Location: /index.php');
exit;