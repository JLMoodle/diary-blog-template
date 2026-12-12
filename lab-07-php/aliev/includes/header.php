<?php
/**
 * includes/header.php — шапка сайта (лаба 7).
 * Переменная $pageTitle задаётся ДО require этого файла.
 */
?><!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Мой дневник') ?></title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <h1>Мой дневник</h1>
    <p>Учёба, технологии и жизнь студента ИСиТ</p>
    <nav>
      <a href="index.php">Главная</a>
    </nav>
  </header>
