-- ============================================================
-- Лаба 12: EXPLAIN «до/после» на большом наборе данных.
-- Создаёт отдельную БД diary_bench (основную diary_db не трогает), в ней две копии таблицы posts:
--   posts_noidx — БЕЗ дополнительных индексов («до»),
--   posts_idx   — с индексами из лабы 10 («после»).
-- Запуск: mysql -u root < database/bench_explain.sql
-- На 4 записях оптимизатор всё равно выберет полный перебор, поэтому генерируем 40 000 строк.
-- ============================================================
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS diary_bench;
CREATE DATABASE diary_bench CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE diary_bench;

CREATE TABLE categories (id INT UNSIGNED PRIMARY KEY, name VARCHAR(100), slug VARCHAR(100) UNIQUE);
INSERT INTO categories VALUES (1,'Учёба','study'),(2,'Хобби','hobby'),(3,'Технологии','tech'),(4,'Жизнь','life');

CREATE TABLE posts_noidx (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, category_id INT UNSIGNED NULL,
  title VARCHAR(200) NOT NULL, content TEXT NOT NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'published', created_at DATETIME NOT NULL
) ENGINE=InnoDB;

-- Генерация 40 000 строк без рекурсивных CTE: перекрёстное соединение таблицы цифр
-- работает одинаково в MySQL 8 и MariaDB (лимит рекурсии у них настраивается по-разному).
CREATE TABLE digits (d TINYINT UNSIGNED PRIMARY KEY);
INSERT INTO digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9);

INSERT INTO posts_noidx (user_id, category_id, title, content, status, created_at)
SELECT 1, 1 + (n % 4), CONCAT('Запись номер ', n, IF(n % 500 = 0, ' про phpmyadmin', '')),
       CONCAT('Текст записи ', n, ' для проверки индексов и производительности запросов.'),
       IF(n % 10 = 0, 'draft', 'published'), TIMESTAMP('2024-01-01') + INTERVAL n MINUTE
FROM (
  SELECT a.d + 10 * b.d + 100 * c.d + 1000 * d4.d + 10000 * e.d + 1 AS n
  FROM digits a, digits b, digits c, digits d4, digits e
) AS seq
WHERE n <= 40000;
DROP TABLE digits;

CREATE TABLE posts_idx LIKE posts_noidx;
ALTER TABLE posts_idx
  ADD KEY idx_posts_created (created_at),
  ADD KEY idx_posts_cat_status (category_id, status, created_at),
  ADD FULLTEXT KEY ft_posts_search (title, content);
INSERT INTO posts_idx SELECT * FROM posts_noidx;
ANALYZE TABLE posts_noidx, posts_idx;

SELECT '--- ДО: фильтр по категории без индекса' AS step;
EXPLAIN SELECT id, title FROM posts_noidx WHERE status = 'published' AND category_id = 3 ORDER BY created_at DESC LIMIT 4;
SELECT '--- ПОСЛЕ: тот же запрос с индексом (category_id, status, created_at)' AS step;
EXPLAIN SELECT id, title FROM posts_idx WHERE status = 'published' AND category_id = 3 ORDER BY created_at DESC LIMIT 4;

SELECT '--- ДО: свежие записи без индекса по created_at' AS step;
EXPLAIN SELECT id, title FROM posts_noidx WHERE status = 'published' ORDER BY created_at DESC LIMIT 4;
SELECT '--- ПОСЛЕ: с индексом по created_at' AS step;
EXPLAIN SELECT id, title FROM posts_idx WHERE status = 'published' ORDER BY created_at DESC LIMIT 4;

SELECT '--- ДО: поиск через LIKE (индекс не помогает)' AS step;
EXPLAIN SELECT id, title FROM posts_idx WHERE title LIKE '%phpmy%' OR content LIKE '%phpmy%';
SELECT '--- ПОСЛЕ: поиск через FULLTEXT' AS step;
EXPLAIN SELECT id, title FROM posts_idx WHERE MATCH(title, content) AGAINST ('+phpmy*' IN BOOLEAN MODE);
