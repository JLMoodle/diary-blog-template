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

INSERT INTO categories (name, slug) VALUES
  ('Учёба', 'study'),
  ('Хобби', 'hobby'),
  ('Технологии', 'tech'),
  ('Жизнь', 'life');

-- Пять собственных записей для демонстрации работы блога
INSERT INTO posts (title, content) VALUES
  ('Как начать дневник', 'Первая запись: зачем я веду дневник и что в нём будет.'),
  ('Мои учебные цели', 'В этой записи я рассказываю о своих целях в учёбе, планах на семестр и новых знаниях, которые хочу получить.'),
  ('Полезные привычки', 'Небольшие ежедневные привычки помогают лучше организовать время, сохранять продуктивность и находить баланс между учёбой и отдыхом.'),
  ('Мир современных технологий', 'Современные технологии развиваются очень быстро. Они помогают людям учиться, общаться, работать и находить полезную информацию.'),
  ('Планы на выходные', 'На выходных важно находить время для отдыха, любимых занятий и общения с близкими людьми.');