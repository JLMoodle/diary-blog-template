SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS diary_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE diary_db;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

SET @need_seed_data = NOT EXISTS (
    SELECT 1 FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'posts'
);

CREATE TABLE IF NOT EXISTS posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    continuation TEXT,
    category VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

DROP PROCEDURE IF EXISTS init_diary_entries;
DELIMITER //
CREATE PROCEDURE init_diary_entries()
BEGIN
    IF @need_seed_data THEN
        INSERT INTO categories (name, slug)
        SELECT 'Книги', 'books'
        WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'books');

        INSERT INTO categories (name, slug)
        SELECT 'Тренировки', 'workouts'
        WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'workouts');

        INSERT INTO categories (name, slug)
        SELECT 'Идеи', 'ideas'
        WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'ideas');

        INSERT INTO posts (title, content, continuation, category, created_at)
        SELECT 'Глава про архитектуру систем',
               'Перечитывал раздел про разделение ответственности и понял, где у нас раньше путалась логика.',
               'Когда заранее раскладываешь сущности по ролям, код потом править в разы проще.',
               'Книги',
               '2026-11-24 14:20:00'
        WHERE NOT EXISTS (
            SELECT 1 FROM posts WHERE title = 'Глава про архитектуру систем' AND created_at = '2026-11-24 14:20:00'
        );

        INSERT INTO posts (title, content, continuation, category, created_at)
        SELECT 'Утренняя пробежка по парку',
               'Вышел пораньше, пока воздух прохладный и на дорожках почти никого нет.',
               'После такого старта день идёт бодрее, даже если впереди много задач.',
               'Тренировки',
               '2026-11-23 07:45:00'
        WHERE NOT EXISTS (
            SELECT 1 FROM posts WHERE title = 'Утренняя пробежка по парку' AND created_at = '2026-11-23 07:45:00'
        );

        INSERT INTO posts (title, content, continuation, category, created_at)
        SELECT 'Шаблон для быстрых черновиков',
               'Заметил, что проще записать сырую мысль в пару строк, чем откладывать на потом.',
               'Из коротких набросков потом легко собрать полноценную заметку или пост.',
               'Идеи',
               '2026-11-22 16:10:00'
        WHERE NOT EXISTS (
            SELECT 1 FROM posts WHERE title = 'Шаблон для быстрых черновиков' AND created_at = '2026-11-22 16:10:00'
        );

        INSERT INTO posts (title, content, continuation, category, created_at)
        SELECT 'Разбор сложной главы вечером',
               'Потратил час на конспект одной темы, чтобы не возвращаться к ней с нуля перед зачётом.',
               'Короткие тезисы своими словами помогают быстрее вспомнить суть через неделю.',
               'Книги',
               '2026-11-21 20:30:00'
        WHERE NOT EXISTS (
            SELECT 1 FROM posts WHERE title = 'Разбор сложной главы вечером' AND created_at = '2026-11-21 20:30:00'
        );

        INSERT INTO posts (title, content, continuation, category, created_at)
        SELECT 'Силовая сессия в зале',
               'Сделал базовый комплекс без спешки, следя за техникой и паузами между подходами.',
               'Главное в регулярных занятиях — ровный темп без перегрузок.',
               'Тренировки',
               '2026-11-20 18:00:00'
        WHERE NOT EXISTS (
            SELECT 1 FROM posts WHERE title = 'Силовая сессия в зале' AND created_at = '2026-11-20 18:00:00'
        );
    END IF;
END//
DELIMITER ;
CALL init_diary_entries();
DROP PROCEDURE init_diary_entries;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('author', 'reader') NOT NULL DEFAULT 'reader'
) ENGINE=InnoDB;

DROP PROCEDURE IF EXISTS apply_posts_relations;
DELIMITER //
CREATE PROCEDURE apply_posts_relations()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'posts' AND column_name = 'slug'
    ) THEN
        ALTER TABLE posts
            MODIFY category VARCHAR(100) NOT NULL DEFAULT '',
            ADD slug VARCHAR(190) NULL UNIQUE,
            ADD user_id INT UNSIGNED NULL,
            ADD category_id INT UNSIGNED NULL,
            ADD status ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
            ADD INDEX idx_posts_user (user_id),
            ADD INDEX idx_posts_category (category_id),
            ADD INDEX idx_posts_created (created_at),
            ADD FULLTEXT INDEX ft_posts_search (title, content),
            ADD CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id)
                ON DELETE SET NULL ON UPDATE CASCADE,
            ADD CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories(id)
                ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;
END//
DELIMITER ;
CALL apply_posts_relations();
DROP PROCEDURE apply_posts_relations;

CREATE TABLE IF NOT EXISTS comments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_comments_post (post_id),
    INDEX idx_comments_user (user_id),
    CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

START TRANSACTION;
INSERT INTO users (username, email, password_hash, role)
SELECT 'ishnazaroff', 'ishnazaroff@users.noreply.github.com', '!', 'author'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'ishnazaroff');

UPDATE posts AS p
LEFT JOIN categories AS c ON c.name = p.category
JOIN users AS u ON u.username = 'ishnazaroff'
SET
    p.slug = CONCAT('note-', p.id),
    p.category_id = c.id,
    p.user_id = u.id,
    p.status = 'published'
WHERE p.slug IS NULL;

INSERT INTO comments (post_id, user_id, content)
SELECT p.id, p.user_id, 'Хороший пример того, как структурирование экономит время при доработке.'
FROM posts AS p
WHERE p.title = 'Глава про архитектуру систем'
  AND NOT EXISTS (SELECT 1 FROM comments AS c WHERE c.post_id = p.id)
ORDER BY p.id
LIMIT 1;
COMMIT;

ALTER TABLE posts MODIFY slug VARCHAR(190) NOT NULL;
