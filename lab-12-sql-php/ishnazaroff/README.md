# Лабораторная работа №12 — SQL+PHP (`ishnazaroff`)

## Что реализовано
- Выборка опубликованных записей с автором (`users`) и категорией (`categories`) через `JOIN` и `LIMIT ? OFFSET ?` (`getPostsWithMeta`, `getTotalPostsCount`).
- Счётчики записей по категориям («N записей в категории X») одним запросом с `LEFT JOIN` и `GROUP BY c.id, c.name, c.slug` (`getCategoryCounts`).
- Блок последних комментариев с названием записи через `JOIN` и подзапрос (`getRecentComments`).
- Полнотекстовый поиск через `MATCH(p.title, p.content) AGAINST (? IN NATURAL LANGUAGE MODE)`.
- Пагинация (`?page=N`) с сохранением параметров `category` и `q` в ссылках (`buildPageUrl`).

## EXPLAIN до и после добавления индексов

### До добавления индексов
- `posts (p)`: `type=ALL`, `possible_keys=NULL`, `key=NULL`, `rows=9`, `Extra=Using where; Using temporary; Using filesort`.
- `users (u)`: `type=eq_ref`, `possible_keys=PRIMARY`, `key=PRIMARY`, `rows=1`.
- `categories (c)`: `type=ALL`, `possible_keys=PRIMARY`, `key=NULL`, `rows=4`, `Extra=Using where; Using join buffer (flat, BNL join)`.

### После добавления индексов
- Добавлены индексы `idx_posts_status_created (status, created_at)`, `idx_posts_category_id (category_id)`, `idx_posts_user_id (user_id)`, `idx_comments_post_id_created (post_id, created_at)` и `FULLTEXT ft_posts_title_content (title, content)`.
- `posts (p)`: `type=range`, `possible_keys=idx_posts_status_created,idx_posts_category_id,idx_posts_user_id`, `key=idx_posts_status_created`, `rows=8`, `Extra=Using index condition; Using temporary; Using filesort`.
- `users (u)`: `type=eq_ref`, `possible_keys=PRIMARY`, `key=PRIMARY`, `rows=1`.
- `categories (c)`: `type=ALL`, `possible_keys=PRIMARY`, `key=NULL`, `rows=4`, `Extra=Using where; Using join buffer (flat, BNL join)` (на малом объёме строк в справочнике категорий оптимизатор оставляет последовательное чтение).
