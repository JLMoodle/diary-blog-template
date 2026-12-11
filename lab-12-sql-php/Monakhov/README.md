# Лабораторная работа №12. SQL + PHP: JOIN, агрегация, индексы и пагинация — Монахов Валентин, группа 8-24 ИСиТ

Блог-дневник «Мой дневник». База `diary_lab12` (схема из лабораторных №10–11) дополнена учебными данными: 120 записей и 604 комментария, сгенерированные прямо в SQL (рекурсивный CTE), чтобы пагинация и `EXPLAIN` были осмысленными. Главная работает так: одна выборка с `JOIN` (автор, категория, число комментариев), счётчики категорий через `GROUP BY`, пять свежих комментариев, пагинация `?page=N` по 5 записей (`LIMIT ? OFFSET ?` через prepared statements) и поиск по FULLTEXT-индексу (`MATCH ... AGAINST`). Поиск, категория и страница сохраняются в ссылках пагинации.

Все пути строятся через `__DIR__`, имена файлов в нижнем регистре, кодировка UTF-8 (LF, без BOM), хост БД — `127.0.0.1`: проект одинаково работает на macOS, Linux и Windows.

## Как запустить

> Подробная пошаговая инструкция для macOS и Windows (установка PHP и MySQL/XAMPP, файл `.env`, импорт базы, частые ошибки) — в README итогового проекта: [lab-15-final/Monakhov/README.md](../../lab-15-final/Monakhov/README.md#как-запустить).

Нужны PHP 8 с расширением `pdo_mysql` и MySQL 8 (проверка: `php -v`, `php -m | grep pdo_mysql`, `mysql --version`).

### macOS / Linux

```bash
brew install php mysql && brew services start mysql    # Linux: sudo apt install php-cli php-mysql mysql-server
cd lab-12-sql-php/Monakhov
cp .env.example .env                  # впишите DB_USER и DB_PASS
mysql -u root -p < database/schema.sql
php -S localhost:8000 -t .
```

### Windows (PowerShell или cmd)

1. Установите PHP 8 (https://windows.php.net/download, добавьте папку в `PATH`) и MySQL 8 либо XAMPP / OpenServer.
2. В `php.ini` раскомментируйте `extension=pdo_mysql` (и `extension=mbstring`).
3. В папке проекта:

```powershell
cd lab-12-sql-php\Monakhov
copy .env.example .env
notepad .env
mysql -u root -p < database\schema.sql
php -S localhost:8000 -t .
```

В PowerShell вместо `<` используйте: `Get-Content database\schema.sql | mysql -u root -p`.

Откройте http://localhost:8000/index.php. Остановка сервера — `Ctrl+C`. Схему можно импортировать сколько угодно раз: ошибок не будет, данные не задвоятся. `.env` сохраняйте в UTF-8 без BOM (CRLF парсер понимает).

## Запросы главной

| Что | Функция | Приём |
|---|---|---|
| Записи страницы + автор + категория + число комментариев | `getPostsWithMeta()` | `JOIN`, `LEFT JOIN` на подзапрос с `GROUP BY`, `LIMIT ? OFFSET ?` |
| Число страниц | `getTotalPostsCount()` | `COUNT(*)` с тем же `WHERE`, `ceil(total / PER_PAGE)` |
| «N записей в категории» | `getCategoryCounts()` | `LEFT JOIN` + `GROUP BY c.id` |
| Свежие комментарии | `getRecentComments()` | `JOIN posts`, `ORDER BY created_at DESC LIMIT 5` |
| Поиск | `buildFulltextQuery()` | `MATCH(title, content) AGAINST (? IN BOOLEAN MODE)`, «бухар» превращается в `+бухар*` |

`LIMIT` и `OFFSET` привязываются через `bindValue(..., PDO::PARAM_INT)`: при `execute([...])` числа уходят строками и MySQL отвечает синтаксической ошибкой. В подвале страницы выводится число SQL-запросов (класс `CountingPDO` в `includes/db.php`): на главной их всегда 4, сколько бы записей ни было на странице.

## EXPLAIN до и после индекса

Скрипт `database/explain_demo.sql` убирает индекс `idx_comments_post` (вместе с внешним ключом, которому он нужен), делает `EXPLAIN`, возвращает индекс и повторяет `EXPLAIN`. Запуск: `mysql -u root -p diary_lab12 -t < database/explain_demo.sql`.

| Запрос | До | После |
|---|---|---|
| `SELECT ... FROM comments WHERE post_id = 57` | `type: ALL`, `key: NULL`, `rows: 604` | `type: ref`, `key: idx_comments_post`, `rows: 5` |
| `WHERE title LIKE '%Бухара%' OR content LIKE '%Бухара%'` | `type: ALL`, `rows: 120` | — (индекс не помогает) |
| `WHERE MATCH(title, content) AGAINST ('+бухара*' IN BOOLEAN MODE)` | — | `type: fulltext`, `key: ft_posts_search`, `rows: 1` |

Устранение N+1 показывает `php database/n_plus_one.php`: цикл «запрос на каждую запись» делает 16 запросов на 5 записей, версия с `JOIN` — 1.

## Структура

```
index.php               главная: JOIN, пагинация, FULLTEXT-поиск, сайдбар
posts/                  index (постранично), view, add, edit, delete, _form
database/schema.sql     схема diary_lab12 + 114 сгенерированных записей и 600 комментариев
database/explain_demo.sql   EXPLAIN до/после индекса
database/n_plus_one.php     сравнение N+1 и JOIN (CLI)
.env.example            шаблон настроек подключения (без пароля)
includes/               env.php, db.php (CountingPDO), functions.php, header.php, footer.php
```

## Ответы на вопросы самопроверки

- **Что вернёт `JOIN` для записи без категории и что изменит `LEFT JOIN`?** Обычный `JOIN` (INNER) не вернёт такую запись вообще: пары в `categories` нет. `LEFT JOIN` оставит запись, а колонки категории будут `NULL`. В моей схеме `category_id` обязателен, но пользователей это касается: `LEFT JOIN users` сохраняет записи, у которых автор удалён (`user_id` стал `NULL`).
- **Почему группировать правильнее по `c.id`, а не по `c.name`?** Имена категорий могут совпасть, и две разные категории слились бы в одну строку; `id` уникален. Поэтому в `GROUP BY` я пишу `c.id, c.name, c.slug`.
- **Чем `WHERE count > 1` отличается от `HAVING count > 1`?** `WHERE` фильтрует строки до группировки и не знает про агрегаты, поэтому с `COUNT(*)` он недопустим. `HAVING` проверяет результат агрегации после `GROUP BY`.
- **Зачем `LIMIT ? OFFSET ?` через параметры?** Номер страницы приходит из адресной строки; подстановка в строку SQL открывает путь инъекции. Через `bindValue(..., PDO::PARAM_INT)` в запрос попадают только целые числа.
- **FULLTEXT против `LIKE '%…%'`?** Из-за ведущего `%` обычный индекс не работает, и MySQL перебирает всю таблицу (`type: ALL`). FULLTEXT-индекс хранит слова, и `MATCH ... AGAINST` ищет по нему (`type: fulltext`). Минус FULLTEXT: слова короче 3 символов не индексируются, поэтому для коротких запросов я использую `LIKE`.
