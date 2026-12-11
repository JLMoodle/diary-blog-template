<?php
require __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
$_SESSION = [];
session_destroy();
setcookie(session_name(), '', time()-3600, '/');
redirectTo('../posts/index.php');
