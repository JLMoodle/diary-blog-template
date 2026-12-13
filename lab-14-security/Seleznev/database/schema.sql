-- ============================================================
-- diary_db — схема к лабораторной №10.
-- В лабе 10 этот файл расширяется до полной схемы
-- (users, comments, FK, индексы, FULLTEXT, ENUM).
-- Файл пере-импортируемый: CREATE DATABASE / TABLE IF NOT EXISTS.
-- ============================================================

CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE diary_db;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'author', 'reader') NOT NULL DEFAULT 'reader',
    -- Логин и почта должны однозначно определять учётную запись.
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,

    -- Уникальный slug позволяет каждой категории иметь собственный URL.
    UNIQUE KEY uq_categories_slug (slug)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,

    -- Дата создания автоматически устанавливается при добавлении публикации.
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE posts
    ADD COLUMN IF NOT EXISTS slug VARCHAR(190) NULL,
    ADD COLUMN IF NOT EXISTS user_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS category_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS status ENUM('draft', 'published')
        NOT NULL DEFAULT 'published';

UPDATE posts
SET slug = CASE title
    WHEN 'Изучение GitHub' THEN 'izuchenie-github'
    WHEN 'Знакомство с HTML' THEN 'znakomstvo-s-html'
    WHEN 'Использование Visual Studio Code' THEN 'visual-studio-code'
    WHEN 'Первый репозиторий' THEN 'pervyy-repozitoriy'
    WHEN 'CSS и JavaScript' THEN 'css-i-javascript'
    ELSE CONCAT('post-', id)
END
WHERE slug IS NULL OR slug = '';

ALTER TABLE posts
    MODIFY COLUMN slug VARCHAR(190) NOT NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_posts_slug
ON posts (slug);

INSERT INTO categories (name, slug) VALUES
  ('Учёба', 'study'),
  ('Проекты', 'projects'),
  ('Технологии', 'tech')
ON DUPLICATE KEY UPDATE
  name = VALUES(name);

INSERT INTO posts (title, content, created_at, slug, status) VALUES
(
    'Изучение GitHub',
    'Описание того, как и с чего я начал изучение GitHub',
    '2026-09-01 00:00:00',
    'izuchenie-github',
    'published'
),
(
    'Знакомство с HTML',
    'Первые шаги в изучении HTML и его особенностей',
    '2026-10-08 00:00:00',
    'znakomstvo-s-html',
    'published'
),
(
    'Использование Visual Studio Code',
    'Базовые навыки работы в Visual Studio Code, чем удобен при работе с кодом и почему именно он',
    '2026-09-03 00:00:00',
    'visual-studio-code',
    'published'
),
(
    'Первый репозиторий',
    'Создание первого репозитория в GitHub, какие возникли трудности и какие навыки освоил',
    '2026-10-02 00:00:00',
    'pervyy-repozitoriy',
    'published'
),
(
    'CSS и JavaScript',
    'Изучение принципов работы CSS и JavaScript, попытка применения их на практике',
    '2026-10-16 00:00:00',
    'css-i-javascript',
    'published'
)
ON DUPLICATE KEY UPDATE
    slug = VALUES(slug);

ALTER TABLE posts
    ALTER COLUMN status SET DEFAULT 'draft';

UPDATE posts AS p
JOIN categories AS c
    ON c.slug = CASE p.title
        WHEN 'Изучение GitHub' THEN 'study'
        WHEN 'Знакомство с HTML' THEN 'study'
        WHEN 'Использование Visual Studio Code' THEN 'tech'
        WHEN 'Первый репозиторий' THEN 'projects'
        WHEN 'CSS и JavaScript' THEN 'study'
        ELSE NULL
    END
SET p.category_id = c.id
WHERE p.category_id IS NULL;

CREATE INDEX IF NOT EXISTS idx_posts_user
    ON posts (user_id);
CREATE INDEX IF NOT EXISTS idx_posts_category
    ON posts (category_id);
CREATE INDEX IF NOT EXISTS idx_posts_created
    ON posts (created_at);
CREATE FULLTEXT INDEX IF NOT EXISTS ft_posts_search
    ON posts (title, content);
-- Обеспечиваем поддержку внешних ключей
ALTER TABLE categories ENGINE=InnoDB;
ALTER TABLE posts ENGINE=InnoDB;

ALTER TABLE posts
    ADD CONSTRAINT fk_posts_user
        FOREIGN KEY IF NOT EXISTS (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    ADD CONSTRAINT fk_posts_category
        FOREIGN KEY IF NOT EXISTS (category_id)
        REFERENCES categories(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE;

-- ============================================================
-- Таблица comments — комментарии к публикациям
-- ============================================================

CREATE TABLE IF NOT EXISTS comments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    post_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,

    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- Индексы ускоряют получение комментариев публикации и автора.
    INDEX idx_comments_post (post_id),
    INDEX idx_comments_user (user_id),

    -- Комментарий не должен существовать без родительской публикации.
    CONSTRAINT fk_comments_post
        FOREIGN KEY (post_id)
        REFERENCES posts(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- При удалении пользователя сохраняем комментарий, обнуляя его автора.
    CONSTRAINT fk_comments_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;