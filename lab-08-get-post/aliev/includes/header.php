<?php
/**
 * includes/header.php — шапка сайта (лаба 7).
 * Переменная $pageTitle задаётся ДО require этого файла.
 * Дополняется в лабах 9–14 (подключение стилей уже здесь).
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
      <a href="<?= BASE_URL ?>posts/add.php">Новая запись</a>
    </nav>
  </header>