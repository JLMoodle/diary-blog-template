# Лабораторная работа №9. MySQL: первые таблицы и PDO — Монахов Валентин, группа 8-24 ИСиТ

Блог-дневник «Мой дневник». Записи теперь хранятся в базе MySQL (`diary_lab09`, таблицы `categories` и `posts`) и читаются через PDO: на главной выполняется один `SELECT` с `JOIN`. Поиск, фильтр по категории и добавление записи работают через prepared statements, весь вывод экранирован функцией `e()`.

Все пути строятся через `__DIR__`, имена файлов в нижнем регистре, кодировка UTF-8 (LF, без BOM), хост БД — `127.0.0.1`: проект одинаково работает на macOS, Linux и Windows.

## Как запустить

> Подробная пошаговая инструкция для macOS и Windows (установка PHP и MySQL/XAMPP, файл `.env`, импорт базы, частые ошибки) — в README итогового проекта: [lab-15-final/Monakhov/README.md](../../lab-15-final/Monakhov/README.md#как-запустить).

Нужны PHP 8 с расширением `pdo_mysql` и MySQL 8 (проверка: `php -v`, `php -m | grep pdo_mysql`, `mysql --version`).

### Общие шаги: файл `.env`

Файл `.env` с доступами к БД в git не попадает; в репозитории лежит только шаблон `.env.example`.

### macOS / Linux

```bash
brew install php mysql && brew services start mysql    # Linux: sudo apt install php-cli php-mysql mysql-server
cd lab-09-mysql/Monakhov
cp .env.example .env                  # впишите DB_USER и DB_PASS
mysql -u root -p < database/schema.sql
php -S localhost:8000 -t .
```

### Windows (PowerShell или cmd)

1. Установите PHP 8 (https://windows.php.net/download, добавьте папку в `PATH`) и MySQL 8 либо пакет XAMPP / OpenServer, в котором есть и то и другое.
2. В `php.ini` раскомментируйте строку `extension=pdo_mysql` (и `extension=mbstring`).
3. Откройте терминал в папке проекта:

```powershell
cd lab-09-mysql\Monakhov
copy .env.example .env
notepad .env
mysql -u root -p < database\schema.sql
php -S localhost:8000 -t .
```

В PowerShell вместо `<` используйте: `Get-Content database\schema.sql | mysql -u root -p`.

Откройте http://localhost:8000/index.php (форма — http://localhost:8000/posts/add.php). Остановка сервера — `Ctrl+C`.

Файл `.env` сохраняйте в UTF-8 без BOM; окончания строк CRLF парсер понимает.

## Структура

```
index.php               главная: поиск ?q= и фильтр ?category=, данные из MySQL
about.php               страница «О блоге»
posts/add.php           форма POST: валидация, INSERT, редирект (PRG)
database/schema.sql     база diary_lab09, таблицы categories и posts, 6 записей
.env.example            шаблон настроек подключения (без пароля)
includes/env.php        загрузка .env без библиотек
includes/db.php         db(): PDO (ERRMODE_EXCEPTION, FETCH_ASSOC, utf8mb4)
includes/functions.php  e(), getPosts(), addPost(), getCategories() ...
```

## Ответы на вопросы самопроверки

- **Что возвращает `fetch()` и `fetchAll()`?** `fetch()` возвращает одну строку результата (ассоциативный массив), а `fetchAll()` — массив всех строк. Главная выполняет один запрос `SELECT` независимо от числа записей, а затем перебирает готовый массив циклом.
- **Почему параметры подключения нельзя хардкодить?** Пароль в коде попадает в git и в историю репозитория, а у разных машин (моя, Windows, сервер) параметры разные. Поэтому они лежат в `.env`, который игнорируется git, а в репозитории хранится только `.env.example`.
- **Что сломается без `charset=utf8mb4`?** Соединение пойдёт в кодировке по умолчанию, и кириллица будет приходить и сохраняться «кракозябрами» или знаками вопроса, а эмодзи вообще не сохранятся.
