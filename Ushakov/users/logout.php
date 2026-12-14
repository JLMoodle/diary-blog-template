<?php

require dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Разрешён только POST.';
    exit;
}

require_auth_csrf();

$_SESSION = [];
session_destroy();

header('Location: /index.php');
exit;