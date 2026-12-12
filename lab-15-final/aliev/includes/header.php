<?php
/**
 * includes/header.php — шапка сайта (лабы 7–15).
 * Переменная $pageTitle задаётся ДО require этого файла.
 */
?><!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Дневник студента ИСиТ') ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
</head>
<body>
  <header>
    <h1>Дневник студента ИСиТ</h1>
    <nav>
      <a href="<?= BASE_URL ?>index.php">Главная</a>
      <a href="<?= BASE_URL ?>posts/index.php">Записи</a>
      <?php if (isLoggedIn()): ?>
        <a href="<?= BASE_URL ?>posts/add.php">Новая запись</a>
        <span class="nav-user"><?= e(currentUser()['username']) ?></span>
        <form action="<?= BASE_URL ?>users/logout.php" method="post" class="nav-form">
          <?= csrf_field() ?>
          <button type="submit" class="link-btn">Выйти</button>
        </form>
      <?php else: ?>
        <a href="<?= BASE_URL ?>users/login.php">Вход</a>
        <a href="<?= BASE_URL ?>users/register.php">Регистрация</a>
      <?php endif; ?>
    </nav>
  </header>