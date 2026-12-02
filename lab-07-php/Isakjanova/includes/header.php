
<?php
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Мой дневник') ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="site-header">
    <div class="container">
        <h1>Мой личный дневник</h1>
        <p>Мои мысли, события и впечатления</p>
    </div>
</header>

<nav class="main-nav">
    <div class="container">
        <a href="index.php">Главная</a>
    </div>
</nav>
