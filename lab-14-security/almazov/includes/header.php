<?php
/**
 * includes/header.php — шапка сайта. Перед подключением: $pageTitle, $active.
 * Блок пользователя: имя + выход (POST с CSRF-токеном) или ссылки «Войти / Регистрация».
 */
$active = $active ?? '';
$user   = currentUser();
?><!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Мой дневник') ?></title>
  <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
</head>
<body data-api="<?= e(url('api/posts.php')) ?>">
  <header>
    <div>
      <h1>Мой дневник</h1>
      <p>Заметки студента ИСиТ о коде, учёбе и жизни</p>
    </div>
    <nav>
      <a href="<?= e(url('index.php')) ?>"<?= $active === 'home' ? ' aria-current="page"' : '' ?>>Главная</a>
      <a href="<?= e(url('posts/index.php')) ?>"<?= $active === 'posts' ? ' aria-current="page"' : '' ?>>Все записи</a>
      <?php if ($user): ?>
        <a href="<?= e(url('posts/add.php')) ?>"<?= $active === 'add' ? ' aria-current="page"' : '' ?>>Новая запись</a>
      <?php endif; ?>
      <a href="<?= e(url('about.php')) ?>"<?= $active === 'about' ? ' aria-current="page"' : '' ?>>О блоге</a>
      <?php if ($user): ?>
        <span class="user-box">
          <span><?= e($user['username']) ?><?= $user['role'] === 'admin' ? ' (админ)' : '' ?></span>
          <form action="<?= e(url('users/logout.php')) ?>" method="post">
            <?php csrf_field(); ?>
            <button type="submit">Выйти</button>
          </form>
        </span>
      <?php else: ?>
        <a href="<?= e(url('users/login.php')) ?>"<?= $active === 'login' ? ' aria-current="page"' : '' ?>>Войти</a>
        <a href="<?= e(url('users/register.php')) ?>"<?= $active === 'register' ? ' aria-current="page"' : '' ?>>Регистрация</a>
      <?php endif; ?>
    </nav>
  </header>
