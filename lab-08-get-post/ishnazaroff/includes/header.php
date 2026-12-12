<?php
$pageTitle = $pageTitle ?? 'Мой дневник';
$basePath = $basePath ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= e($basePath) ?>css/style.css">
</head>
<body>
  <header>
    <h1>Мой дневник</h1>
    <nav>
      <a href="<?= e($basePath) ?>index.php">Главная</a>
      <a href="<?= e($basePath) ?>posts/add.php">Добавить запись</a>
    </nav>
  </header>
