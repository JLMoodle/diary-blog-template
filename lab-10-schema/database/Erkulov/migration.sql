-- ============================================================
-- Обновление таблицы posts из лабы 9. Импортировать ДО schema.sql,
-- только если такая таблица уже есть. Повторный запуск безопасен.
-- ============================================================

SET NAMES utf8mb4;
USE diary_db;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'author', 'reader') NOT NULL DEFAULT 'reader',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

DROP PROCEDURE IF EXISTS add_if_missing;
DELIMITER //
CREATE PROCEDURE add_if_missing(IN object_name VARCHAR(64), IN ddl TEXT)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'posts' AND column_name = object_name
        UNION ALL
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'posts' AND index_name = object_name
        UNION ALL
        SELECT 1 FROM information_schema.table_constraints
        WHERE table_schema = DATABASE() AND table_name = 'posts' AND constraint_name = object_name
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE posts ', ddl);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END//
DELIMITER ;

CALL add_if_missing('status', "ADD COLUMN status ENUM('draft', 'published') NOT NULL DEFAULT 'published'");
CALL add_if_missing('user_id', 'ADD COLUMN user_id INT UNSIGNED NULL');
CALL add_if_missing('category_id', 'ADD COLUMN category_id INT UNSIGNED NULL');
CALL add_if_missing('fk_posts_user', 'ADD CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE');
CALL add_if_missing('fk_posts_category', 'ADD CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE');
CALL add_if_missing('idx_posts_created', 'ADD INDEX idx_posts_created (created_at)');
CALL add_if_missing('ft_posts_search', 'ADD FULLTEXT INDEX ft_posts_search (title, content)');

DROP PROCEDURE add_if_missing;

-- Старым записям без автора и категории назначаются стартовые значения.
INSERT IGNORE INTO users (username, email, password_hash, role)
VALUES ('erkulov', 'erkulov@example.com', '!', 'author');
INSERT IGNORE INTO categories (name, slug) VALUES ('Учёба', 'study');

UPDATE posts SET user_id = (SELECT id FROM users WHERE username = 'erkulov') WHERE user_id IS NULL;
UPDATE posts SET category_id = (SELECT id FROM categories WHERE slug = 'study') WHERE category_id IS NULL;
