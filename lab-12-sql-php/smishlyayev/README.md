# Лабораторная работа №12 — SQL+PHP: JOIN, агрегация, подзапросы, индексы и пагинация

## Как работать в этой лабе (общий репозиторий группы)

В этой папке `lab-12-sql-php/` вы создаёте свою подпапку по фамилии и ведёте код только в ней.

1. Перед началом работы забрать чужие правки: `git pull --rebase`.
2. Создать свою подпапку: `mkdir lab-12-sql-php/<Фамилия>` (латиницей, например `kimsan`).
3. Скопировать скелет лабы **целой папкой** в свою подпапку, чтобы не сломались
   относительные пути (`css/`, `js/`, `data/`, `includes/`).
4. Правите только своё; чужие подпапки и скелеты не трогайте.
5. Сдача лабы — см. раздел «Как отправить» в конце этого файла.


**Цель:** научиться писать правильные многотабличные выборки: `JOIN`, `GROUP BY` +
агрегатные функции, `COUNT(*)`, вложенные запросы; добавить понятную **пагинацию** главной
и убедиться, что запросы ускоряются индексами из лабы 10.

## Чек-лист

- [ ] Главная выводит записи **вместе с именем автора и категорией одним SQL**:
  ```sql
  SELECT p.id, p.title, p.content, p.created_at,
         u.username AS author_name, c.name    AS category_name
  FROM posts p
  JOIN users u      ON u.id = p.user_id
  JOIN categories c ON c.id = p.category_id
  WHERE p.status = 'published'
  ORDER BY p.created_at DESC
  LIMIT 5 OFFSET ?;
  ```
- [ ] Справа от записей — «N записей в категории X»: один запрос с `GROUP BY`:
  ```sql
  SELECT c.name, COUNT(p.id) AS cnt
  FROM categories c
  LEFT JOIN posts p ON p.category_id = c.id AND p.status='published'
  GROUP BY c.id, c.name
  ORDER BY c.name;
  ```
- [ ] Пагинация: `?page=N`, `LIMIT ? OFFSET ?`, кнопки «‹ Назад / 1 2 3 … / Вперёд ›»;
      общее число страниц = `ceil(COUNT(*) / PER_PAGE)`.
- [ ] В sidebar — «последние комментарии» через подзапрос или JOIN (5 штук).
- [ ] Поиск из лабы 8 переведён на `MATCH(title, content) AGAINST (?)` (FULLTEXT из лабы 10).
- [ ] Категория/поиск/страница не теряются при переходе между страницами пагинации
      (аккуратная сборка строки запроса в ссылках).

## Мини-теория + документация

- **JOIN** — связывает строки двух таблиц по условию; `LEFT JOIN` оставляет все строки
  левой таблицы даже без пары. https://dev.mysql.com/doc/refman/8.0/en/join.html
- **Агрегация:** `COUNT(*)`, `SUM()`, `AVG()`, `MIN/MAX()` + обязательный `GROUP BY` по
  неагрегированным колонкам. https://dev.mysql.com/doc/refman/8.0/en/aggregate-functions-and-modifiers.html
- **`HAVING`** — фильтр по результату агрегации (в отличие от `WHERE` до `GROUP BY`).
  https://dev.mysql.com/doc/refman/8.0/en/select.html
- **Подзапросы** — «SELECT внутри SELECT»; полезны для «максимум/минимум», счётчиков.
  https://dev.mysql.com/doc/refman/8.0/en/subqueries.html
- **Индексы и скорость:** если убрать индекс из лабы 10, `EXPLAIN` покажет `type=ALL`
  (полное сканирование) — на больших данных это минуты вместо миллисекунд.
  https://dev.mysql.com/doc/refman/8.0/en/explain-output.html

## Пошагово

1. Напишите функцию `getPostsWithMeta(int $page): array`, выполняющую первый SQL выше с
   `OFFSET = ($page - 1) * PER_PAGE`. Плюс `getTotalPostsCount(): int`.
2. `LEFT JOIN` + `GROUP BY` → `getCategoryCounts(): array` для сайдбара.
3. `getRecentComments(): array` — `SELECT c.body, c.created_at, p.title
   FROM comments c JOIN posts p ON p.id = c.post_id ORDER BY c.created_at DESC LIMIT 5`.
4. Соберите ссылки пагинации, сохраняя `q` и `category` из `$_GET`.
5. Сравните до/после: `EXPLAIN` главной выборки — покажите в README, что `type` изменился
   с `ALL` на `ref` (индекс по `category_id`/`status`).

## Самопроверка

- Что вернёт `SELECT * FROM posts p JOIN categories c ON c.id = p.category_id` для записи
  без категории? Что изменит `LEFT JOIN`?
- Почему в `GROUP BY c.name` счётчик не обязан сломаться, но правильнее группировать по `c.id`?
- Чем `WHERE count > 1` отличается от `HAVING count > 1` и когда что допустимо?
- Зачем `LIMIT ? OFFSET ?` через prepare-параметры, а не подстановкой?
- В чём разница FULLTEXT против `LIKE '%…%'` с точки зрения индекса?

## Критерий «зачтено»

Работают: главная с JOIN (одна выборка с автором/категорией), счётчики категорий,
пагинация с сохранением фильтров, поиск через FULLTEXT, «свежие комментарии». В README —
`EXPLAIN` до/после.

## Отправка

```bash
git add lab-12-sql-php/<Фамилия>/
git commit -m "[lab-12] <Фамилия>: JOIN, GROUP BY, пагинация, FULLTEXT"
git pull --rebase && git push
```
Сдаёте: `lab-12` + `https://github.com/JLMoodle/diary-blog-template/tree/students/lab-12-sql-php/<Фамилия>`.


## Запуск из личной папки

Проверено с PHP 8.4.27, расширением PDO MySQL и MariaDB 11.8.9. Для Windows ниже приведены команды Git Bash для XAMPP на диске D. В XAMPP Control Panel запустите MySQL на порту 3306. Страницу будет обслуживать встроенный сервер PHP.

В одном окне Git Bash перейдите в папку работы и задайте параметры подключения. Измените пути, если установили XAMPP или репозиторий в другом месте.

```bash
cd /d/ucheba/diary-blog-template/lab-12-sql-php/smishlyayev
export PATH="/d/xampp/php:/d/xampp/mysql/bin:$PATH"
php -m | grep -i pdo_mysql
export DB_HOST=127.0.0.1
export DB_NAME=makar_review_12
export DB_USER=makar_lab12
export DB_PASS="$(php -r 'echo bin2hex(random_bytes(16));')"
```

PHP читает эти четыре переменные через `getenv()`. Команда создаёт случайный непустой пароль локальной учётной записи. Храните его вне репозитория. Если продолжаете в другом терминале, потребуется задать те же значения. Для новой проверки выберите свободные имена базы и пользователя.

Создайте изолированную БД и пользователя. При запросе `Enter password` введите пароль администратора MariaDB (в стандартной локальной установке XAMPP он может быть пустым). Выполняйте следующий блок один раз для новой пары имён.

```bash
mysql -h "$DB_HOST" -u root -p <<SQL
CREATE DATABASE $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT SELECT, INSERT, UPDATE, DELETE ON $DB_NAME.* TO '$DB_USER'@'localhost';
SQL
```

Схема из №10 включена в эту папку. Следующая команда создаст четыре таблицы, связи и исходные записи в выбранной базе.

```bash
mysql -h "$DB_HOST" -u root -p "$DB_NAME" < database/schema.sql
```

Проверьте подключение с правами приложения и запустите сервер из этой же папки.

```bash
php -r 'require "includes/db.php"; echo db()->query("SELECT DATABASE()")->fetchColumn(), PHP_EOL;'
php -S 127.0.0.1:8012 -t .
```

Первая команда должна вывести `makar_review_12`. Откройте http://127.0.0.1:8012/ . Для остановки сервера нажмите Ctrl+C.

## Рабочий стол

Главная выбирает до пяти опубликованных записей. Один запрос связывает каждую запись с автором и категорией через LEFT JOIN. Пустая ссылка допускается схемой №10. Счётчики используют LEFT JOIN и COUNT(p.id), поэтому пустая категория показывает 0. Второй блок виджета получает до пяти последних комментариев к опубликованным записям.

Поиск использует MATCH(title, content) AGAINST (?). Список и COUNT(*) применяют одинаковые условия. Ссылки пагинации сохраняют q и category. Для проверки можно создать шестую опубликованную запись, перейти вперёд и вернуться назад.

## Проверка индексов через EXPLAIN

Использована изолированная копия базы в MariaDB с 11 опубликованными записями, из которых две относились к категории 2. Запрос повторяет выборку страницы с фильтром категории.

```sql
EXPLAIN SELECT p.*, u.username, c.name, c.slug
FROM posts p
LEFT JOIN users u ON u.id = p.user_id
LEFT JOIN categories c ON c.id = p.category_id
WHERE p.status = 'published' AND p.category_id = 2
ORDER BY p.created_at DESC, p.id DESC LIMIT 5;
```

Для сравнения перед JOIN после `FROM posts p` указывалось `IGNORE INDEX (idx_posts_category, idx_posts_created)`. Ниже показана строка плана для таблицы p. Поле rows содержит оценку оптимизатора.

| Условие | type | key | rows |
|---|---|---|---:|
| Оба индекса исключены из выбора | ALL | NULL | 11 |
| Обычная выборка | ref | idx_posts_category | 2 |

Во втором плане MariaDB находит строки категории по индексу и затем сортирует их по дате. На другой выборке оптимизатор может выбрать другой план.
