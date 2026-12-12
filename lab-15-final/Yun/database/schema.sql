
-- Лабораторная работа №10
-- Проектирование схемы базы данных блога
-- Юн Дарья

CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE diary_db;

-- =========================================
-- 1. Таблица пользователей
-- =========================================

-- UNIQUE предотвращает повторение логинов и email.
-- Пароли должны храниться в виде хеша.

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- =========================================
-- 2. Таблица категорий
-- =========================================

-- Каждая категория имеет уникальный идентификатор.
-- Slug используется для удобных адресов страниц.

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories (name, slug) VALUES
  ('Учёба', 'study'),
  ('Хобби', 'hobby'),
  ('Технологии', 'technology'),
  ('Личная жизнь', 'life');


-- =========================================
-- 3. Таблица записей
-- =========================================

-- Сохраняем структуру предыдущей лабораторной.
-- Старое поле category оставляем для совместимости.

CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  content TEXT NOT NULL,
  category VARCHAR(100) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Расширяем существующую таблицу.

ALTER TABLE posts
  ADD COLUMN IF NOT EXISTS user_id INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS category_id INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS slug VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS status
    ENUM('draft', 'published') NOT NULL DEFAULT 'published';

-- Создаём уникальные slug для существующих записей.

UPDATE posts
SET slug = CONCAT('post-', id)
WHERE slug IS NULL OR slug = '';

-- Переносим существующие категории в новые связи.

UPDATE posts AS p
JOIN categories AS c ON p.category = c.slug
SET p.category_id = c.id
WHERE p.category_id IS NULL;

-- Индексы ускоряют сортировку, поиск и соединение таблиц.

ALTER TABLE posts
  ADD UNIQUE INDEX IF NOT EXISTS uq_posts_slug (slug),
  ADD INDEX IF NOT EXISTS idx_posts_created (created_at),
  ADD INDEX IF NOT EXISTS idx_posts_user (user_id),
  ADD INDEX IF NOT EXISTS idx_posts_category (category_id),
  ADD FULLTEXT INDEX IF NOT EXISTS ft_posts_search (title, content);

-- SET NULL сохраняет записи при удалении автора
-- или категории.
-- CASCADE при обновлении сохраняет корректность связей.

ALTER TABLE posts
  ADD CONSTRAINT fk_posts_user
    FOREIGN KEY IF NOT EXISTS (user_id)
    REFERENCES users(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE;

ALTER TABLE posts
  ADD CONSTRAINT fk_posts_category
    FOREIGN KEY IF NOT EXISTS (category_id)
    REFERENCES categories(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE;


-- =========================================
-- 4. Таблица комментариев
-- =========================================

-- При удалении записи её комментарии удаляются.
-- При удалении пользователя комментарии сохраняются.

CREATE TABLE IF NOT EXISTS comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  content TEXT NOT NULL,
  status ENUM('pending', 'approved', 'rejected')
    NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  INDEX idx_comments_post (post_id),
  INDEX idx_comments_user (user_id),

  CONSTRAINT fk_comments_post
    FOREIGN KEY (post_id)
    REFERENCES posts(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

  CONSTRAINT fk_comments_user
    FOREIGN KEY (user_id)
    REFERENCES users(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;



-- =========================================
-- 5. Демонстрационные записи блога
-- =========================================

INSERT IGNORE INTO posts
(title, content, category, category_id, slug, status, created_at)
VALUES

(
  'Мой путь в информационных технологиях',
  'Обучение по специальности ИСиТ открыло для меня много нового. Я постепенно знакомлюсь с программированием, базами данных и разработкой информационных систем.',
  'study',
  (SELECT id FROM categories WHERE slug = 'study'),
  'post-1',
  'published',
  '2026-11-10 10:00:00'
),

(
  'Первые шаги в JavaScript',
  'Сегодня я начала изучать JavaScript. С каждой практической работой программирование становится понятнее.',
  'technology',
  (SELECT id FROM categories WHERE slug = 'technology'),
  'post-2',
  'published',
  '2026-11-15 10:00:00'
),

(
  'Как я организую учебное время',
  'Чтобы успевать выполнять лабораторные работы, я стараюсь заранее распределять задачи.',
  'life',
  (SELECT id FROM categories WHERE slug = 'life'),
  'post-3',
  'published',
  '2026-11-12 10:00:00'
),

(
  'Зачем студенту GitHub',
  'GitHub помогает хранить проекты, отслеживать изменения в коде и работать над заданиями.',
  'study',
  (SELECT id FROM categories WHERE slug = 'study'),
  'post-4',
  'published',
  '2026-11-17 10:00:00'
),

(
  'Технологии и свободное время',
  'В свободное время мне интересно изучать новые технологии и развивать свои навыки.',
  'hobby',
  (SELECT id FROM categories WHERE slug = 'hobby'),
  'post-5',
  'published',
  '2026-11-08 10:00:00'
),

(
  'Подключение MySQL к блогу',
  'Сегодня я научилась подключать базу данных MySQL к своему блогу с помощью PDO.',
  'technology',
  (SELECT id FROM categories WHERE slug = 'technology'),
  'post-6',
  'published',
  '2026-12-10 14:05:33'
);
