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

-- ---------- 2. Категории ----------
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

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

-- ---------- 5. Индексы ----------
ALTER TABLE posts
    ADD INDEX idx_posts_created (created_at),
    ADD FULLTEXT INDEX ft_posts_search (title, content);

ALTER TABLE comments ADD INDEX idx_comments_post (post_id);

-- ---------- 6. Миграция для существующей posts (из лабы 9) ----------
-- Эти команды нужны, если таблица posts уже была создана ранее без новых колонок.
ALTER TABLE posts ADD COLUMN status ENUM('draft', 'published') NOT NULL DEFAULT 'published';
ALTER TABLE posts ADD COLUMN user_id INT UNSIGNED NULL;
ALTER TABLE posts ADD COLUMN category_id INT UNSIGNED NULL;
ALTER TABLE posts ADD CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE posts ADD CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE;

-- ---------- 7. Заполнение (5 записей) ----------
INSERT INTO posts (title, content, status, user_id, category_id, created_at) VALUES
('Изучение Git', 'Описание того, как я начал изучать Git.', 'published', 1, 1, '2026-09-01 10:00:00'),
('Знакомство с HTML', 'Изучение HTML и его особенностей.', 'published', 1, 1, '2026-10-08 12:00:00'),
('Организация обучения', 'Планирование системного изучения программирования.', 'published', 1, 1, '2026-09-02 14:00:00'),
('Спорт и здоровье', 'Важность физической активности для учебы.', 'published', 1, 4, '2026-09-10 16:00:00'),
('Мои хобби', 'Чем я занимаюсь в свободное время.', 'published', 1, 2, '2026-09-15 18:00:00');