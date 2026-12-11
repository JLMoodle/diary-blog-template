# Лабораторная работа №9 — MySQL: первые таблицы и PDO

## Как работать в этой лабе (общий репозиторий группы)

В этой папке `lab-09-mysql/` вы создаёте свою подпапку по фамилии и ведёте код только в ней.

1. Перед началом работы забрать чужие правки: `git pull --rebase`.
2. Создать свою подпапку: `mkdir lab-09-mysql/<Фамилия>` (латиницей, например `kimsan`).
3. Скопировать скелет лабы **целой папкой** в свою подпапку, чтобы не сломались
   относительные пути (`css/`, `js/`, `data/`, `includes/`).
4. Правите только своё; чужие подпапки и скелеты не трогайте.
5. Сдача лабы — см. раздел «Как отправить» в конце этого файла.


**Тема:** БД вместо PHP-массива.
**Цель:** создать базу `diary_db`, таблицу `posts`, подключиться из PHP через **PDO** и
вывести записи из MySQL на главную (заменить `getPosts()` на чтение из таблицы).

## Чек-лист

- [ ] Импортирован `database/schema.sql` (создаёт `diary_db`, таблицы `categories`, `posts`).
- [ ] `includes/db.php` — функция `db(): PDO` с DSN, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`;
      параметры (host/name/user/pass) — через `getenv()`, `.env` в `.gitignore`.
- [ ] `getPosts()` в `includes/functions.php` теперь выполняет `SELECT * FROM posts
      ORDER BY created_at DESC` через PDO и возвращает массив строк.
- [ ] Ни одного пользовательского значения в SQL строкой (готовимся к лабам 11 и 14).
- [ ] Данные «прогоняются» через `e()` при выводе (наследие лабы 7).

## Теория + документация. обязательно прочитать

- PDO — единый API доступа к разным СУБД из PHP. Классы: `PDO`, `PDOStatement`, `PDOException`.
  https://www.php.net/manual/ru/class.pdo.php
- Строка подключения (DSN): `mysql:host=127.0.0.1;dbname=diary_db;charset=utf8mb4`.
  Тонкости: https://www.php.net/manual/ru/ref.pdo-mysql.connection.php
- Атрибуты: `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` — ошибки SQL бросают исключение;
  `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC` — каждая строка — ассоциативный массив.
  https://www.php.net/manual/ru/pdo.setattribute.php
- `PDO::query()` для однократной выборки; `PDO::prepare()` + `execute()` для запросов с
  параметрами. https://www.php.net/manual/ru/pdo.query.php , https://www.php.net/manual/ru/pdo.prepare.php
- Зачем `charset=utf8mb4`? Поддержка эмодзи и кириллицы в полной широте.
  https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8mb4.html

## Пошагово

1. Импортируйте схему (phpMyAdmin: Import; или CLI):
   ```bash
   mysql -u root < database/schema.sql
   ```
2. Создайте `includes/db.php`:
   ```php
   <?php
   function db(): PDO
   {
       static $pdo = null;                     // одно подключение на весь запрос
       if ($pdo === null) {
           $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4',
               getenv('DB_HOST') ?: '127.0.0.1',
               getenv('DB_NAME') ?: 'diary_db');
           $pdo = new PDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [
               PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
               PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
           ]);
       }
       return $pdo;
   }
   ```
   В начале файла — `require __DIR__ . '/../.env.php';` если используете Dotenv-подобную
   загрузку, иначе берите из окружения терминала.
3. В `functions.php` подключите `db.php` и перепишите:
   ```php
   function getPosts(): array
   {
       $stmt = db()->query('SELECT * FROM posts ORDER BY created_at DESC');
       return $stmt->fetchAll();
   }
   ```
4. Заполните таблицу несколькими своими записями (`INSERT`), запустите `php -S localhost:8000 -t .`
   (из папки этой лабы) и убедитесь, что записи из БД появились на странице.

## Самопроверка

- Что возвращает `fetch()` — строку? `fetchAll()` — что? Сколько запросов выполнит страница
  главной при 5 записях? (Правильный ответ — 1, потому что `query()` один.)
- Почему параметры подключения нельзя хардкодить в файле (см. лабу 14)?
- Что сломается, если забыть `charset=utf8mb4` при выводе кириллицы?

## Критерий «зачтено»

Главная выводит записи из таблицы `posts` через PDO; подключение — через `includes/db.php`;
`.env` не в git; запросов на главной — ровно один.

## Как отправить (протокол курса)

Сдача лабы = ваша подпапка `<Фамилия>/` в students **общего** репозитория.

```bash
git add lab-09-mysql/<Фамилия>/
git commit -m "[lab-09] <Фамилия>: <что сделано>"
git pull --rebase
git push
```

Отправьте преподавателю одну строку: `Сдаю: lab-09` + ссылку на вашу папку
`https://github.com/JLMoodle/diary-blog-template/tree/students/lab-09-mysql/<Фамилия>`.

> Ветка `main` — шаблон преподавателя, тег `v1.2` — актуальная версия; студенты их не изменяют.
> Студенты личные теги на сдачу не ставят.


## Запуск из личной папки

Проверено с PHP 8.4.27, расширением PDO MySQL и MariaDB 11.8.9. Для Windows ниже приведены команды Git Bash для XAMPP на диске D. В XAMPP Control Panel запустите MySQL на порту 3306. Страницу будет обслуживать встроенный сервер PHP.

В одном окне Git Bash перейдите в папку работы и задайте параметры подключения. Измените пути, если установили XAMPP или репозиторий в другом месте.

```bash
cd /d/ucheba/diary-blog-template/lab-09-mysql/smishlyayev
export PATH="/d/xampp/php:/d/xampp/mysql/bin:$PATH"
php -m | grep -i pdo_mysql
export DB_HOST=127.0.0.1
export DB_NAME=makar_review_09
export DB_USER=makar_lab09
export DB_PASS="$(php -r 'echo bin2hex(random_bytes(16));')"
```

PHP читает эти четыре переменные через `getenv()`. Команда создаёт случайный непустой пароль локальной учётной записи. Храните его вне репозитория. Если продолжаете в другом терминале, потребуется задать те же значения. Для новой проверки выберите свободные имена базы и пользователя.

Создайте изолированную БД и пользователя. При запросе `Enter password` введите пароль администратора MariaDB (в стандартной локальной установке XAMPP он может быть пустым). Выполняйте следующий блок один раз для новой пары имён.

```bash
mysql -h "$DB_HOST" -u root -p <<SQL
CREATE DATABASE $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT SELECT ON $DB_NAME.* TO '$DB_USER'@'localhost';
SQL
```

В исходном SQL из №9 указана diary_db. Следующие команды создают временную копию без двух директив выбора базы и импортируют её в DB_NAME. Исходный файл сохраняется.

```bash
schema_copy=$(mktemp)
sed '/^CREATE DATABASE IF NOT EXISTS diary_db /d; /^USE diary_db;$/d' database/schema.sql > "$schema_copy" &&
mysql -h "$DB_HOST" -u root -p "$DB_NAME" < "$schema_copy"
rm -f "$schema_copy"
```

Проверьте подключение с правами приложения и запустите сервер из этой же папки.

```bash
php -r 'require "includes/db.php"; echo db()->query("SELECT DATABASE()")->fetchColumn(), PHP_EOL;'
php -S 127.0.0.1:8009 -t .
```

Первая команда должна вывести `makar_review_09`. Откройте http://127.0.0.1:8009/ . Для остановки сервера нажмите Ctrl+C.

## Проверка №9

После импорта видны пять записей. В поиске введите «луна»: откроется результат «Луна размером с пиксель». Главная получает исходные записи из таблицы posts через PDO. Записи, созданные формой в этой лабораторной, хранятся в PHP-сессии.

