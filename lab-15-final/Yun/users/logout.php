
<?php

require_once __DIR__ . '/../includes/functions.php';

// Выход разрешён только через POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);
    header('Allow: POST');
    exit('Метод не разрешён.');
}

require_csrf();

// Очищаем данные сессии
$_SESSION = [];

// Удаляем cookie сессии
if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 3600,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Завершаем сессию
session_destroy();

header('Location: ../index.php', true, 303);
exit;
