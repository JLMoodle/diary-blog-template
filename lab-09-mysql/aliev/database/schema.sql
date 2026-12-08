-- ============================================================
-- diary_db — схема к лабораторной №9.
-- В лабе 10 этот файл расширяется до полной схемы
-- (users, comments, FK, индексы, FULLTEXT, ENUM).
-- Файл пере-импортируемый: CREATE DATABASE / TABLE IF NOT EXISTS.
-- ============================================================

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

-- Мои записи (лаба 9)
INSERT INTO posts (title, content, created_at) VALUES
  ('Первый день в НИТУ МИСИС', 'Познакомился с группой 8-24 ИСиТ, узнал расписание и получил доступ к учебной платформе.', '2026-09-01 09:00:00'),
  ('Excel: сводные таблицы', 'Разобрался, как строить сводные таблицы и диаграммы по данным о продажах.', '2026-09-12 18:30:00'),
  ('Выходные за городом', 'Поездка с друзьями на природу: шашлык, футбол и долгие разговоры у костра.', '2026-09-20 21:10:00'),
  ('Настольный теннис', 'Начал ходить на секцию по настольному теннису два раза в неделю.', '2026-10-03 19:00:00'),
  ('Первая страница на PHP', 'Запустил локальный сервер и вывел список записей блога из массива PHP.', '2026-11-15 20:15:00'),
  ('Подготовка к зачётной неделе', 'Составил план повторения по информационным технологиям и базам данных.', '2026-12-01 22:00:00');
