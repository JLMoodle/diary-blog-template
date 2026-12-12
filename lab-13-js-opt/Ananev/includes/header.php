<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Мой дневник') ?> — Мой дневник</title>
  <link rel="stylesheet" href="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false) ? '../css/style.css' : 'css/style.css' ?>">
  
  <!-- Подключаем скрипт с defer -->
  <script src="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false) ? '../js/main.js' : 'js/main.js' ?>" defer></script>
</head>
<body>
  <header>
    <h1><a href="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false) ? '../index.php' : 'index.php' ?>" style="text-decoration: none; color: inherit;">Мой дневник</a></h1>
    <nav>
      <ul>
        <li><a href="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false) ? '../index.php' : 'index.php' ?>">Главная</a></li>
        <li><a href="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false) ? 'add.php' : 'posts/add.php' ?>">Добавить запись</a></li>
      </ul>
    </nav>
  </header>