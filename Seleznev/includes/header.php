<?php
/**
 * includes/header.php — шапка сайта (лаба 7).
 * Переменная $pageTitle задаётся ДО require этого файла.
 * Дополняется в лабах 9–14 (подключение стилей уже здесь).
 */
$navUser = currentUser();
?><!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Мой дневник') ?></title>
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
  <header>
    <h1>Мой дневник</h1>
    <nav>
        <a href="/index.php">Главная</a>

        <a href="/posts/index.php">Все записи</a>

        <?php if ($navUser !== null): ?>

            <?php if (in_array($navUser['role'], ['author', 'admin'], true)): ?>
                <a href="/posts/add.php">Новая запись</a>
            <?php endif; ?>

            <span>
                <?= e($navUser['username']) ?>
            </span>

            <form
                action="/users/logout.php"
                method="post"
                class="nav-logout-form"
            >
                <?= csrf_field() ?>

                <button type="submit">Выйти</button>
            </form>

        <?php else: ?>

            <a href="/users/login.php">Войти</a>

            <a href="/users/register.php">Регистрация</a>

        <?php endif; ?>
    </nav>
  </header>