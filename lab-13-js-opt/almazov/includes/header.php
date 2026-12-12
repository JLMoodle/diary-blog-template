<?php
/**
 * includes/header.php — шапка сайта. Перед подключением: $pageTitle, $active.
 */
$active = $active ?? '';
?><!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Мой дневник') ?></title>
  <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
</head>
<body>
  <header>
    <div>
      <h1>Мой дневник</h1>
      <p>Заметки студента ИСиТ о коде, учёбе и жизни</p>
    </div>
    <nav>
      <a href="<?= e(url('index.php')) ?>"<?= $active === 'home' ? ' aria-current="page"' : '' ?>>Главная</a>
      <a href="<?= e(url('posts/index.php')) ?>"<?= $active === 'posts' ? ' aria-current="page"' : '' ?>>Все записи</a>
      <a href="<?= e(url('posts/add.php')) ?>"<?= $active === 'add' ? ' aria-current="page"' : '' ?>>Новая запись</a>
      <a href="<?= e(url('about.php')) ?>"<?= $active === 'about' ? ' aria-current="page"' : '' ?>>О блоге</a>
    </nav>
  </header>
