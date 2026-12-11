# Лабораторная работа №11 — CRUD: создание, чтение, редактирование, удаление

## Как работать в этой лабе (общий репозиторий группы)

В этой папке `lab-11-crud/` вы создаёте свою подпапку по фамилии и ведёте код только в ней.

1. Перед началом работы забрать чужие правки: `git pull --rebase`.
2. Создать свою подпапку: `mkdir lab-11-crud/<Фамилия>` (латиницей, например `kimsan`).
3. Скопировать скелет лабы **целой папкой** в свою подпапку, чтобы не сломались
   относительные пути (`css/`, `js/`, `data/`, `includes/`).
4. Правите только своё; чужие подпапки и скелеты не трогайте.
5. Сдача лабы — см. раздел «Как отправить» в конце этого файла.


**Тема:** полный цикл работы с записью.
**Цель:** реализовать 4 страницы над таблицей `posts` через PDO и методы HTTP:
`create` (INSERT), `read` (SELECT), `update` (UPDATE), `delete` (DELETE).

## Чек-лист

- [ ] `posts/index.php` — список всех записей из БД (читаете лабу 9; JOIN добавите в лабе 12).
- [ ] `posts/view.php?id=N` — одна запись: `SELECT * FROM posts WHERE id = ?` через prepare;
      если не найдено — `http_response_code(404)` + текст «Запись не найдена».
- [ ] `posts/add.php` — форма (POST на саму себя) + `INSERT INTO posts (…) VALUES (?, …)`
      + `e()` на всех полях + редирект `Location: posts/view.php?id=…` после успеха (PRG).
- [ ] `posts/edit.php?id=N` — форма предзаполнена текущими значениями; обработка POST →
      `UPDATE posts SET … WHERE id = ?`; после успеха — редирект на view.
- [ ] `posts/delete.php?id=N` — **не** обычная ссылка, а страница-подтверждение + отдельная
      **POST**-форма; обработчик: `DELETE FROM posts WHERE id = ?` и редирект на список.
- [ ] Ни одного значения не собрано в SQL конкатенацией — только `?` + `execute([...])`.
- [ ] Валидация на сервере (заголовок ≥ 3, текст ≥ 20 — как в лабе 8).
- [ ] На главной у каждой карточки есть ссылки «Читать» / «Изменить» / «Удалить».

## Объяснение (документация + краткая теория)

- **Что такое CRUD:** четыре операции над данными — Create / Read / Update / Delete — это
  основа любого приложения с данными. https://developer.mozilla.org/ru/docs/Glossary/CRUD
- **INSERT** — добавить строку. `lastInsertId()` возвращает id новой записи (нужен для
  редиректа на view). https://www.php.net/manual/ru/pdo.lastinsertid.php
- **SELECT ... WHERE id = ?** — чтение одной строки: `fetch()` (а не `fetchAll()`).
  https://www.php.net/manual/ru/pdostatement.fetch.php
- **UPDATE ... SET col = ? WHERE id = ?** — всегда указывайте `WHERE id = ?`, иначе обновите
  всю таблицу разом. https://www.php.net/manual/ru/pdo.prepare.php
- **DELETE FROM ... WHERE id = ?** — то же правило: без WHERE удалите всё.
  https://dev.mysql.com/doc/refman/8.0/en/delete.html
- **Почему удаление не простой ссылкой?** ссылка — это GET, а GET браузер сам может «дёрнуть»
  (префетч, поисковик, повторное нажатие стрелки назад). Изменение состояния должно идти
  через POST с явным подтверждением. См. https://developer.mozilla.org/ru/docs/Web/HTTP/Methods
- **PRG (Post/Redirect/Get):** после обработки POST — `header('Location: ...')` + `exit;`.
  Обновление страницы (F5) тогда не повторит INSERT/UPDATE/DELETE.
  https://developer.mozilla.org/en-US/docs/Web/HTTP/Redirections

## Пошагово

1. Скопируйте из лабы 9 `includes/functions.php` с `db()`/`getPosts()`.
2. Сделайте `posts/index.php` (список) — почти копия современной главной, но `require`
   из `includes/header.php` / `footer.php`.
3. `view.php`: получите `$id = (int)($_GET['id'] ?? 0);` → prepared SELECT → fetch;
   `if (!$post) { http_response_code(404); … exit; }` → выведите через `e()`.
4. `add.php`: если POST — валидируйте, соберите `$errors`, при успехе INSERT +
   `header('Location: view.php?id=' . $newId); exit;`; иначе (GET или ошибки) — показать форму.
5. `edit.php`: при GET заполните форму из `$_POST` если ошибка, иначе из БД; POST → UPDATE.
6. `delete.php`: GET — форма с `hidden id` и текстом «Точно удалить?»; POST — `DELETE`;
   после — редирект на `index.php`.
7. Прогоните полный цикл в браузере: создать → увидеть в списке → открыть → изменить →
   удалить.

## Самопроверка

- Что вернёт `fetch()` для несуществующего `id`? Почему это удобно для 404?
- Зачем `(int)` перед `$_GET['id']`? Что будет без него с `view.php?id[]=1`?
- Почему после INSERT/UPDATE/DELETE обязательно `exit;` после `header(...)`?
- Что плохого в `exec("DELETE FROM posts WHERE id = " . $_GET['id'])`? (Развёрнуто — лаба 14.)

## Критерий «зачтено»

- Работают все 4 операции из браузера; неверный `id` даёт «404» и не роняет страницу;
- всё — через prepared statements; удаление — через POST с подтверждением;
  после операций — редиректы (PRG).

## Как отправить (протокол курса)

Сдача лабы = ваша подпапка `<Фамилия>/` в students **общего** репозитория.

```bash
git add lab-11-crud/<Фамилия>/
git commit -m "[lab-11] <Фамилия>: <что сделано>"
git pull --rebase
git push
```

Отправьте преподавателю одну строку: `Сдаю: lab-11` + ссылку на вашу папку
`https://github.com/JLMoodle/diary-blog-template/tree/students/lab-11-crud/<Фамилия>`.

> Ветка `main` — шаблон преподавателя, тег `v1.2` — актуальная версия; студенты их не изменяют.
> Студенты личные теги на сдачу не ставят.


## Запуск из личной папки

Проверено с PHP 8.4.27, расширением PDO MySQL и MariaDB 11.8.9. Для Windows ниже приведены команды Git Bash для XAMPP на диске D. В XAMPP Control Panel запустите MySQL на порту 3306. Страницу будет обслуживать встроенный сервер PHP.

В одном окне Git Bash перейдите в папку работы и задайте параметры подключения. Измените пути, если установили XAMPP или репозиторий в другом месте.

```bash
cd /d/ucheba/diary-blog-template/lab-11-crud/smishlyayev
export PATH="/d/xampp/php:/d/xampp/mysql/bin:$PATH"
php -m | grep -i pdo_mysql
export DB_HOST=127.0.0.1
export DB_NAME=makar_review_11
export DB_USER=makar_lab11
export DB_PASS="$(php -r 'echo bin2hex(random_bytes(16));')"
```

PHP читает эти четыре переменные через `getenv()`. Команда создаёт случайный непустой пароль локальной учётной записи. Храните его вне репозитория. Если продолжаете в другом терминале, потребуется задать те же значения. Для новой проверки выберите свободные имена базы и пользователя.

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

Проверьте подключение с правами приложения и запустите сервер из этой же папки.

```bash
php -r 'require "includes/db.php"; echo db()->query("SELECT DATABASE()")->fetchColumn(), PHP_EOL;'
php -S 127.0.0.1:8011 -t .
```

Первая команда должна вывести `makar_review_11`. Откройте http://127.0.0.1:8011/ . Для остановки сервера нажмите Ctrl+C.

## Проверка №11

1. На рабочем столе нажмите правой кнопкой по свободному месту и выберите «Новая запись». Введите «Проверка пера», выберите категорию и напишите минимум 20 символов. Сохраните запись и запомните её id из адреса.
2. Откройте эту запись в другом браузере через тот же URL. Измените заголовок, сохраните и обновите страницу. Должен появиться новый заголовок.
3. На странице подтверждения удаления нажмите «Отмена» и снова откройте запись. Затем проверьте отказ при неверном токене. Во втором окне Git Bash подставьте сохранённый id вместо 123. Команда сначала открывает форму для получения сессионной cookie, затем отправляет заведомо неверный токен в той же сессии.

```bash
post_id=123
url="http://127.0.0.1:8011/posts/delete.php?id=$post_id"
cookie_file=$(mktemp)
curl -s -c "$cookie_file" "$url" -o /dev/null
curl -s -b "$cookie_file" -o /dev/null -w '%{http_code}\n' -d 'token=incorrect' "$url"
rm -f "$cookie_file"
```

4. Ожидаемый ответ — 403. Убедитесь, что запись ещё открывается. Удалите её через кнопку подтверждения и откройте прежний URL. Ожидаемый ответ — 404 и «Запись не найдена». Такой же ответ даёт `/posts/view.php?id=abc`.

