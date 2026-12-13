CREATE DATABASE IF NOT EXISTS diary_lab10
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE diary_lab10;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('author', 'admin') NOT NULL DEFAULT 'author',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(64) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  title VARCHAR(255) NOT NULL,
  content TEXT NOT NULL,
  status ENUM('draft', 'published') NOT NULL DEFAULT 'published',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_posts_created_at (created_at),
  INDEX idx_posts_category_id (category_id),
  INDEX idx_posts_user_id (user_id),
  FULLTEXT INDEX ft_posts_title_content (title, content),
  CONSTRAINT chk_posts_title_len CHECK (CHAR_LENGTH(TRIM(title)) >= 3),
  CONSTRAINT fk_posts_category FOREIGN KEY (category_id)
    REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_posts_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  body TEXT NOT NULL,
  status ENUM('visible', 'hidden') NOT NULL DEFAULT 'visible',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_comments_post_id (post_id),
  INDEX idx_comments_user_id (user_id),
  CONSTRAINT chk_comments_body_nonempty CHECK (CHAR_LENGTH(TRIM(body)) > 0),
  CONSTRAINT fk_comments_post FOREIGN KEY (post_id)
    REFERENCES posts(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO users (id, username, email, password_hash, role) VALUES
  (1, 'fedorov', 'fedorov@example.local', '$2y$10$examplehashforlab10author000000000000000000000000000', 'author'),
  (2, 'admin_diary', 'admin@example.local', '$2y$10$examplehashforlab10admin0000000000000000000000000000', 'admin');

INSERT IGNORE INTO categories (slug, name) VALUES
  ('study', 'Учёба'),
  ('sql', 'Базы данных'),
  ('notes', 'Заметки'),
  ('life', 'Жизнь');

INSERT INTO posts (id, category_id, user_id, title, content, status, created_at)
SELECT
  v.id,
  c.id,
  v.user_id,
  v.title,
  v.content,
  v.status,
  v.created_at
FROM (
  SELECT 1 AS id, 'sql' AS slug, 1 AS user_id,
         'Нормализованная схема базы diary_lab10' AS title,
         'Таблицы users, categories, posts и comments связаны внешними ключами с ограничениями RESTRICT, SET NULL и CASCADE.' AS content,
         'published' AS status, '2026-12-14 10:00:00' AS created_at
  UNION ALL
  SELECT 2, 'study', 1,
         'Почему черновики не выводятся на главной',
         'Главная страница фильтрует записи по условию status = ''published'', поэтому черновики (draft) остаются скрытыми до публикации.' AS content,
         'published', '2026-12-12 14:20:00'
  UNION ALL
  SELECT 3, 'notes', 1,
         'Зачем нужны индексы и FULLTEXT по записям',
         'Индексы ускоряют сортировку по created_at и выборки по связям, а полнотекстовый индекс помогает искать по заголовку и тексту.' AS content,
         'published', '2026-12-10 11:10:00'
  UNION ALL
  SELECT 4, 'life', 2,
         'Черновик заметки про план обзоров',
         'Этот текст лежит в статусе draft и не должен появляться на главной странице блога.' AS content,
         'draft', '2026-12-09 16:00:00'
  UNION ALL
  SELECT 5, 'sql', 1,
         'Ограничения UNIQUE, ENUM и CHECK в MySQL',
         'Уникальность логина и почты, фиксированные статусы через ENUM и проверка длины заголовка на уровне БД защищают целостность данных.' AS content,
         'published', '2026-12-07 09:30:00'
) AS v
JOIN categories c ON c.slug = v.slug
ON DUPLICATE KEY UPDATE
  category_id = VALUES(category_id),
  user_id = VALUES(user_id),
  title = VALUES(title),
  content = VALUES(content),
  status = VALUES(status),
  created_at = VALUES(created_at);

INSERT INTO comments (id, post_id, user_id, body, status, created_at)
VALUES
  (1, 1, 2, 'Схема проверена: связи и индексы на месте.', 'visible', '2026-12-14 11:05:00'),
  (2, 2, 1, 'Отлично, черновики на главную не попадают.', 'visible', '2026-12-12 15:00:00')
ON DUPLICATE KEY UPDATE
  body = VALUES(body),
  status = VALUES(status);
