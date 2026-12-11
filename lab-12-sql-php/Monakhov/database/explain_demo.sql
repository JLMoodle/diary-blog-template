-- ============================================================
-- Лаба 12: EXPLAIN до и после индекса. Запуск:
--   mysql -u root -p diary_lab12 < database/explain_demo.sql
-- Скрипт возвращает базу в исходное состояние (индекс и внешний ключ
-- создаются заново), поэтому его можно запускать повторно.
-- ============================================================

-- 1) Комментарии одной записи. Индекс по post_id нужен и внешнему ключу,
--    поэтому для «до» убираем оба.
ALTER TABLE comments DROP FOREIGN KEY fk_comments_post, DROP INDEX idx_comments_post;
EXPLAIN FORMAT=TRADITIONAL SELECT id, content FROM comments WHERE post_id = 57;      -- до: type = ALL

ALTER TABLE comments
  ADD INDEX idx_comments_post (post_id),
  ADD CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts (id)
    ON DELETE CASCADE ON UPDATE CASCADE;
EXPLAIN FORMAT=TRADITIONAL SELECT id, content FROM comments WHERE post_id = 57;      -- после: type = ref

-- 2) Поиск подстроки LIKE '%...%' не может использовать индекс, а MATCH ... AGAINST — может.
EXPLAIN FORMAT=TRADITIONAL SELECT id, title FROM posts WHERE title LIKE '%Бухара%' OR content LIKE '%Бухара%';
EXPLAIN FORMAT=TRADITIONAL SELECT id, title FROM posts WHERE MATCH(title, content) AGAINST ('+бухара*' IN BOOLEAN MODE);
