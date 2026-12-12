
-- Лабораторная работа №12
-- Анализ эффективности SQL-запросов
-- Юн Дарья

USE diary_db;

-- Многотабличная выборка

EXPLAIN
SELECT p.id, p.title, p.content, p.created_at,
       u.username AS author_name,
       c.name AS category_name
FROM posts p
LEFT JOIN users u ON u.id = p.user_id
LEFT JOIN categories c ON c.id = p.category_id
WHERE p.status = 'published'
ORDER BY p.created_at DESC
LIMIT 5 OFFSET 0;


-- Выборка без использования индекса
-- Результат: type = ALL, rows = 6

EXPLAIN
SELECT *
FROM posts IGNORE INDEX (idx_posts_category)
WHERE category_id = 3;


-- Выборка с использованием индекса
-- Результат: type = ref, rows = 2

EXPLAIN
SELECT *
FROM posts FORCE INDEX (idx_posts_category)
WHERE category_id = 3;


-- Полнотекстовый поиск
-- Результат: type = fulltext, rows = 1

EXPLAIN
SELECT *
FROM posts
WHERE MATCH(title, content)
AGAINST ('GitHub');
