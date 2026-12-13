<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Мой дневник') ?> — Мой дневник</title>
  <link rel="stylesheet" href="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false || strpos($_SERVER['PHP_SELF'], 'users/') !== false) ? '../css/style.css' : 'css/style.css' ?>">
  <script src="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false || strpos($_SERVER['PHP_SELF'], 'users/') !== false) ? '../js/main.js' : 'js/main.js' ?>" defer></script>
</head>
<body>
  <header>
    <h1><a href="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false || strpos($_SERVER['PHP_SELF'], 'users/') !== false) ? '../index.php' : 'index.php' ?>" style="text-decoration: none; color: inherit;">Мой дневник</a></h1>
    <nav>
      <ul>
        <li><a href="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false || strpos($_SERVER['PHP_SELF'], 'users/') !== false) ? '../index.php' : 'index.php' ?>">Главная</a></li>
        <?php if (currentUser()): ?>
          <li><a href="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false || strpos($_SERVER['PHP_SELF'], 'users/') !== false) ? 'add.php' : 'posts/add.php' ?>">Добавить запись</a></li>
          <li style="color: #666;">Привет, <?= e(currentUser()['username']) ?>!</li>
          <li><a href="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false || strpos($_SERVER['PHP_SELF'], 'users/') !== false) ? '../users/logout.php' : 'users/logout.php' ?>">Выйти</a></li>
        <?php else: ?>
          <li><a href="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false || strpos($_SERVER['PHP_SELF'], 'users/') !== false) ? '../users/login.php' : 'users/login.php' ?>">Вход</a></li>
          <li><a href="<?= (strpos($_SERVER['PHP_SELF'], 'posts/') !== false || strpos($_SERVER['PHP_SELF'], 'users/') !== false) ? '../users/register.php' : 'users/register.php' ?>">Регистрация</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>