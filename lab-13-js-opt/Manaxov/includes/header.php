<?php
/**
 * includes/header.php — шапка сайта (лаба 7).
 * Переменные $pageTitle и $activePage задаются ДО require этого файла.
 */
$activePage = $activePage ?? '';
?><!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Мой дневник') ?> — Мой дневник</title>
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
  <div id="progress" class="progress" aria-hidden="true"></div>
  <header>
    <div class="brand">
      <h1>Мой дневник</h1>
      <p class="tagline">Учёба, шахматы, путешествия по Узбекистану и технологии</p>
    </div>
    <nav>
      <a href="/index.php"<?= $activePage === 'home' ? ' class="active"' : '' ?>>Главная</a>
      <a href="/posts/index.php"<?= $activePage === 'posts' ? ' class="active"' : '' ?>>Все записи</a>
      <a href="/posts/add.php"<?= $activePage === 'add' ? ' class="active"' : '' ?>>Новая запись</a>
      <a href="/about.php"<?= $activePage === 'about' ? ' class="active"' : '' ?>>О блоге</a>
    </nav>
  </header>
<?php if ($flash = popFlash()): ?>
  <p class="status flash<?= $flash['type'] === 'error' ? ' is-error' : '' ?>" role="status"><?= e($flash['message']) ?></p>
<?php endif; ?>
