
-- Лабораторная работа №9
-- База данных личного блога

CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE diary_db;

-- Таблица категорий
CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE
);

-- Таблица записей
CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  content TEXT NOT NULL,
  category VARCHAR(100) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Добавление категорий
INSERT IGNORE INTO categories (name, slug) VALUES
  ('Учёба', 'study'),
  ('Хобби', 'hobby'),
  ('Технологии', 'technology'),
  ('Личная жизнь', 'life');

-- Добавление записей блога
INSERT INTO posts (title, content, category, created_at) VALUES
(
  'Мой путь в информационных технологиях',
  'Обучение по специальности ИСиТ открыло для меня много нового. Я постепенно знакомлюсь с программированием, базами данных и разработкой информационных систем.',
  'study',
  '2026-11-10 10:00:00'
),
(
  'Первые шаги в JavaScript',
  'Сегодня я начала изучать JavaScript. Сначала работа с переменными и функциями кажется непривычной, но с каждой практической работой становится понятнее.',
  'technology',
  '2026-11-15 10:00:00'
),
(
  'Как я организую учебное время',
  'Чтобы успевать выполнять лабораторные и самостоятельные работы, я стараюсь заранее распределять задачи и не откладывать всё на последний день.',
  'life',
  '2026-11-12 10:00:00'
),
(
  'Зачем студенту GitHub',
  'GitHub помогает хранить проекты, отслеживать изменения в коде и работать над заданиями. Во время лабораторных работ я постепенно учусь пользоваться Git и GitHub.',
  'study',
  '2026-11-17 10:00:00'
),
(
  'Технологии и свободное время',
  'Мне интересно узнавать о новых технологиях, программах и возможностях искусственного интеллекта. Даже в свободное время можно найти что-нибудь полезное для развития.',
  'hobby',
  '2026-11-08 10:00:00'
);
