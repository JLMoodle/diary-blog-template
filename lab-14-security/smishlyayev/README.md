# Лабораторная работа №14 — Безопасность: XSS, SQL-инъекции, CSRF, пароли

## Как работать в этой лабе (общий репозиторий группы)

В этой папке `lab-14-security/` вы создаёте свою подпапку по фамилии и ведёте код только в ней.

1. Перед началом работы забрать чужие правки: `git pull --rebase`.
2. Создать свою подпапку: `mkdir lab-14-security/<Фамилия>` (латиницей, например `kimsan`).
3. Скопировать скелет лабы **целой папкой** в свою подпапку, чтобы не сломались
   относительные пути (`css/`, `js/`, `data/`, `includes/`).
4. Правите только своё; чужие подпапки и скелеты не трогайте.
5. Сдача лабы — см. раздел «Как отправить» в конце этого файла.


**Тема:** лучшие практики защиты веб-приложения.
**Цель:** закрыть типичные уязвимости блога и объяснить, как они работают, — показать
преподавателю, что вы не просто доливаете код, а понимаете, что защищаете.

## Чек-лист

- [ ] **XSS:** ВЕСЬ вывод — через `e()` (экранирование уже сделано в лабах 7–8). Проверка:
      вставляете `<script>alert(1)</script>` как текст записи — на странице он НЕ выполняется.
- [ ] **SQL-инъекции:** в проекте нет ни одной конкатенации значения в SQL-строку; всё —
      prepared statements (лабы 9, 11 повторены). Проверка: подставляете `' OR 1=1 --` в поиск
      — поиск НЕ возвращает все записи.
- [ ] **CSRF:** каждая POST-форма содержит скрытое поле `csrf_token`; на сервере перед
      обработкой POST — `verify_csrf()`; при неудаче — `http_response_code(403)`. Для GET-действий
      (запросы, пагинация) токен не нужен.
- [ ] **Пароли:** хранение только через `password_hash()` (никогда не текстом и не md5);
      проверка — `password_verify()`. В `users` есть колонка `password_hash`.
- [ ] **`.env` вне git:** `.env` в `.gitignore`, секреты читаются через `getenv()` (лаба 9);
      в README написан шаблон `.env.example`.
- [ ] **Сессии:** `session_start()` в header; после входа — `$_SESSION['user_id']`;
      авторизация не через спрятанную ссылку, а через `login.php` + `password_verify`.

## Теория + документация

- **XSS (Cross-Site Scripting):** инъекция скрипта в чужую страницу. Виды: stored/reflected/DOM.
  https://owasp.org/www-community/attacks/xss/
- **SQL-инъекция:** подмена части запроса через ввод; классика — `' OR 1=1 --`.
  https://owasp.org/www-community/attacks/SQL_Injection
- **CSRF (Cross-Site Request Forgery):** злоумышленник заставляет браузер жертвы выполнить
  действие на вашем сайте (картинка `<img src=".../delete.php?id=5">`, форма на чужом сайте).
  Продолжение с кодами — в лабе 15; сюда — ссылку:
  https://owasp.org/www-community/attacks/csrf
- **Синхронизация токенов (синоним CSRF-токена) — паттерн «двойной передачи», простое и
  прочное решение:** https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html
- **Хеширование паролей** `password_hash()`/`password_verify()` (bcrypt), про «почему нельзя md5»:
  https://www.php.net/manual/ru/function.password-hash.php
  и https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html
- **Почему не доверяем и «своим» данным:** даже данные из БД могли прийти из формы
  (лаба 8) — вывод всегда экранируем. https://cheatsheetseries.owasp.org/cheatsheets/XSS_Filter_Evasion_Cheat_Sheet.html

## Ход работы

1. `includes/functions.php`: добавьте три функции CSRF (сессия уже запущена в начале
   `functions.php` — см. шаг 2):
   ```php
   function csrf_token(): string
   {
       if (empty($_SESSION['csrf_token'])) {
           $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
       }
       return $_SESSION['csrf_token'];
   }

   function csrf_field(): string
   {
       echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
   }

   function verify_csrf(): bool
   {
       $sent   = $_POST['csrf_token'] ?? '';
       $stored = $_SESSION['csrf_token'] ?? '';
       return $stored !== '' && hash_equals($stored, $sent);
   }
   ```
2. `session_start();` — в самом начале `includes/functions.php` (до любого вывода).
   Важно: обработка POST в `add.php`/`edit.php`/`delete.php` идёт **до** `require header.php`,
   поэтому сессия должна стартовать при подключении функций, а не в шапке.
3. В каждую POST-форму после открытия: `<?php csrf_field(); ?>`.
4. В начале обработчика POST любого файла (после подключения `functions.php`):
   ```php
   if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
       http_response_code(403);
       echo 'CSRF-проверка не пройдена.';
       exit;
   }
   ```
5. `users/register.php`: форма (username, email, password, password_confirm) → валидация
   (email валидный; password ≥ 8 символов и совпадают; username ≥ 3) → если ок:
   ```php
   $hash = password_hash($password, PASSWORD_DEFAULT);
   $stmt = db()->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
   $stmt->execute([$username, $email, $hash]);
   header('Location: login.php'); exit;
   ```
6. `users/login.php`: форма → `SELECT id, password_hash FROM users WHERE email = ?` →
   `password_verify($password, $row['password_hash'])` → `$_SESSION['user_id'] = $row['id'];`
   → редирект на главную. Иначе — общая ошибка «Неверный логин или пароль» (не выдавать,
   что именно неверно).
7. Прогоните атаки из чек-листа — убедитесь, что «не проходят».

## Самопроверка

- Почему `e()` нужен даже для полей, которые «заполняете только вы»?
- Почему `md5($password)` — плохо, даже если аккаунтов 3?
- Что произойдёт при CSRF-атаке через `<img src=".../delete.php?id=5">`, если у вас сохранён
  редирект с подтверждением POST (лаба 11)? А если бы действие было прямой GET-ссылкой?
- Почему на страницы поиска/пагинации (GET) токен не нужен?

## Критерий «зачтено»

- Всё, что выводится, — через `e()`; все выборки — prepared; в POST-формах токен проверяется;
  пароли — `password_hash`/`password_verify`; `register.php`/`login.php` работают;
  секреты читаются из `.env`, которого нет в git. В README — описание, какой уязвимости
  вы больше всего боялись и как закрыли.

## Как отправить (протокол курса)

Сдача лабы = ваша подпапка `<Фамилия>/` в students **общего** репозитория.

```bash
git add lab-14-security/<Фамилия>/
git commit -m "[lab-14] <Фамилия>: <что сделано>"
git pull --rebase
git push
```

Отправьте преподавателю одну строку: `Сдаю: lab-14` + ссылку на вашу папку
`https://github.com/JLMoodle/diary-blog-template/tree/students/lab-14-security/<Фамилия>`.

> Ветка `main` — шаблон преподавателя, тег `v1.2` — актуальная версия; студенты их не изменяют.
> Студенты личные теги на сдачу не ставят.


## Запуск из личной папки

Проверено с PHP 8.4.27, расширением PDO MySQL и MariaDB 11.8.9. Для Windows ниже приведены команды Git Bash для XAMPP на диске D. В XAMPP Control Panel запустите MySQL на порту 3306. Страницу будет обслуживать встроенный сервер PHP.

В одном окне Git Bash перейдите в папку работы и задайте параметры подключения. Измените пути, если установили XAMPP или репозиторий в другом месте.

```bash
cd /d/ucheba/diary-blog-template/lab-14-security/smishlyayev
export PATH="/d/xampp/php:/d/xampp/mysql/bin:$PATH"
php -m | grep -i pdo_mysql
export DB_HOST=127.0.0.1
export DB_NAME=makar_review_14
export DB_USER=makar_lab14
export DB_PASS="$(php -r 'echo bin2hex(random_bytes(16));')"
```

PHP читает эти четыре переменные через `getenv()`. Команда создаёт случайный непустой пароль локальной учётной записи. Храните его вне репозитория. Если продолжаете в другом терминале, потребуется задать те же значения. Для новой проверки выберите свободные имена базы и пользователя.

Сохраните настройки для следующих запусков в личном каталоге вне сайта. Команды рассчитаны на значения, сгенерированные выше. Образец полей лежит в `.env.example`. При первой настройке выберите новый каталог конфигурации.

```bash
mkdir -p ~/.config/diary-lab14
(umask 077; set -C; printf 'DB_HOST=%s\nDB_NAME=%s\nDB_USER=%s\nDB_PASS=%s\n' "$DB_HOST" "$DB_NAME" "$DB_USER" "$DB_PASS" > ~/.config/diary-lab14/.env)
```

При повторном запуске откройте Git Bash в папке работы, добавьте PHP в PATH и загрузите свой файл перед запуском сервера:

```bash
export PATH="/d/xampp/php:/d/xampp/mysql/bin:$PATH"
set -a
source ~/.config/diary-lab14/.env
set +a
```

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

## Первый вход автора

В SQL уже есть автор пяти исходных записей. После импорта задайте ему пароль из той же папки и терминала с переменными DB_*. Команда read скрывает ввод. Используйте отдельный пароль для этого учебного сайта.

```bash
read -r -s -p "Пароль автора (от 8 символов): " diary_password
echo
printf '%s\n' "$diary_password" | php bin/set-author-password.php
unset diary_password
```

Проверьте подключение с правами приложения и запустите сервер из этой же папки.

```bash
php -r 'require "includes/db.php"; echo db()->query("SELECT DATABASE()")->fetchColumn(), PHP_EOL;'
php -S 127.0.0.1:8014 -t .
```

Первая команда должна вывести `makar_review_14`. Откройте http://127.0.0.1:8014/ . Для остановки сервера нажмите Ctrl+C.

## Учётные записи

На рабочем столе нажмите «Мой дневник» → «Войти». Почта автора — `sacredagc@users.noreply.github.com`, пароль задан локальной командой. Для проверки регистрации создайте второго пользователя. Укажите имя от 3 символов, почту и дважды введите пароль от 8 символов (до 72 байт). После входа новая запись принадлежит этому пользователю. Гость читает опубликованные записи, автор может изменить или удалить собственные. Выход находится в меню «Мой дневник».

## Что защищает приложение

Для дневника особенно важны права на удаление. PHP проверяет владельца на странице подтверждения и при отправке формы. Условие DELETE учитывает id записи и текущего пользователя. CSRF-токен защищает от отправки действия сторонней страницей через браузер вошедшего автора. Это отдельная проверка: корректный токен пользователя сам по себе не даёт права на чужой текст.

Все POST-формы передают csrf_token. Сервер отвергает несовпадение до изменения данных (HTTP 403). При входе PHP обновляет идентификатор сессии и токен. Хеш пароля создаётся функцией password_hash(), при входе проверяется password_verify(). Пользовательские значения передаются в SQL параметрами и экранируются для HTML функцией e(), в том числе в карточках живого поиска.

## Проверка в двух браузерах

1. В первом браузере войдите автором и откройте редактирование одной из пяти записей.
2. Во втором зарегистрируйтесь и войдите под другим именем. Создайте запись, укажите в тексте символы < и >, измените её и проверьте чтение с рабочего стола.
3. Откройте во втором браузере ссылку редактирования исходной записи. Ожидаемый статус — 403.
4. Удалите свою тестовую запись с подтверждением, затем выйдите. Гость при переходе к созданию записи попадает на форму входа.
