---

# Отчёт: лаба 12 — Гуломов Амирбек

## Что сделано

- Главная выводит записи вместе с автором и категорией одним запросом (`JOIN users`, `JOIN categories`), `getPostsWithMeta()` и `getTotalPostsCount()`.
- Счётчики категорий в сайдбаре: `LEFT JOIN` + `GROUP BY c.id` (`getCategoryCounts()`).
- Последние 5 комментариев через `JOIN comments → posts` (`getRecentComments()`).
- Пагинация `?page=N` с кнопками «‹ Назад / 1 2 3 / Вперёд ›», число страниц = `ceil(COUNT(*) / POSTS_PER_PAGE)`.
- Поиск через `MATCH(title, content) AGAINST (?)` (FULLTEXT из лабы 10).
- Фильтр по категории (`?category=slug`) работает вместе с поиском; `q` и `category` не теряются в ссылках пагинации (`http_build_query`).

## EXPLAIN главной выборки до и после

Запрос: `EXPLAIN SELECT ... FROM posts p JOIN users u ... JOIN categories c ... WHERE p.status = 'published' ORDER BY p.created_at DESC LIMIT 5 OFFSET 0`.

**До** (индексы по `user_id` и `category_id` временно удалены):

| table | type | key | rows |
|---|---|---|---|
| u | index | username | 1 |
| c | ALL | NULL | 4 |
| p | ALL | NULL | 13 |

**После** (индексы из лабы 10 на месте):

| table | type | key | rows |
|---|---|---|---|
| u | index | username | 1 |
| p | ref | fk_posts_user | 1 |
| c | eq_ref | PRIMARY | 1 |

Вывод: без индексов MySQL читает таблицы целиком (`type = ALL`, проверяет все 13 строк `posts`). С индексом `type` меняется на `ref`, а для `categories` на `eq_ref` по первичному ключу, и просматривается примерно 1 строка вместо 13. На больших данных разница будет заметна гораздо сильнее.

## Самопроверка

1. **Запись без категории.** `JOIN` не вернёт эту строку, потому что `category_id = NULL` не находит пары. `LEFT JOIN` оставит запись, а поля категории будут `NULL`.
2. **`GROUP BY c.name` и `c.id`.** Два разных раздела могут иметь одинаковое имя, и тогда `GROUP BY c.name` склеит их счётчики. `c.id` уникален (первичный ключ), поэтому группировка по нему точная.
3. **`WHERE` и `HAVING`.** `WHERE` фильтрует строки до группировки и не может использовать агрегаты, поэтому `WHERE count > 1` не сработает. `HAVING` фильтрует уже после `GROUP BY` и работает с результатом `COUNT(*)`.
4. **Зачем prepare-параметры в `LIMIT ? OFFSET ?`.** Подстановка значения строкой открывает путь к SQL-инъекции. Параметры передаются отдельно от текста запроса, а `PDO::PARAM_INT` гарантирует, что в `LIMIT` попадёт число.
5. **FULLTEXT и `LIKE '%…%'`.** FULLTEXT использует специальный индекс по словам. `LIKE '%…%'` с `%` в начале не может использовать обычный B-tree индекс, поэтому MySQL перебирает все строки.