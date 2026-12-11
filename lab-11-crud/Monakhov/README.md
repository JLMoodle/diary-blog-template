# Лабораторная работа №11. CRUD: создание, чтение, редактирование, удаление — Монахов Валентин, группа 8-24 ИСиТ

Блог-дневник «Мой дневник». Над таблицей `posts` (база `diary_lab11`, схема из лабораторной №10) реализован полный CRUD через PDO: список, просмотр, добавление, редактирование и удаление записей. Все значения передаются только через prepared statements (`?` + `execute([...])`), весь вывод экранирован функцией `e()`. После каждой операции — редирект (PRG) и одноразовое flash-сообщение. Удаление — не ссылкой, а страницей подтверждения и POST-формой.

Все пути строятся через `__DIR__`, имена файлов в нижнем регистре, кодировка UTF-8 (LF, без BOM), хост БД — `127.0.0.1`: проект одинаково работает на macOS, Linux и Windows.

## Как запустить

> Подробная пошаговая инструкция для macOS и Windows (установка PHP и MySQL/XAMPP, файл `.env`, импорт базы, частые ошибки) — в README итогового проекта: [lab-15-final/Monakhov/README.md](../../lab-15-final/Monakhov/README.md#как-запустить).

Нужны PHP 8 с расширением `pdo_mysql` и MySQL 8 (проверка: `php -v`, `php -m | grep pdo_mysql`, `mysql --version`).

### macOS / Linux

```bash
brew install php mysql && brew services start mysql    # Linux: sudo apt install php-cli php-mysql mysql-server
cd lab-11-crud/Monakhov
cp .env.example .env                  # впишите DB_USER и DB_PASS
mysql -u root -p < database/schema.sql
php -S localhost:8000 -t .
```

### Windows (PowerShell или cmd)

1. Установите PHP 8 (https://windows.php.net/download, добавьте папку в `PATH`) и MySQL 8 либо XAMPP / OpenServer.
2. В `php.ini` раскомментируйте `extension=pdo_mysql` (и `extension=mbstring`).
3. В папке проекта:

```powershell
cd lab-11-crud\Monakhov
copy .env.example .env
notepad .env
mysql -u root -p < database\schema.sql
php -S localhost:8000 -t .
```

В PowerShell вместо `<` используйте: `Get-Content database\schema.sql | mysql -u root -p`.

Откройте http://localhost:8000/index.php. Остановка сервера — `Ctrl+C`. Схему можно импортировать сколько угодно раз: ошибок не будет, данные не задвоятся. `.env` сохраняйте в UTF-8 без BOM (CRLF парсер понимает).

## Страницы CRUD

| Страница | Операция | SQL |
|---|---|---|
| `posts/index.php` | Read (список) | `SELECT ... JOIN categories ORDER BY created_at DESC` |
| `posts/view.php?id=N` | Read (одна запись) | `SELECT ... WHERE p.id = ?`, нет записи — `404` |
| `posts/add.php` | Create | `INSERT ... SELECT ?, ?, id, 1, ? FROM categories WHERE slug = ?` |
| `posts/edit.php?id=N` | Update | `UPDATE posts SET ... WHERE id = ?` |
| `posts/delete.php` | Delete | GET — подтверждение, POST — `DELETE FROM posts WHERE id = ?` |

Валидация на сервере: заголовок 3–200 символов, текст не короче 20, категория и статус — из белого списка. Общая форма вынесена в `posts/_form.php`.

## Структура

```
index.php               главная (published) со ссылками Читать / Изменить / Удалить
posts/                  index, view, add, edit, delete, _form (общая форма)
database/schema.sql     схема diary_lab11 (users, categories, posts, comments)
.env.example            шаблон настроек подключения (без пароля)
includes/               env.php, db.php, functions.php (CRUD-функции, flash), header.php, footer.php
```

## Ответы на вопросы самопроверки

- **Что вернёт `fetch()` для несуществующего `id`?** `false` (в моём `getPost()` я превращаю его в `null`). Это удобно: одно условие `if ($post === null)` сразу ведёт на ответ 404, и страница не падает.
- **Зачем `(int)` перед `$_GET['id']`?** Чтобы в запрос попало только число: строка вида `1abc` станет `1`, а «мусор» — `0`, для которого записи нет, и пользователь увидит 404. Значение при этом всё равно передаётся параметром `?`. Массив `id[]=1` приводится к `1` (непустой массив даёт 1) и страница не падает.
- **Зачем `exit;` после `header('Location: ...')`?** `header()` только добавляет заголовок, но скрипт продолжает выполняться: ниже могут отработать лишний код или вывод. `exit` гарантирует, что после редиректа ничего больше не произойдёт.
- **Что плохого в `exec("DELETE FROM posts WHERE id = " . $_GET['id'])`?** Значение из адресной строки попадает в SQL как есть: подставив `1 OR 1=1`, можно удалить все записи. Это SQL-инъекция; правильно — prepared statement с `?`.
