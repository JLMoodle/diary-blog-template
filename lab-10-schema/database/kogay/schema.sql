
-- ============================================================
-- Лабораторная работа №10
-- Полная схема блога: users, categories, posts, comments
-- MariaDB 10.4
-- ============================================================

CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE diary_db;

-- Пользователи блога.
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Категории уже существовали в лабораторной №9.
CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE
);

-- Добавляем недостающие поля к существующим публикациям.
ALTER TABLE posts
  ADD COLUMN IF NOT EXISTS slug VARCHAR(220) NULL,
  ADD COLUMN IF NOT EXISTS status ENUM('draft', 'published')
    NOT NULL DEFAULT 'draft',
  ADD COLUMN IF NOT EXISTS user_id INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS category_id INT UNSIGNED NULL;

-- Заполняем slug для старых публикаций, чтобы сохранить их.
UPDATE posts
SET slug = CONCAT('post-', id)
WHERE slug IS NULL OR slug = '';

ALTER TABLE posts
  MODIFY COLUMN slug VARCHAR(220) NOT NULL;

-- Комментарии к публикациям.
CREATE TABLE IF NOT EXISTS comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  content TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_comments_post_id (post_id),
  INDEX idx_comments_user_id (user_id),
  INDEX idx_comments_created_at (created_at)
);

-- Проверяем индексы и связи перед созданием.
DROP PROCEDURE IF EXISTS setup_lab10_relations;

DELIMITER //

CREATE PROCEDURE setup_lab10_relations()
BEGIN
  -- Уникальный адрес публикации.
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'posts'
      AND index_name = 'uq_posts_slug'
  ) THEN
    ALTER TABLE posts ADD UNIQUE INDEX uq_posts_slug (slug);
  END IF;

  -- Индексы публикаций.
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'posts'
      AND index_name = 'idx_posts_created_at'
  ) THEN
    ALTER TABLE posts ADD INDEX idx_posts_created_at (created_at);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'posts'
      AND index_name = 'idx_posts_user_id'
  ) THEN
    ALTER TABLE posts ADD INDEX idx_posts_user_id (user_id);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'posts'
      AND index_name = 'idx_posts_category_id'
  ) THEN
    ALTER TABLE posts ADD INDEX idx_posts_category_id (category_id);
  END IF;

  -- Полнотекстовый поиск по заголовку и содержимому.
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'posts'
      AND index_name = 'ft_posts_title_content'
  ) THEN
    ALTER TABLE posts
      ADD FULLTEXT INDEX ft_posts_title_content (title, content);
  END IF;

  -- Автор публикации: при удалении пользователя запись сохраняется.
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.table_constraints
    WHERE constraint_schema = DATABASE()
      AND table_name = 'posts'
      AND constraint_name = 'fk_posts_user'
  ) THEN
    ALTER TABLE posts
      ADD CONSTRAINT fk_posts_user
      FOREIGN KEY (user_id) REFERENCES users(id)
      ON DELETE SET NULL ON UPDATE CASCADE;
  END IF;

  -- Категория публикации: при удалении категории запись сохраняется.
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.table_constraints
    WHERE constraint_schema = DATABASE()
      AND table_name = 'posts'
      AND constraint_name = 'fk_posts_category'
  ) THEN
    ALTER TABLE posts
      ADD CONSTRAINT fk_posts_category
      FOREIGN KEY (category_id) REFERENCES categories(id)
      ON DELETE SET NULL ON UPDATE CASCADE;
  END IF;

  -- Комментарий не может существовать без публикации.
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.table_constraints
    WHERE constraint_schema = DATABASE()
      AND table_name = 'comments'
      AND constraint_name = 'fk_comments_post'
  ) THEN
    ALTER TABLE comments
      ADD CONSTRAINT fk_comments_post
      FOREIGN KEY (post_id) REFERENCES posts(id)
      ON DELETE CASCADE ON UPDATE CASCADE;
  END IF;

  -- При удалении пользователя комментарий остаётся.
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.table_constraints
    WHERE constraint_schema = DATABASE()
      AND table_name = 'comments'
      AND constraint_name = 'fk_comments_user'
  ) THEN
    ALTER TABLE comments
      ADD CONSTRAINT fk_comments_user
      FOREIGN KEY (user_id) REFERENCES users(id)
      ON DELETE SET NULL ON UPDATE CASCADE;
  END IF;
END//

DELIMITER ;

CALL setup_lab10_relations();

DROP PROCEDURE IF EXISTS setup_lab10_relations;

-- Добавляем категории, не создавая дубликаты при повторном импорте.
INSERT IGNORE INTO categories (name, slug) VALUES
  ('Учёба', 'study'),
  ('Хобби', 'hobby'),
  ('Технологии', 'tech'),
  ('Жизнь', 'life');
