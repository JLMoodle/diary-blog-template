CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE diary_db;

CREATE TABLE IF NOT EXISTS categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(200) NOT NULL,
  content    TEXT NOT NULL,
  status     ENUM('draft', 'published') NOT NULL DEFAULT 'published',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  email         VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- для автора (user_id) и категории (category_id)
-- выбран ON DELETE SET NULL, чтобы при удалении пользователя или категории сами записи дневника
-- не удалялись вместе с ними, а оставались без автора/категории (в отличие от комментариев ниже,
-- где используется ON DELETE CASCADE, поскольку комментарий не может существовать без поста).
SET @has_user_id := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'diary_db' AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'user_id'
);
SET @sql_add_user_col := IF(
  @has_user_id = 0,
  'ALTER TABLE posts ADD COLUMN user_id INT UNSIGNED NULL AFTER content',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_user_col;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_category_id := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'diary_db' AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'category_id'
);
SET @sql_add_cat_col := IF(
  @has_category_id = 0,
  'ALTER TABLE posts ADD COLUMN category_id INT UNSIGNED NULL AFTER user_id',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_cat_col;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_fk_posts_user := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = 'diary_db' AND TABLE_NAME = 'posts' AND CONSTRAINT_NAME = 'fk_posts_user'
);
SET @sql_fk_user := IF(
  @has_fk_posts_user = 0,
  'ALTER TABLE posts ADD CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE stmt FROM @sql_fk_user;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_fk_posts_cat := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = 'diary_db' AND TABLE_NAME = 'posts' AND CONSTRAINT_NAME = 'fk_posts_category'
);
SET @sql_fk_cat := IF(
  @has_fk_posts_cat = 0,
  'ALTER TABLE posts ADD CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE stmt FROM @sql_fk_cat;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS comments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  content    TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- [ДОБАВЛЕНО ДЛЯ ЛАБ. 10, ШАГ 6]: добавлены индексы по created_at, category_id, user_id,
-- comments.post_id / comments.user_id и FULLTEXT-индекс ft_posts_search по (title, content)
-- (с проверкой через information_schema для безопасного повторного импорта).
SET @has_idx_created := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = 'diary_db' AND TABLE_NAME = 'posts' AND INDEX_NAME = 'idx_posts_created'
);
SET @sql_idx_created := IF(
  @has_idx_created = 0,
  'ALTER TABLE posts ADD INDEX idx_posts_created (created_at)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_idx_created;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_idx_posts_user := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = 'diary_db' AND TABLE_NAME = 'posts' AND INDEX_NAME = 'idx_posts_user'
);
SET @sql_idx_posts_user := IF(
  @has_idx_posts_user = 0,
  'ALTER TABLE posts ADD INDEX idx_posts_user (user_id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_idx_posts_user;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_idx_posts_cat := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = 'diary_db' AND TABLE_NAME = 'posts' AND INDEX_NAME = 'idx_posts_category'
);
SET @sql_idx_posts_cat := IF(
  @has_idx_posts_cat = 0,
  'ALTER TABLE posts ADD INDEX idx_posts_category (category_id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_idx_posts_cat;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_ft_posts := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = 'diary_db' AND TABLE_NAME = 'posts' AND INDEX_NAME = 'ft_posts_search'
);
SET @sql_ft_posts := IF(
  @has_ft_posts = 0,
  'ALTER TABLE posts ADD FULLTEXT INDEX ft_posts_search (title, content)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_ft_posts;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_idx_comments_post := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = 'diary_db' AND TABLE_NAME = 'comments' AND INDEX_NAME = 'idx_comments_post'
);
SET @sql_idx_comments_post := IF(
  @has_idx_comments_post = 0,
  'ALTER TABLE comments ADD INDEX idx_comments_post (post_id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_idx_comments_post;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_idx_comments_user := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = 'diary_db' AND TABLE_NAME = 'comments' AND INDEX_NAME = 'idx_comments_user'
);
SET @sql_idx_comments_user := IF(
  @has_idx_comments_user = 0,
  'ALTER TABLE comments ADD INDEX idx_comments_user (user_id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_idx_comments_user;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO categories (name, slug) VALUES
  ('Учёба', 'study'),
  ('Хобби', 'hobby'),
  ('Технологии', 'tech'),
  ('Жизнь', 'life');

INSERT IGNORE INTO users (username, email, password_hash, role) VALUES
  ('student_author', 'student@example.com', '$2y$10$examplehashforstudentaccount123456', 'user'),
  ('moderator_demo', 'moderator@example.com', '$2y$10$examplehashformoderatoraccount123', 'admin');

SET @has_status := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'diary_db' AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'status'
);
SET @sql_add_status := IF(
  @has_status = 0,
  "ALTER TABLE posts ADD COLUMN status ENUM('draft', 'published') NOT NULL DEFAULT 'published' AFTER content",
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_status;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT INTO posts (title, content, status, user_id, category_id)
SELECT * FROM (
  SELECT
    'Как начать дневник' AS title,
    'Первая запись: зачем я веду дневник и что в нём будет.' AS content,
    'published' AS status,
    (SELECT id FROM users WHERE username = 'student_author' LIMIT 1) AS user_id,
    (SELECT id FROM categories WHERE slug = 'life' LIMIT 1) AS category_id
  UNION ALL
  SELECT
    'Первое подключение к MySQL через PDO' AS title,
    'Настроил базу diary_db, проверил DSN с utf8mb4 и режимы ошибок PDO.' AS content,
    'published' AS status,
    (SELECT id FROM users WHERE username = 'student_author' LIMIT 1) AS user_id,
    (SELECT id FROM categories WHERE slug = 'tech' LIMIT 1) AS category_id
  UNION ALL
  SELECT
    'Зачем нужен .env и getenv()' AS title,
    'Вынес параметры подключения к БД в переменные окружения, чтобы не хранить пароли в коде.' AS content,
    'published' AS status,
    (SELECT id FROM users WHERE username = 'student_author' LIMIT 1) AS user_id,
    (SELECT id FROM categories WHERE slug = 'tech' LIMIT 1) AS category_id
  UNION ALL
  SELECT
    'Сортировка записей по дате создания' AS title,
    'Использую ORDER BY created_at DESC в запросе к posts, чтобы свежие записи были сверху.' AS content,
    'published' AS status,
    (SELECT id FROM users WHERE username = 'student_author' LIMIT 1) AS user_id,
    (SELECT id FROM categories WHERE slug = 'study' LIMIT 1) AS category_id
  UNION ALL
  SELECT
    'Вечерняя прогулка без гаджетов' AS title,
    'Провёл час на свежем воздухе, обдумал план задач на неделю и отдохнул от экрана.' AS content,
    'published' AS status,
    (SELECT id FROM users WHERE username = 'student_author' LIMIT 1) AS user_id,
    (SELECT id FROM categories WHERE slug = 'hobby' LIMIT 1) AS category_id
  UNION ALL
  SELECT
    'Идеи для следующих лабораторных' AS title,
    'Наметил шаги для расширения схемы БД и работы с подготовленными запросами.' AS content,
    'draft' AS status,
    (SELECT id FROM users WHERE username = 'moderator_demo' LIMIT 1) AS user_id,
    (SELECT id FROM categories WHERE slug = 'study' LIMIT 1) AS category_id
) AS seed_posts

WHERE NOT EXISTS (SELECT 1 FROM posts);
INSERT INTO comments (post_id, user_id, content)
SELECT
  (SELECT id FROM posts ORDER BY id ASC LIMIT 1),
  (SELECT id FROM users WHERE username = 'moderator_demo' LIMIT 1),
  'Хорошая заметка по PDO и utf8mb4!'
WHERE NOT EXISTS (SELECT 1 FROM comments)
  AND EXISTS (SELECT 1 FROM posts);