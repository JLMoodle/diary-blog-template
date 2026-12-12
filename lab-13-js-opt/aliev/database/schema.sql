-- ============================================================
-- diary_db — полная схема блога (лабы 10 и 12): users, categories,
-- posts, comments, внешние ключи, UNIQUE, индексы, FULLTEXT.
-- Файл пере-импортируется без ошибок (IF NOT EXISTS / IGNORE).
-- ============================================================

-- Кодировка клиента задана явно: импорт работает независимо от локали терминала.
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE diary_db;

-- Авторы. email и username уникальны: по ним входят в систему,
-- дубликаты сломали бы авторизацию.
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Категории. slug уникален: по нему строятся «красивые» адреса
-- (/category/tech), в отличие от числового id.
CREATE TABLE IF NOT EXISTS categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Записи (таблица уже есть из лабы 9 — здесь она только создаётся при чистой установке).
CREATE TABLE IF NOT EXISTS posts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(200) NOT NULL,
  content    TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Связи posts -> users и posts -> categories.
-- ON DELETE SET NULL: удаление автора или категории не должно уничтожать записи,
-- они остаются «без автора / без категории». RESTRICT здесь мешал бы чистить справочники.
-- Процедура нужна, чтобы файл можно было импортировать повторно.
DROP PROCEDURE IF EXISTS add_post_links;
DELIMITER //
CREATE PROCEDURE add_post_links()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'user_id') THEN
    ALTER TABLE posts
      ADD COLUMN user_id INT UNSIGNED NULL,
      ADD COLUMN category_id INT UNSIGNED NULL,
      ADD COLUMN status ENUM('draft','published') NOT NULL DEFAULT 'published',
      ADD CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
      ADD CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
      ADD INDEX idx_posts_created (created_at),
      ADD FULLTEXT INDEX ft_posts_search (title, content);
  END IF;
END//
DELIMITER ;
CALL add_post_links();
DROP PROCEDURE add_post_links;

-- Лаба 12: составные индексы под запросы главной.
--   idx_posts_status_created      — «опубликованные, свежие сверху» (без фильтра категории)
--   idx_posts_cat_status_created  — «категория + опубликованные, свежие сверху»
-- Процедура нужна, чтобы файл можно было импортировать повторно.
DROP PROCEDURE IF EXISTS add_lab12_indexes;
DELIMITER //
CREATE PROCEDURE add_lab12_indexes()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts'
                   AND INDEX_NAME = 'idx_posts_status_created') THEN
    ALTER TABLE posts ADD INDEX idx_posts_status_created (status, created_at);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts'
                   AND INDEX_NAME = 'idx_posts_cat_status_created') THEN
    ALTER TABLE posts ADD INDEX idx_posts_cat_status_created (category_id, status, created_at);
  END IF;
END//
DELIMITER ;
CALL add_lab12_indexes();
DROP PROCEDURE add_lab12_indexes;

-- Комментарии. ON DELETE CASCADE: комментарий не может жить без записи,
-- поэтому удаляется вместе с ней. Автор комментария при удалении обнуляется.
CREATE TABLE IF NOT EXISTS comments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  content    TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_comments_post (post_id)
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (name, slug) VALUES
  ('Учёба', 'study'), ('Хобби', 'hobby'), ('Технологии', 'tech'), ('Жизнь', 'life');

INSERT IGNORE INTO users (username, email, password_hash, role) VALUES
  ('aliev', 'aliev@example.com', '$2y$10$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ012', 'admin');
