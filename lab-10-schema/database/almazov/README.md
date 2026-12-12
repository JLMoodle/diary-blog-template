
# Лабораторная №10 — схема БД, связи, ключи

**Автор:** Рудольф Алмазов · **Папка сдачи:** `lab-10-schema/database/almazov/` (файл `schema.sql`)

## Что сделано
Полная схема `diary_db`: `users`, `categories`, `posts`, `comments` (InnoDB, `utf8mb4`), комментарии «почему так» — прямо в `schema.sql`.

| Связь | Правило | Почему |
|---|---|---|
| `posts.user_id → users.id` | `ON DELETE SET NULL` | удалили аккаунт — записи остаются без автора |
| `posts.category_id → categories.id` | `ON DELETE SET NULL` | удаление категории не должно уничтожать записи |
| `comments.post_id → posts.id` | `ON DELETE CASCADE` | комментарий не существует без записи |
| `comments.user_id → users.id` | `ON DELETE SET NULL` | комментарий остаётся, автор станет «аноним» |

Ограничения: `UNIQUE` на `users.username`, `users.email`, `categories.slug`; `ENUM('draft','published')` для `posts.status`, `ENUM('user','admin')` для роли; `CHECK` на длину заголовка и имени; `NOT NULL`/`DEFAULT` по смыслу.
Индексы: `idx_posts_created`, `idx_posts_cat_status (category_id, status, created_at)`, `idx_posts_user`, `FULLTEXT ft_posts_search (title, content)`, `idx_comments_post (post_id, created_at)`, `idx_comments_user`.

## Как импортировать
```bash
mysql -u root -p < schema.sql
```
Файл пересоздаёт таблицы (`DROP TABLE IF EXISTS` в порядке «дети → родители»), поэтому повторный импорт безопасен и работает и в MySQL 8, и в MariaDB. Демо-пароль учебных пользователей — `Diary2026!` (в базе только хеш).

## Что проверено на MariaDB 10.11
- Импорт выполнен **дважды подряд** без ошибок; в таблицах 3 / 4 / 8 / 6 строк (users / categories / posts / comments).
- Удаление записи убрало её комментарии (2 → 0); удаление категории обнулило `category_id` у записи (1 запись с `NULL`); удаление пользователя оставило его комментарий без автора.
- Дубль имени пользователя: `ERROR 1062 Duplicate entry 'rudolf' for key 'uq_users_username'`; заголовок короче 3 символов: `CONSTRAINT chk_posts_title failed`; статус вне `ENUM`: `Data truncated for column 'status'`.
- Связи и индексы сверены по `information_schema` (в phpMyAdmin они видны на вкладке «Структура → Связи»; сам phpMyAdmin я не запускал).

## Ответы на вопросы самопроверки
- **Что будет с черновиком при удалении категории:** по моей схеме запись останется, а `category_id` станет `NULL` (`SET NULL`); на главной она будет «без категории».
- **Почему `email` и `username` `UNIQUE`:** по ним ищут и входят; без уникальности два человека могли бы занять один адрес, и вход стал бы неоднозначным.
- **Зачем `slug`:** читаемый и стабильный адрес (`?category=tech`), не раскрывающий внутренние числовые id и не ломающийся при их смене.
- **Без индекса на `comments.post_id`** удаление записи и вывод её комментариев сканировали бы всю таблицу комментариев (внешний ключ в InnoDB всё равно создаёт индекс, поэтому я задал его явно и с `created_at` для сортировки).
