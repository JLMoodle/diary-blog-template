-- ============================================================
-- diary_db — схема итогового проекта (чистая установка).
-- Таблицы: users, categories, posts, comments.
-- Связи, индексы, ограничения. Файл можно импортировать повторно.
-- Старую таблицу posts из лабы 9 сначала обновляют через migration.sql.
-- ============================================================

SET NAMES utf8mb4;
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
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_posts_created (created_at),
    FULLTEXT INDEX ft_posts_search (title, content)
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
    INDEX idx_comments_post (post_id),
    CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;
-- Комментарий: для комментариев выбран CASCADE, потому что комментарий не может жить без записи.
-- Для user_id выбран SET NULL, чтобы комментарии не удалялись вместе с пользователем.

-- ---------- 5. Стартовые пользователь и категории ----------
-- Пароль '!' не подходит ни к одному вводу: войти под этим пользователем нельзя.
INSERT IGNORE INTO users (username, email, password_hash, role)
VALUES ('erkulov', 'erkulov@example.com', '!', 'author');

INSERT IGNORE INTO categories (name, slug) VALUES
('Учёба', 'study'),
('Хобби', 'hobby'),
('Программирование', 'code'),
('Здоровье', 'health');

-- ---------- 6. Записи (повторный импорт дубликатов не создаёт) ----------
INSERT INTO posts (title, content, status, user_id, category_id, created_at)
SELECT 'Изучение Git', 'Описание того, как я начал изучать Git.', 'published', u.id, c.id, '2026-09-01 10:00:00'
FROM users u JOIN categories c ON c.slug = 'study'
WHERE u.username = 'erkulov'
  AND NOT EXISTS (SELECT 1 FROM posts WHERE title = 'Изучение Git');
INSERT INTO posts (title, content, status, user_id, category_id, created_at)
SELECT 'Знакомство с HTML', 'Изучение HTML и его особенностей.', 'published', u.id, c.id, '2026-10-08 12:00:00'
FROM users u JOIN categories c ON c.slug = 'study'
WHERE u.username = 'erkulov'
  AND NOT EXISTS (SELECT 1 FROM posts WHERE title = 'Знакомство с HTML');
INSERT INTO posts (title, content, status, user_id, category_id, created_at)
SELECT 'Организация обучения', 'Планирование системного изучения программирования.', 'published', u.id, c.id, '2026-09-02 14:00:00'
FROM users u JOIN categories c ON c.slug = 'study'
WHERE u.username = 'erkulov'
  AND NOT EXISTS (SELECT 1 FROM posts WHERE title = 'Организация обучения');
INSERT INTO posts (title, content, status, user_id, category_id, created_at)
SELECT 'Спорт и здоровье', 'Важность физической активности для учебы.', 'published', u.id, c.id, '2026-09-10 16:00:00'
FROM users u JOIN categories c ON c.slug = 'health'
WHERE u.username = 'erkulov'
  AND NOT EXISTS (SELECT 1 FROM posts WHERE title = 'Спорт и здоровье');
INSERT INTO posts (title, content, status, user_id, category_id, created_at)
SELECT 'Мои хобби', 'Чем я занимаюсь в свободное время.', 'published', u.id, c.id, '2026-09-15 18:00:00'
FROM users u JOIN categories c ON c.slug = 'hobby'
WHERE u.username = 'erkulov'
  AND NOT EXISTS (SELECT 1 FROM posts WHERE title = 'Мои хобби');
