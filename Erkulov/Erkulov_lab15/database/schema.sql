-- ============================================================
-- diary_db — схема для лабораторной №10.
-- Таблицы: users, categories, posts, comments.
-- Связи, индексы, ограничения.
-- ============================================================

CREATE DATABASE IF NOT EXISTS diary_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE diary_db;

-- ---------- 1. Пользователи ----------
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'author', 'reader') NOT NULL DEFAULT 'reader',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
-- Комментарий: email и username — UNIQUE, чтобы не было двух одинаковых аккаунтов.
-- role — ENUM, чтобы ограничить допустимые роли.

-- ---------- 2. Категории ----------
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;
-- Комментарий: slug — UNIQUE, чтобы по нему строить красивые URL.

-- ---------- 3. Записи ----------
CREATE TABLE IF NOT EXISTS posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    status ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_id INT UNSIGNED NULL,
    category_id INT UNSIGNED NULL,
    CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;
-- Комментарий: для авторов и категорий выбран SET NULL, а не CASCADE,
-- потому что запись не должна удаляться вместе с категорией/автором.

-- ---------- 4. Комментарии ----------
CREATE TABLE IF NOT EXISTS comments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;
-- Комментарий: для комментариев выбран CASCADE, потому что комментарий не может жить без записи.
-- Для user_id выбран SET NULL, чтобы комментарии не удалялись вместе с пользователем.

-- ---------- 5. Индексы ----------
ALTER TABLE posts
    ADD INDEX idx_posts_created (created_at),
    ADD FULLTEXT INDEX ft_posts_search (title, content);

ALTER TABLE comments ADD INDEX idx_comments_post (post_id);