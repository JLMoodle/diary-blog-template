# Мой дневник — итоговый проект курса (Алиев Махмуд, 8-24 ИСиТ)

Блог-дневник студента ИСиТ на **PHP 8 + MySQL 8** без фреймворков: записи с категориями и авторами, поиск, пагинация,
полный CRUD, регистрация и вход, защита от XSS, SQL-инъекций и CSRF. Проект собирался 15 лабораторными работами
от статичной HTML-страницы до приложения с базой данных.

![Главная](docs/main.png)

## Запуск за 3 шага

```bash
cd lab-15-final/aliev

# 1. Доступы к базе (файл .env в git не попадает)
cp .env.example .env            # впишите DB_USER и DB_PASS

# 2. Схема и данные (оба файла можно импортировать повторно)
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql

# 3. Сервер
php -S localhost:8000 -t .      # открыть http://localhost:8000/index.php
```

Нужны PHP 8.1+ с расширением `pdo_mysql` и MySQL 8. Демонстрационный автор `aliev` из `seed.sql` служебный (войти под ним нельзя) —
для работы зарегистрируйтесь на странице «Регистрация».

## Что умеет

| Возможность | Реализация |
|---|---|
| Главная: записи с автором и категорией одним `LEFT JOIN`, по 5 на страницу | `index.php`, `getPostsWithMeta()` |
| Фильтр по категории, счётчики категорий (`GROUP BY`) | сайдбар главной, `getCategoryCounts()` |
| Поиск по тексту через `FULLTEXT` (`MATCH … AGAINST`) | `buildPostFilter()` |
| Живой поиск без перезагрузки: debounce 300 мс, отмена устаревших запросов | `js/main.js`, `api/posts.php` |
| Пагинация, фильтры не теряются при переходе | `buildUrl()` |
| Свежие комментарии | `getRecentComments()` |
| CRUD записей: создать, прочитать, изменить, удалить (удаление — через страницу подтверждения и POST) | `posts/*.php` |
| Регистрация и вход, выход по POST | `users/*.php` |
| Гость читает записи, но не меняет; изменять и удалять может автор или администратор | `requireLogin()`, `canModify()` |
| Честные страницы 404 для неверного id (и на GET, и на POST) | `abortNotFound()`, `postIdFromQuery()` |
| Адаптивная вёрстка: на 375 px сайдбар под контентом, меню вертикальное | `css/style.css` |

| Главная на телефоне | Живой поиск | Вход | Новая запись |
|---|---|---|---|
| ![](docs/mobile.png) | ![](docs/search.png) | ![](docs/login.png) | ![](docs/add.png) |

## Схема базы данных

```
users                     categories              posts                              comments
-----                     ----------              -----                              --------
id PK                     id PK                   id PK                              id PK
username UNIQUE           name                    title                              post_id FK -> posts.id (CASCADE)
email UNIQUE              slug UNIQUE             content                            user_id FK -> users.id (SET NULL)
password_hash (bcrypt)                            created_at                         content
role ENUM(user,admin)                             status ENUM(draft,published)       created_at
created_at                                        user_id FK -> users.id (SET NULL)
                                                  category_id FK -> categories.id (SET NULL)
```

- `ON DELETE SET NULL` у записей: удаление автора или категории не уничтожает записи (на главной они остаются, `LEFT JOIN`).
- `ON DELETE CASCADE` у комментариев: комментарий не живёт без записи.
- Индексы: `UNIQUE` на `username`, `email`, `slug`; `FULLTEXT (title, content)`; составные `(status, created_at)` и `(category_id, status, created_at)` (лаба 12).

## Структура проекта

```
index.php            главная (JOIN, поиск, пагинация)
api/posts.php        JSON для живого поиска
posts/               add / view / edit / delete / index
users/               register / login / logout
includes/            functions.php (БД-функции, CSRF, вход), db.php (PDO), env.php, header/footer
js/main.js           делегирование, debounce, throttle, рендер через DocumentFragment
css/style.css        тема на CSS-переменных, Grid, медиазапросы 768 и 480 px
database/            schema.sql, seed.sql, benchmark.php (замеры индексов)
tools/               security-check.sh, smoke.sh, measure.py (+ main-naive.js — версия «до»)
docs/                скриншоты
```

## Проверки

```bash
bash tools/smoke.sh http://localhost:8000            # коды ответов основных страниц и скрытие черновика от гостя (16 проверок)
bash tools/security-check.sh http://localhost:8000   # XSS, SQL-инъекции, CSRF, пароли, права (18 проверок)
bash tools/draft-check.sh http://localhost:8000      # чтение черновиков: гость / другой пользователь / автор / админ (15 проверок, нужен mysql)
php database/benchmark.php 200000                     # EXPLAIN и время «до/после» индексов
python3 tools/measure.py http://localhost:8000        # замеры JS «до/после» (нужен Playwright)
```

Результаты запуска в тестовом окружении: smoke — 16 из 16, security-check — 18 из 18, draft-check — 15 из 15; замеры индексов и JS — в README лаб 12 и 13
(например, `COUNT(*)` для пагинации ускорился с 59 до 5 мс на 200 тыс. записей, вывод 500 карточек — с 3000 до 9 мс).

## Кто что читает (черновики)

Опубликованную запись читает любой. Черновик (`status = 'draft'`) читают только его автор и администратор, остальным он недоступен везде:
прямой просмотр `posts/view.php?id=…` отвечает 404, в списке «Все записи» черновика нет, а блок «Последние комментарии» не показывает комментарии
к чужим черновикам. Правило одно (`canReadPost()` и `postVisibilitySql()` в `includes/functions.php`), на нём построены `getPosts()`,
`getRecentComments()` и `view.php`. Автору в списке «Все записи» его черновик виден с пометкой. Право на изменение (`canModify()`) работает отдельно и не заменяет проверку чтения.

## Безопасность

Подробно — в README лабы 14. Коротко: весь вывод через `e()` / `textContent`; в SQL значения только параметрами; CSRF-токен в каждой POST-форме
(`hash_equals`, 403 при отказе); пароли через `password_hash` / `password_verify`; `session_regenerate_id` при входе; cookie `HttpOnly` + `SameSite=Lax`;
CSP и другие защитные заголовки; секреты только в `.env` (его нет в git, шаблон — `.env.example`).

## Ограничения

- Нет ограничения числа попыток входа, подтверждения e-mail и сброса пароля.
- FULLTEXT ищет целые слова без морфологии и слова от 3 символов («теннис» не найдёт «теннису»).
- Глубокие страницы пагинации (`OFFSET` в десятки тысяч) медленные; решение — постраничность по ключу, в проект не входит.
- Проект не развёрнут на хостинге, запускается локально.
- Замеры сняты в одном тестовом окружении без другой нагрузки; на другом компьютере абсолютные цифры будут другими.

## Чек-лист 15 лабораторных

| № | Тема | Папка | Что в ней |
|---|---|---|---|
| 01 | Git и GitHub | [`lab-01-git/aliev`](../../lab-01-git/aliev) | личный блок «Студент» |
| 02 | Семантический HTML | [`lab-02-html/aliev`](../../lab-02-html/aliev) | две страницы, `header/nav/main/section/article/aside/footer` |
| 03 | CSS и адаптивность | [`lab-03-css/aliev`](../../lab-03-css/aliev) | CSS-переменные, Grid, медиазапросы 768/480 px |
| 04 | JS: данные и функции | [`lab-04-js/aliev`](../../lab-04-js/aliev) | массив записей, `renderPosts`, сортировка, фильтр |
| 05 | DOM, формы, localStorage | [`lab-05-js-dom/aliev`](../../lab-05-js-dom/aliev) | карточки через DOM, валидация, сохранение |
| 06 | Fetch API и JSON | [`lab-06-fetch/aliev`](../../lab-06-fetch/aliev) | загрузка из `data/posts.json`, состояния загрузки и ошибки |
| 07 | PHP: серверный рендеринг | [`lab-07-php/aliev`](../../lab-07-php/aliev) | массив записей, `require`, `e()` |
| 08 | PHP: GET и POST | [`lab-08-get-post/aliev`](../../lab-08-get-post/aliev) | форма, валидация, поиск |
| 09 | MySQL и PDO | [`lab-09-mysql/aliev`](../../lab-09-mysql/aliev) | таблица `posts`, PDO, prepared statements |
| 10 | Схема БД и связи | [`lab-10-schema/aliev`](../../lab-10-schema/aliev) | четыре таблицы, FK, индексы, FULLTEXT |
| 11 | CRUD | [`lab-11-crud/aliev`](../../lab-11-crud/aliev) | создание, просмотр, правка, удаление, 404 |
| 12 | SQL + PHP | [`lab-12-sql-php/aliev`](../../lab-12-sql-php/aliev) | JOIN, GROUP BY, пагинация, FULLTEXT, EXPLAIN |
| 13 | Оптимизация JS | [`lab-13-js-opt/aliev`](../../lab-13-js-opt/aliev) | делегирование, debounce, throttle, фрагменты, замеры |
| 14 | Защита | [`lab-14-security/aliev`](../../lab-14-security/aliev) | XSS, SQL-инъекции, CSRF, пароли, сессии |
| 15 | Финальный проект | эта папка | сборка, README, скриншоты, проверки |

## Личный отчёт

В ходе курса я собрал одно приложение от статичной страницы до блога на PHP и MySQL: научился размечать страницы семантическим HTML и
верстать адаптивно на CSS Grid, писать на JavaScript работу с данными, DOM, формами и `fetch`, а на сервере — выводить данные через PDO,
проектировать связанные таблицы с внешними ключами и индексами, делать пагинацию и полнотекстовый поиск, реализовывать CRUD, регистрацию и вход.
Отдельно я познакомился с типовыми уязвимостями и их закрытием: экранированием вывода, параметризованными запросами, CSRF-токенами и хешированием паролей.

В проекте на парах мне пригодится умение быстро собрать работающее приложение вокруг базы данных, проверять его автоматическими скриптами и подтверждать улучшения замерами,
а не ощущениями: например, часть индексов из лабы 12 на тестовых данных ничего не ускорила, и это записано в отчёте так, как есть. Главные слабые места, которые я знаю и описал выше, —
отсутствие ограничения попыток входа и медленные глубокие страницы; их стоит закрыть в первую очередь, если проект будет жить дальше.
