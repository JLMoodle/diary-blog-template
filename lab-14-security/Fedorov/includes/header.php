<?php
$basePath = $basePath ?? '';
$prefix = $basePath === '' ? '' : rtrim($basePath, '/') . '/';
$loggedInUserId = current_user_id();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Мой дневник') ?></title>
  <link rel="stylesheet" href="<?= e($prefix) ?>css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <h1 class="site-title">Мой дневник</h1>
      <nav class="site-nav" aria-label="Основная навигация">
        <a href="<?= e($prefix) ?>index.php">Главная</a>
        <?php if ($loggedInUserId !== null): ?>
          <span class="nav-user">ID: <?= $loggedInUserId ?></span>
          <a href="<?= e($prefix) ?>users/logout.php">Выйти</a>
        <?php else: ?>
          <a href="<?= e($prefix) ?>users/login.php">Войти</a>
          <a href="<?= e($prefix) ?>users/register.php">Регистрация</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>
