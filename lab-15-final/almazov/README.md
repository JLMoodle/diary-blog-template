
# Мой дневник — итоговый проект

**Автор:** Рудольф Алмазов · **Папка сдачи:** `lab-15-final/almazov/`

Блог-дневник студента ИСиТ: заметки об учёбе, технологиях, хобби и жизни. Серверная часть — PHP 8 (PDO), база — MySQL / MariaDB, клиентская — HTML, CSS и оптимизированный JavaScript без библиотек. Проект собран из лабораторных №1–14.

![Главная страница](docs/main.png)

## Возможности
- Записи, категории, комментарии, пользователи с ролями (`user`, `admin`), черновики.
- Полный CRUD записей: создание, чтение, изменение, удаление (удаление только POST с подтверждением, PRG-редиректы, 404 для неверных id).
- Поиск (FULLTEXT с запасным `LIKE` для коротких запросов) и фильтр по категориям; пагинация с сохранением фильтров; живой поиск с debounce.
- Регистрация и вход, права доступа (менять запись может автор или администратор), CSRF-токены, защита от XSS и SQL-инъекций, заголовки безопасности.
- Адаптивная вёрстка: 1280 px — контент и сайдбар, 375 px — одна колонка и вертикальное меню (на 375 px горизонтальной прокрутки нет).

## Как запустить (3 шага)
1. **База данных.** Импортируйте схему (она пересоздаёт таблицы и заполняет учебные данные):
   ```bash
   mysql -u root -p < database/schema.sql
   ```
2. **Конфигурация.** `cp .env.example .env` и впишите `DB_USER` / `DB_PASS` (`.env` не попадает в Git).
3. **Сервер.** `php -S localhost:8000 -t . router.php` и откройте http://localhost:8000/index.php
   (в XAMPP — положите папку в `htdocs` и откройте её в браузере; `.htaccess` закрывает служебные файлы).

Демо-пользователи (пароль у всех `Diary2026!`): `rudolf@example.com` (админ), `anna@example.com`, `timur@example.com`. Для PHP нужны расширения `pdo_mysql` и `mbstring`.

## Структура
```text
lab-15-final/almazov/
├── api/posts.php        # JSON для живого поиска
├── css/style.css        # тема на CSS-переменных, Grid/Flexbox, медиазапросы
├── database/            # schema.sql (+ bench_explain.sql для замеров EXPLAIN)
├── docs/                # скриншоты
├── img/                 # иконки категорий (SVG)
├── includes/            # db.php, env.php, functions.php, header.php, footer.php, post_form.php
├── js/main.js           # делегирование, debounce, throttle, DocumentFragment
├── posts/               # index, view, add, edit, delete
├── users/               # register, login, logout
├── tests/               # smoke.sh, crud.sh, security.sh
├── index.php, about.php
├── router.php, .htaccess
├── .env.example, .gitignore
└── README.md
```

## Схема базы данных
```text
users (id PK, username UQ, email UQ, password_hash, role ENUM, created_at)
categories (id PK, name, slug UQ)
posts (id PK, user_id FK→users SET NULL, category_id FK→categories SET NULL,
       title, content, status ENUM(draft, published), created_at, updated_at)
comments (id PK, post_id FK→posts CASCADE, user_id FK→users SET NULL, content, created_at)
```
Индексы: `created_at`, `(category_id, status, created_at)`, `user_id`, `FULLTEXT(title, content)`, `comments(post_id, created_at)`. Обоснование каждого правила удаления — в комментариях `database/schema.sql`.

## Как проверялось
Все проверки выполнялись на **настоящих PHP 8.3 и MariaDB 10.11** (локально):

| Набор | Что проверяет | Результат |
|---|---|---|
| `tests/smoke.sh` | основные страницы, 404, редирект гостя, API, поиск, закрытый `.env` | 9 из 9 |
| `tests/crud.sh` | CRUD под логином и CSRF, 404 для неверных id при GET и POST, PRG, каскад | 29 из 29 |
| `tests/security.sh` | XSS, SQL-инъекции, CSRF, права, черновики, регистрация, хеши, сессии, закрытые файлы | 59 из 59 |

Запуск: `tests/smoke.sh localhost:8000` (остальным скриптам нужен ещё `mysql -uroot` для проверок в БД). Дополнительно: HTML лабораторных 2–6 прошёл валидатор W3C без замечаний; JS лаб 4–6 проверен тестами в jsdom; EXPLAIN «до/после» и замеры JavaScript — в README лаб 12 и 13.

![Поиск](docs/search.png)

## Безопасность — кратко
Экранирование всего вывода (`e()`, `textContent`), CSP без встроенных скриптов, подготовленные запросы, CSRF-токены с `hash_equals`, `password_hash`/`password_verify`, `session_regenerate_id` при входе, cookie `HttpOnly` + `SameSite`, секреты в `.env`, закрытые служебные пути. Подробности и ограничения — в README лабы 14.

## Что не проверялось
- Работа в Chrome DevTools Performance, Lighthouse и в реальных мобильных браузерах: адаптивность проверена в headless Chrome на ширинах 375 и 1280 px и по CSS.
- MySQL 8 (проверка шла на MariaDB 10.11; схема написана без MariaDB-специфичных конструкций, но запуск на MySQL я не выполнял).
- Apache/XAMPP (использовался встроенный сервер PHP; `.htaccess` не запускался).
- Нагрузочное тестирование и защита от перебора паролей.

## Скриншоты
| Регистрация | Новая запись | Мобильная версия (375 px) |
|---|---|---|
| ![Регистрация](docs/register.png) | ![Добавление](docs/add.png) | ![375 px](docs/mobile.png) |

## Итоговый отчёт
Курс собран из 15 этапов в одном проекте: от `git commit` и семантической разметки (лабы 1–2), CSS-темы и адаптива (3), JavaScript с DOM, `localStorage` и `fetch` (4–6), через PHP, формы и PDO (7–9), схему из четырёх таблиц и CRUD (10–11), к оптимизации SQL и JavaScript (12–13), защите и итоговой сборке (14–15). Самое трудное: правила удаления в схеме и последствия `SET NULL` (из-за них пришлось использовать `LEFT JOIN`), а также аккуратный 404 для неверного `id` при POST. Что улучшить дальше: добавление комментариев с формы, ограничение числа попыток входа, загрузка изображений.
