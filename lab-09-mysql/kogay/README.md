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
4. При импорте `database/schema.sql` автоматически добавляются пять демонстрационных записей.
   Проверьте их наличие в таблице `posts`, запустите `php -S localhost:8000 -t .`
   (из папки этой лабы) и убедитесь, что все пять записей отображаются на странице.

## Самопроверка

1. **Что возвращает fetch() и fetchAll()? Сколько запросов выполняет главная при 5 записях?**

   `fetch()` возвращает одну строку результата в виде массива.
   `fetchAll()` возвращает все строки результата в виде массива массивов.
   Главная страница выполняет один запрос к базе данных через `getPosts()`.

2. **Почему параметры подключения нельзя хардкодить в файле?**

   Чтобы не раскрывать логин и пароль от базы данных. Настройки хранятся в `.env`, который исключён из Git через `.gitignore`.

3. **Что сломается, если забыть charset=utf8mb4?**

   Русские буквы и специальные символы могут отображаться неправильно. Также могут возникнуть проблемы с сохранением эмодзи.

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
