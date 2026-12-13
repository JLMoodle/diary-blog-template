<?php
$basePath = $basePath ?? '';
$assetPrefix = $basePath === '' ? '' : rtrim($basePath, '/') . '/';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Мой дневник') ?></title>
  <link rel="stylesheet" href="<?= e($assetPrefix) ?>css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <h1 class="site-title">Мой дневник</h1>
      <nav class="site-nav" aria-label="Основная навигация">
        <a href="<?= e($assetPrefix) ?>index.php">Главная</a>
        <a href="<?= e($assetPrefix) ?>posts/add.php">Добавить запись</a>
      </nav>
    </div>
  </header>
