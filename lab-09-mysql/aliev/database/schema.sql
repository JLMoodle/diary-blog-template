-- ============================================================
-- diary_db — схема к лабораторной №9.
-- В лабе 10 этот файл расширяется до полной схемы
-- (users, comments, FK, индексы, FULLTEXT, ENUM).
-- Файл пере-импортируемый: CREATE DATABASE / TABLE IF NOT EXISTS.
-- ============================================================

-- Кодировка клиента задана явно: импорт работает независимо от локали терминала.
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE diary_db;

CREATE TABLE IF NOT EXISTS categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS posts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(200) NOT NULL,
  content    TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO categories (name, slug) VALUES
  ('Учёба', 'study'),
  ('Хобби', 'hobby'),
  ('Технологии', 'tech'),
  ('Жизнь', 'life');

-- Мои записи (лаба 9). Добавляются только если записи с таким заголовком ещё нет,
-- поэтому файл можно импортировать повторно без дублей.
INSERT INTO posts (title, content, created_at)
SELECT t.title, t.content, t.created_at
FROM (
  SELECT 'Первый день в НИТУ МИСИС' AS title, 'Познакомился с группой 8-24 ИСиТ, узнал расписание и получил доступ к учебной платформе.' AS content, '2026-09-01 09:00:00' AS created_at
  UNION ALL SELECT 'Excel: сводные таблицы', 'Разобрался, как строить сводные таблицы и диаграммы по данным о продажах.', '2026-09-12 18:30:00'
  UNION ALL SELECT 'Выходные за городом', 'Поездка с друзьями на природу: шашлык, футбол и долгие разговоры у костра.', '2026-09-20 21:10:00'
  UNION ALL SELECT 'Настольный теннис', 'Начал ходить на секцию по настольному теннису два раза в неделю.', '2026-10-03 19:00:00'
  UNION ALL SELECT 'Первая страница на PHP', 'Запустил локальный сервер и вывел список записей блога из массива PHP.', '2026-11-15 20:15:00'
  UNION ALL SELECT 'Подготовка к зачётной неделе', 'Составил план повторения по информационным технологиям и базам данных.', '2026-12-01 22:00:00'
) AS t
WHERE NOT EXISTS (SELECT 1 FROM posts p WHERE p.title = t.title);
