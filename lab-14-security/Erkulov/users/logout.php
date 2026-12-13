<?php
require __DIR__ . '/../includes/functions.php';

// Выход только через POST с CSRF-токеном.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $_SESSION = [];
    session_destroy();
}

header('Location: ../index.php');
exit;
