# Мой дневник — итоговый проект курса (лабораторная №15)

Автор: **Монахов Валентин**, группа 8-24 ИСиТ.

«Мой дневник» — блог студента-программиста на PHP 8 и MySQL 8: учёба, шахматы, путешествия по Узбекистану и технологии. Записи хранятся в базе, главная страница работает постранично (JOIN, пагинация, поиск FULLTEXT, фильтр по категориям), записи можно создавать, менять и удалять после входа в аккаунт. Интерфейс быстрый (живой поиск с debounce, делегирование событий) и защищён от XSS, SQL-инъекций и CSRF. Фреймворков нет: чистый PHP, PDO и JavaScript.

![Главная](docs/main.png)

## Как запустить

Нужны PHP 8 с расширением `pdo_mysql` и MySQL 8. Находясь в папке проекта (`lab-15-final/Monakhov`), выполните три команды.

### macOS / Linux

```bash
cp .env.example .env
mysql -u root -p < database/schema.sql
php -S localhost:8000 -t . router.php
```

### Windows (cmd)

```bat
copy .env.example .env
mysql -u root -p < database\schema.sql
php -S localhost:8000 -t . router.php
```

PowerShell: вторая команда — `Get-Content database\schema.sql | mysql -u root -p`. Установка: PHP — https://windows.php.net/download (папку добавить в `PATH`, в `php.ini` включить `extension=pdo_mysql` и `extension=mbstring`), MySQL 8 или XAMPP / OpenServer.

Затем откройте http://localhost:8000/index.php. В `.env` по умолчанию `DB_USER=root` и пустой пароль; если у вашего MySQL другой пользователь или пароль, впишите их в `.env` (файл в `.gitignore` и в репозиторий не попадает). Схему можно импортировать повторно: ошибок не будет, данные не задвоятся. Остановка сервера — `Ctrl+C`.

`router.php` нужен встроенному серверу PHP, чтобы не отдавать `.env`, `includes/`, `database/` и `tests/` как обычные файлы (на Apache это делает `.htaccess`).

Проверка работающего сайта одной командой (любая ОС): `php tests/smoke.php`.

## Скриншоты

| Запись | Новая запись (после входа) |
|---|---|
| ![Запись](docs/post.png) | ![Добавление](docs/add.png) |

| Вход | Регистрация |
|---|---|
| ![Вход](docs/login.png) | ![Регистрация](docs/register.png) |

## Схема базы данных

База `diary_lab15` (utf8mb4), файл `database/schema.sql`.

| Таблица | Поля | Связи и индексы |
|---|---|---|
| `users` | `id`, `username` (UNIQUE), `email` (UNIQUE), `password_hash`, `role` (author / admin), `created_at` | — |
| `categories` | `id`, `name`, `slug` (UNIQUE) | учёба, шахматы, путешествия, технологии |
| `posts` | `id`, `user_id`, `category_id`, `title`, `content`, `status` (published / draft), `created_at`, `updated_at` | `user_id` → `users` (SET NULL), `category_id` → `categories` (RESTRICT), индексы по дате, категории, автору, FULLTEXT `(title, content)` |
| `comments` | `id`, `post_id`, `user_id`, `content`, `status`, `created_at` | `post_id` → `posts` (CASCADE), `user_id` → `users` (SET NULL), индекс по `post_id` |

В схему включены 120 записей и 604 комментария, сгенерированных рекурсивным запросом, чтобы пагинация и поиск были осмысленными.

## Структура проекта

```
index.php                главная: JOIN, пагинация, поиск, категории, свежие комментарии
about.php                страница «О блоге»
posts/                   index, view, add, edit, delete, _form (CRUD)
users/                   register, login, logout
api/posts.php            JSON для живого поиска
includes/                env.php, db.php, functions.php, header.php, footer.php
js/main.js               живой поиск (debounce), делегирование, throttle, DocumentFragment
js/validate.js           проверка форм на клиенте
css/style.css            тема на CSS-переменных, адаптивная вёрстка
database/                schema.sql, explain_demo.sql, n_plus_one.php, attack_demo.sh
tests/smoke.php          автоматическая проверка работающего сайта
router.php, .htaccess    закрытие служебных файлов
.env.example             шаблон настроек (без пароля)
```

## Основные функции (`includes/functions.php`)

| Группа | Функции |
|---|---|
| Вывод | `e()`, `formatDate()`, `getCategories()`, `categoryLabel()`, `getStatuses()` |
| Выборки | `getPostsWithMeta()`, `getTotalPostsCount()`, `getCategoryCounts()`, `getRecentComments()`, `getPost()`, `getAllPostsPage()`, `getAllPostsCount()` |
| Поиск и пагинация | `buildFulltextQuery()`, `buildPostsFilter()`, `bindAll()`, `paginationWindow()`, `pageUrl()` |
| CRUD | `addPost()`, `updatePost()`, `deletePost()`, `validatePost()` |
| Сообщения | `setFlash()`, `popFlash()`, `notFound()` |
| Пользователи | `findUserByEmail()`, `isLoggedIn()`, `currentUserId()`, `currentUsername()`, `canModify()`, `require_login()` |
| Защита от CSRF | `csrf_token()`, `csrf_field()`, `verify_csrf()`, `require_csrf()` |

В `includes/db.php`: `db()` (одно PDO-подключение, параметры из `.env`) и `dbQueryCount()`.

## Тестирование

Ручной чек-лист (прогнан перед сдачей):

| Что проверено | Результат |
|---|---|
| Главная, страницы 1 и 2 пагинации, фильтр категории, поиск «бухар» | работает |
| Живой поиск: набор слова даёт один запрос (debounce 300 мс) | работает |
| Добавление, правка, удаление записи после входа | работает |
| Гость видит записи, но не видит ссылок «Изменить» / «Удалить»; `posts/add.php` ведёт на вход | работает |
| Регистрация: ошибки на клиенте и на сервере; вход с неверным паролем | общая ошибка |
| `<script>` в заголовке записи | виден как текст |
| `' OR 1=1 --` в поиске и в форме входа | ничего не находит |
| POST без токена и с неверным токеном | 403 |
| Телефон (375 px) и десктоп | вёрстка не ломается |
| `.env`, `includes/`, `database/` по URL | 404 |

Автоматически: `php tests/smoke.php` выполняет 12 проверок (страницы отвечают, пагинация, SQL-инъекция, 403 без токена, 404, 405 для GET на выход, закрытый `.env`).

## Чек-лист защиты

- [x] Git-история: коммит по каждой лабораторной, ветка `students` — `git log --oneline` содержит коммиты `[lab-01]` … `[lab-15] Monakhov`.
- [x] README оформлен: описание, схема БД, список функций, инструкция запуска (этот файл).
- [x] Адаптивная вёрстка: медиа-запросы в `css/style.css`, проверено на 375 px.
- [x] Данные в MySQL, вывод через prepared statements: все запросы в `includes/functions.php` подготовленные, `LIMIT`/`OFFSET` — целые числа.
- [x] Полный CRUD: `posts/add.php`, `view.php`, `edit.php`, `delete.php` (удаление только POST с токеном).
- [x] Поиск и фильтр по категориям: `?q=`, `?category=`, FULLTEXT-индекс.
- [x] Формы валидируются на клиенте (`js/validate.js`) и на сервере (`validatePost()`, `register.php`).
- [x] Вывод экранирован (`e()` = `htmlspecialchars`), SQL-инъекции невозможны: см. «Тестирование».
- [x] Секреты не в коде: доступы БД только в `.env` (`git check-ignore -v .env` показывает правило `.gitignore`).
- [x] Проект запускается на чистой копии по инструкции из README: три команды, проверено копированием в пустую папку.

## Личный отчёт

За курс я прошёл путь от статической HTML-страницы до полноценного PHP-приложения с базой данных: научился верстать семантично и адаптивно, писать DOM-скрипты и `fetch`, проектировать схему MySQL с внешними ключами и индексами, писать JOIN и пагинацию, обращаться к базе только через PDO и prepared statements, защищать формы от XSS и CSRF и хранить пароли через `password_hash`. Пригодится всё: на парах по базам данных и веб-программированию я могу собирать небольшие сервисы целиком, объяснять, почему запрос медленный (`EXPLAIN`) и почему данные нельзя подставлять в SQL строкой, и работать в общем репозитории через ветки и осмысленные коммиты.

Самым сложным оказалась безопасность: проблема не в синтаксисе, а в дисциплине, ведь уязвимость создаёт одно забытое место. Я справился с этим, превратив проверки в привычку: единая функция `e()`, единый `require_csrf()`, а потом реальные атаки через curl и автоматический `tests/smoke.php`. Самой ценной для меня оказалась лабораторная №12 про JOIN, индексы и пагинацию: цифры `EXPLAIN` (перебор 604 строк против 5) наглядно показали, зачем нужно проектирование схемы, и после неё я перестал воспринимать базу как «просто хранилище».
