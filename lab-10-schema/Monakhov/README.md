# Лабораторная работа №10. MySQL: схема БД, связи, ключи, ограничения — Монахов Валентин, группа 8-24 ИСиТ

Блог-дневник «Мой дневник». База `diary_lab10` теперь содержит полную нормализованную схему: `users`, `categories`, `posts`, `comments` с первичными и внешними ключами, `UNIQUE`, `ENUM`, `CHECK` и индексами (в том числе `FULLTEXT`). Сайт работает с новой схемой: записи читаются через PDO, черновики (`status = 'draft'`) на главной не показываются, а автор новой записи берётся из `users`.

Все пути строятся через `__DIR__`, имена файлов в нижнем регистре, кодировка UTF-8 (LF, без BOM), хост БД — `127.0.0.1`: проект одинаково работает на macOS, Linux и Windows.

## Как запустить

> Подробная пошаговая инструкция для macOS и Windows (установка PHP и MySQL/XAMPP, файл `.env`, импорт базы, частые ошибки) — в README итогового проекта: [lab-15-final/Monakhov/README.md](../../lab-15-final/Monakhov/README.md#как-запустить).

Нужны PHP 8 с расширением `pdo_mysql` и MySQL 8 (проверка: `php -v`, `php -m | grep pdo_mysql`, `mysql --version`).

### macOS / Linux

```bash
brew install php mysql && brew services start mysql    # Linux: sudo apt install php-cli php-mysql mysql-server
cd lab-10-schema/Monakhov
cp .env.example .env                  # впишите DB_USER и DB_PASS
mysql -u root -p < database/schema.sql
php -S localhost:8000 -t .
```

### Windows (PowerShell или cmd)

1. Установите PHP 8 (https://windows.php.net/download, добавьте папку в `PATH`) и MySQL 8 либо XAMPP / OpenServer.
2. В `php.ini` раскомментируйте `extension=pdo_mysql` (и `extension=mbstring`).
3. В папке проекта:

```powershell
cd lab-10-schema\Monakhov
copy .env.example .env
notepad .env
mysql -u root -p < database\schema.sql
php -S localhost:8000 -t .
```

В PowerShell вместо `<` используйте: `Get-Content database\schema.sql | mysql -u root -p`.

Откройте http://localhost:8000/index.php. Остановка сервера — `Ctrl+C`. Схему можно импортировать сколько угодно раз: ошибок не будет, данные не задвоятся. `.env` сохраняйте в UTF-8 без BOM (CRLF парсер понимает).

## Схема

| Таблица | Ключи и связи | Правила |
|---|---|---|
| `users` | PK `id`; UNIQUE `username`, `email` | `password_hash` NOT NULL, `role` ENUM(author, admin) |
| `categories` | PK `id`; UNIQUE `slug` | `name` NOT NULL |
| `posts` | FK `category_id` → categories **RESTRICT**; FK `user_id` → users **SET NULL** | `status` ENUM(draft, published), CHECK длины заголовка, индексы по `created_at`, FK-колонкам, FULLTEXT(title, content) |
| `comments` | FK `post_id` → posts **CASCADE**; FK `user_id` → users **SET NULL** | `status` ENUM(visible, hidden), CHECK непустого текста, индекс по `post_id` |

Копия `schema.sql` для сдачи лежит также в `lab-10-schema/database/Monakhov/`.

## Структура

```
index.php               главная (только published), поиск и фильтр
posts/add.php           форма добавления, INSERT с user_id = 1
database/schema.sql     полная схема diary_lab10 + начальные данные
.env.example            шаблон настроек подключения (без пароля)
includes/               env.php, db.php, functions.php, header.php, footer.php
```

## Ответы на вопросы самопроверки

- **Что будет с записью `draft`, если удалить категорию?** В моей схеме у `posts.category_id` стоит `ON DELETE RESTRICT`: пока в категории есть хотя бы одна запись (в том числе черновик), MySQL откажет в удалении с ошибкой 1451. Сначала записи нужно перенести в другую категорию или удалить.
- **Зачем `UNIQUE` на `email` и `username`?** По ним пользователя находят при входе. Без `UNIQUE` появятся два аккаунта с одним email, и будет непонятно, под кем входить и кому отправлять сброс пароля.
- **Зачем `slug`?** Он читаем (`?category=chess`), стабилен и не раскрывает внутренний номер строки; `id` в URL менее понятен и зависит от порядка добавления.
- **Что будет без индекса `comments.post_id`?** Каскадное удаление записи и вывод её комментариев сканировали бы всю таблицу комментариев. Для внешнего ключа MySQL создаёт такой индекс сам, но явный индекс показывает намерение и есть в схеме.
