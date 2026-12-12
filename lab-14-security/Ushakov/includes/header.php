<?php

?><!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Мой дневник') ?></title>
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<?php if (!empty($_SESSION['user_id'])): ?>
  <form action="/users/logout.php" method="post" style="display:inline;">
    <?= csrf_field() ?>
    <button type="submit">Выйти</button>
  </form>
<?php else: ?>
  <a href="/users/login.php">Вход</a>
  <a href="/users/register.php">Регистрация</a>
<?php endif; ?>
<body>
  <header>
    <h1>Мой дневник</h1>
    <nav>
      <a href="/index.php">Главная</a>
      <a href="/posts/add.php">Новая запись</a>
    </nav>
  </header>