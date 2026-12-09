
-- ============================================================
-- Лабораторная работа №10
-- Проектирование нормализованной схемы базы данных блога
-- ============================================================

CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE diary_db;

-- 1. Таблица пользователей
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- UNIQUE предотвращает создание пользователей с одинаковыми
-- именами и адресами электронной почты.

-- 2. Таблица категорий
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- SET NULL сохраняет публикации при удалении категории.
-- Это позволяет не терять старые записи блога.

INSERT IGNORE INTO categories (name, slug) VALUES
('Учёба', 'study'),
('Хобби', 'hobby'),
('Технологии', 'tech'),
('Жизнь', 'life');

-- 3. Таблица публикаций
CREATE TABLE IF NOT EXISTS posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    user_id INT UNSIGNED NULL,
    category_id INT UNSIGNED NULL,
    status ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- SET NULL сохраняет публикации, даже если автора или категорию
-- удалили. Сама публикация при этом не удаляется.

-- 4. Безопасное расширение существующей таблицы posts
-- Проверяем наличие столбцов перед добавлением.

DROP PROCEDURE IF EXISTS upgrade_posts;

DELIMITER $$

CREATE PROCEDURE upgrade_posts()
BEGIN

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'posts'
          AND COLUMN_NAME = 'user_id'
    ) THEN
        ALTER TABLE posts
        ADD COLUMN user_id INT UNSIGNED NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'posts'
          AND COLUMN_NAME = 'category_id'
    ) THEN
        ALTER TABLE posts
        ADD COLUMN category_id INT UNSIGNED NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'posts'
          AND COLUMN_NAME = 'status'
    ) THEN
        ALTER TABLE posts
        ADD COLUMN status ENUM('draft', 'published')
        NOT NULL DEFAULT 'draft';
    END IF;

    -- Внешний ключ автора
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE()
          AND TABLE_NAME = 'posts'
          AND CONSTRAINT_NAME = 'fk_posts_user'
    ) THEN
        ALTER TABLE posts
        ADD CONSTRAINT fk_posts_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;

    -- Внешний ключ категории
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE()
          AND TABLE_NAME = 'posts'
          AND CONSTRAINT_NAME = 'fk_posts_category'
    ) THEN
        ALTER TABLE posts
        ADD CONSTRAINT fk_posts_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;

    -- Индекс даты публикации
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'posts'
          AND INDEX_NAME = 'idx_posts_created'
    ) THEN
        CREATE INDEX idx_posts_created ON posts(created_at);
    END IF;

    -- Индекс автора
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'posts'
          AND INDEX_NAME = 'idx_posts_user'
    ) THEN
        CREATE INDEX idx_posts_user ON posts(user_id);
    END IF;

    -- Индекс категории
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'posts'
          AND INDEX_NAME = 'idx_posts_category'
    ) THEN
        CREATE INDEX idx_posts_category ON posts(category_id);
    END IF;

    -- Полнотекстовый поиск по заголовку и содержимому
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'posts'
          AND INDEX_NAME = 'ft_posts_search'
    ) THEN
        CREATE FULLTEXT INDEX ft_posts_search
        ON posts(title, content);
    END IF;

END$$

DELIMITER ;

CALL upgrade_posts();

DROP PROCEDURE IF EXISTS upgrade_posts;

-- 5. Таблица комментариев
CREATE TABLE IF NOT EXISTS comments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_comments_post
        FOREIGN KEY (post_id) REFERENCES posts(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_comments_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,

    INDEX idx_comments_post (post_id),
    INDEX idx_comments_user (user_id),
    INDEX idx_comments_created (created_at)
) ENGINE=InnoDB;

-- CASCADE автоматически удаляет комментарии вместе с публикацией.
-- SET NULL сохраняет комментарии, если пользователь удалён.

-- ============================================================
-- Конец схемы базы данных лабораторной работы №10
-- ============================================================
