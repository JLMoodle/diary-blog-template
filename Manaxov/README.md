# Мой дневник — итоговый проект курса

Автор: **Манахов Валентин**, группа 8-24 ИСиТ.

«Мой дневник» — блог студента-программиста на PHP 8 и MySQL 8: учёба, шахматы, путешествия по Узбекистану и технологии. Записи хранятся в базе, главная страница работает постранично (JOIN, пагинация, поиск FULLTEXT, фильтр по категориям), записи можно создавать, менять и удалять после входа в аккаунт. Интерфейс быстрый (живой поиск с debounce, делегирование событий) и защищён от XSS, SQL-инъекций и CSRF. Фреймворков нет: чистый PHP, PDO и JavaScript.

![Главная](docs/main.png)

## Живой запуск

Проект опубликован на бесплатном хостинге InfinityFree (PHP + MySQL) для демонстрации до 21.12.2026:

**https://monakhov-diary.kesug.com**

Вход: `valentin@example.com` / `diary2026` (администратор) или `guest@example.com` / `diary2026` (автор). На опубликованной версии проверены главная с пагинацией, поиск и категории, вход, создание, правка и удаление записи, отказ без CSRF-токена (403), закрытый `.env` и политика черновиков: черновик автора гость не видит ни в списке, ни по прямой ссылке (404).

Исходный код всех этапов курса (лабораторные №1–15) — в ветке `students`, папки `lab-NN-*/Manaxov`.

## Как запустить

Проект работает на **macOS, Linux и Windows**. Нужны **PHP 8.1+** с расширениями `pdo_mysql` и `mbstring` и **MySQL 8** или **MariaDB 10.4+** (MariaDB входит в XAMPP). Веб-сервер Apache не обязателен: используется встроенный сервер PHP.

### Коротко (если PHP и MySQL уже установлены)

Все команды выполняются в папке проекта `Manaxov` (ветка `main`).

| Шаг | macOS / Linux | Windows (cmd) |
|---|---|---|
| 1. Настройки | `cp .env.example .env` | `copy .env.example .env` |
| 2. База данных | `mysql -u root -p < database/schema.sql` | `mysql -u root -p < database\schema.sql` |
| 3. Сервер | `php -S localhost:8000 -t . router.php` | `php -S localhost:8000 -t . router.php` |

Затем откройте http://localhost:8000. Если что-то не получилось, ниже есть подробная инструкция и раздел «Частые ошибки».

---

### macOS: подробно

**1. Установите Homebrew** (менеджер пакетов; пропустите, если `brew --version` уже работает). Откройте «Терминал» и выполните:

```bash
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
```

Установщик спросит пароль от Mac (символы при вводе не отображаются, это нормально). В конце он выведет блок «Next steps» с двумя командами `echo ... >> ~/.zprofile` и `eval ...`: выполните их, чтобы команда `brew` стала доступна.

**2. Установите PHP и MySQL:**

```bash
brew install php mysql
```

Проверьте, что всё установилось:

```bash
php -v                      # PHP 8.x
php -m | grep -i pdo_mysql  # должно вывести pdo_mysql
mysql --version
```

**3. Запустите MySQL:**

```bash
brew services start mysql   # будет запускаться автоматически при входе в систему
```

Если автозапуск не нужен, вместо этого используйте `mysql.server start` (и `mysql.server stop` для остановки). Сразу после установки у пользователя `root` **нет пароля**: на вопрос `Enter password:` просто нажмите Enter.

**4. Скачайте проект:**

```bash
git clone https://github.com/JLMoodle/diary-blog-template.git
cd diary-blog-template
cd Manaxov
```

**5. Создайте файл настроек `.env`:**

```bash
cp .env.example .env
open -e .env                # откроется в TextEdit
```

Содержимое `.env`:

| Параметр | Значение | Когда менять |
|---|---|---|
| `DB_HOST` | `127.0.0.1` | почти никогда |
| `DB_PORT` | `3306` | если MySQL работает на другом порту |
| `DB_NAME` | `diary_lab15` | не меняйте: так называется база в `schema.sql` |
| `DB_USER` | `root` | если работаете под другим пользователем MySQL |
| `DB_PASS` | пусто | если у пользователя MySQL есть пароль |

Пароль пишется без кавычек и пробелов вокруг `=`, например `DB_PASS=mysecret`. Файл `.env` указан в `.gitignore` и в репозиторий не попадает.

**6. Создайте базу и заполните её данными:**

```bash
mysql -u root -p < database/schema.sql
```

Проверьте результат (должно получиться 120 записей):

```bash
mysql -u root -p -e "SELECT COUNT(*) FROM diary_lab15.posts;"
```

Схему можно импортировать повторно: ошибок не будет, данные не задвоятся.

**7. Запустите сайт:**

```bash
php -S localhost:8000 -t . router.php
```

Откройте в браузере http://localhost:8000. Терминал с сервером не закрывайте, пока работаете с сайтом.

**8. Войдите** через пункт меню «Вход» с демо-аккаунтом (см. раздел «Демо-аккаунты» ниже) или зарегистрируйте свой.

**9. Автоматическая проверка (по желанию).** В **другом** окне терминала, в той же папке:

```bash
php tests/smoke.php
```

Должно появиться «Все проверки пройдены.» (20 проверок).

**10. Остановка:** `Ctrl+C` в окне с сервером; MySQL останавливается командой `brew services stop mysql` (или `mysql.server stop`).

Для **Linux** (Ubuntu/Debian) шаги те же, только установка другая: `sudo apt install php-cli php-mysql php-mbstring mysql-server`, запуск базы `sudo systemctl start mysql`. В Ubuntu пользователь `root` входит через `sudo mysql`; удобнее создать отдельного пользователя (см. «Частые ошибки», пункт про `Access denied`).

---

### Windows, вариант 1: XAMPP (проще всего)

XAMPP ставит PHP и MariaDB (совместима с MySQL) одним установщиком.

**1. Установите XAMPP.** Скачайте версию с PHP 8 с https://www.apachefriends.org и установите в папку по умолчанию `C:\xampp`. Из компонентов достаточно **PHP** и **MySQL**.

**2. Запустите базу данных.** Откройте **XAMPP Control Panel** и нажмите **Start** напротив **MySQL** (строка станет зелёной). Apache запускать не нужно.

**3. Откройте командную строку** (`Win + R` → `cmd` → Enter) и сделайте PHP и MySQL из XAMPP доступными в этом окне:

```bat
set PATH=C:\xampp\php;C:\xampp\mysql\bin;%PATH%
```

В PowerShell то же самое: `$env:Path = "C:\xampp\php;C:\xampp\mysql\bin;" + $env:Path`. Команда действует только в текущем окне. Чтобы не вводить её каждый раз, добавьте обе папки в переменную `Path`: «Пуск» → «Изменение системных переменных среды» → «Переменные среды» → `Path` → «Изменить» → «Создать».

Проверьте:

```bat
php -v
php -m | findstr pdo_mysql
mysql --version
```

В XAMPP расширения `pdo_mysql` и `mbstring` уже включены. Пароль у `root` по умолчанию пустой.

**4. Скачайте проект.** Если установлен Git (https://git-scm.com/download/win):

```bat
git clone https://github.com/JLMoodle/diary-blog-template.git
cd diary-blog-template
cd Manaxov
```

Без Git: на GitHub откройте ветку `main`, нажмите **Code → Download ZIP**, распакуйте архив и перейдите в папку `Manaxov` командой `cd`.

**5. Создайте `.env`:**

```bat
copy .env.example .env
notepad .env
```

Для XAMPP обычно ничего менять не нужно (`DB_USER=root`, пустой `DB_PASS`). При сохранении в Блокноте оставьте кодировку **UTF-8** (не «UTF-8 с BOM»).

**6. Импортируйте базу** (на вопрос о пароле нажмите Enter):

```bat
mysql -u root -p < database\schema.sql
mysql -u root -p -e "SELECT COUNT(*) FROM diary_lab15.posts;"
```

В **PowerShell** символ `<` не работает, используйте: `Get-Content database\schema.sql -Encoding UTF8 | mysql -u root -p --default-character-set=utf8mb4`.

Импорт можно сделать и через phpMyAdmin (http://localhost/phpmyadmin, для этого нужно запустить ещё и Apache): вкладка «Импорт» → выбрать `database\schema.sql` → «Вперёд».

**7. Запустите сайт:**

```bat
php -S localhost:8000 -t . router.php
```

Откройте http://localhost:8000. Дальше всё как на macOS: вход с демо-аккаунтом, `php tests/smoke.php` в другом окне, остановка `Ctrl+C`, MySQL останавливается кнопкой **Stop** в XAMPP Control Panel.

---

### Windows, вариант 2: отдельно PHP и MySQL (без XAMPP)

**1. PHP.** На https://windows.php.net/download скачайте ZIP «VS16/VS17 x64 Thread Safe» для PHP 8.x и распакуйте в `C:\php`. Добавьте `C:\php` в переменную `Path` (как в варианте 1, шаг 3). Если PHP при запуске ругается на отсутствующий `VCRUNTIME140.dll`, установите «Microsoft Visual C++ Redistributable x64».

**2. Включите расширения.** В папке `C:\php` скопируйте `php.ini-development` в `php.ini`, откройте его в Блокноте и уберите `;` в начале строк:

```ini
extension_dir = "ext"
extension=mbstring
extension=pdo_mysql
```

Проверка: `php -m | findstr pdo_mysql` должно вывести `pdo_mysql`.

**3. MySQL.** Скачайте «MySQL Installer for Windows» с https://dev.mysql.com/downloads/installer/, выберите установку **Server only**, задайте пароль для `root` и запомните его. Служба MySQL запустится автоматически. Если команда `mysql` не находится, добавьте в `Path` папку `C:\Program Files\MySQL\MySQL Server 8.x\bin`.

**4–7.** Дальше так же, как в варианте 1 (шаги 4–7), только в `.env` впишите пароль: `DB_PASS=ваш_пароль`.

---

### Демо-аккаунты

| Логин (e-mail) | Пароль | Роль |
|---|---|---|
| `valentin@example.com` | `diary2026` | администратор: может менять и удалять любые записи |
| `guest@example.com` | `diary2026` | автор: может менять только свои записи |

Это учебные данные из `database/schema.sql`. Можно зарегистрировать и свой аккаунт: «Регистрация» в меню.

### Что проверить после запуска

| Страница | Адрес |
|---|---|
| Главная: записи по 5 на странице, поиск, фильтр категорий | http://localhost:8000/index.php |
| Все записи (CRUD) | http://localhost:8000/posts/index.php |
| Новая запись (нужен вход) | http://localhost:8000/posts/add.php |
| Вход и регистрация | http://localhost:8000/users/login.php, http://localhost:8000/users/register.php |
| О блоге | http://localhost:8000/about.php |

### Частые ошибки

| Сообщение | Причина | Решение |
|---|---|---|
| `'php' is not recognized...` / `command not found: php` | PHP не в `PATH` | Windows: шаг 3 варианта 1; macOS: выполните команды «Next steps» после установки Homebrew и откройте новое окно терминала |
| `could not find driver` | выключено расширение `pdo_mysql` | раскомментируйте `extension=pdo_mysql` в `php.ini` (узнать путь к файлу: `php --ini`) |
| `Access denied for user 'root'@'localhost'` | неверные `DB_USER` / `DB_PASS` в `.env` | впишите правильный пароль или создайте отдельного пользователя (команды ниже) |
| `SQLSTATE[HY000] [2002] Connection refused` / `No connection could be made` | MySQL не запущен или работает на другом порту | macOS: `brew services start mysql`; XAMPP: Start напротив MySQL; при другом порту укажите его в `DB_PORT` |
| `Unknown database 'diary_lab15'` | схема не импортирована | выполните шаг импорта `schema.sql` |
| `Failed to listen on localhost:8000` | порт занят | запустите на другом порту: `php -S localhost:8080 -t . router.php` и откройте http://localhost:8080 |
| Вместо русских букв `???` или «кракозябры» | импорт в неправильной кодировке | повторите импорт с `--default-character-set=utf8mb4` (в PowerShell с `-Encoding UTF8`, см. выше) |
| Настройки из `.env` не подхватываются | файл сохранён как «UTF-8 с BOM» или называется `.env.txt` | пересохраните в UTF-8 без BOM; в Проводнике включите «Расширения имён файлов» и проверьте имя |
| Стили не загружаются, страницы открываются как файлы | сервер запущен без `-t . router.php` или не из папки проекта | запускайте команду строго из папки `Manaxov` |
| В XAMPP MySQL не стартует (порт 3306 занят) | уже установлен другой MySQL | остановите его или поменяйте порт MariaDB в XAMPP (Config → my.ini → `port=3307`) и впишите `DB_PORT=3307` в `.env` |

Отдельный пользователь MySQL вместо `root` (выполнить один раз, затем вписать его в `.env`):

```sql
CREATE USER 'diary'@'localhost' IDENTIFIED BY 'придумайте_пароль';
GRANT ALL PRIVILEGES ON diary_lab15.* TO 'diary'@'localhost';
FLUSH PRIVILEGES;
```

Запуск: `mysql -u root -p`, затем вставить эти три строки. В `.env`: `DB_USER=diary`, `DB_PASS=придумайте_пароль`.

### Зачем нужен `router.php`

Встроенный сервер PHP отдаёт любые файлы из папки, включая `.env` с паролем. `router.php` отвечает 404 на запросы к `.env`, `includes/`, `database/` и `tests/`. На Apache то же самое делает файл `.htaccess`. Поэтому сервер запускается именно командой `php -S localhost:8000 -t . router.php`.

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

Автоматически: `php tests/smoke.php` выполняет 20 проверок (страницы отвечают, пагинация, SQL-инъекция, 403 без токена, 404, 405 для GET на выход, закрытый `.env`, а также 8 проверок черновиков — см. ниже). Тест использует демо-аккаунты и сам удаляет созданный черновик.

### Политика чтения черновиков

Черновик (`status = 'draft'`) — непубличная запись. Правило одно для всех страниц:

| Кто | Опубликованные | Свои черновики | Чужие черновики |
|---|---|---|---|
| Гость | видит | — | не видит |
| Автор (вошёл) | видит | видит | не видит |
| Администратор | видит | видит | видит |

- Главная, поиск, категории и API живого поиска показывают только опубликованные записи всем — это публичная лента.
- «Все записи» (`posts/index.php`) и счётчик `Все записи (N)` используют одно условие `visiblePostsWhere()`, поэтому число записей и пагинация совпадают со списком.
- Просмотр по прямой ссылке (`posts/view.php`) проверяет `canViewPost()`: недоступный черновик даёт **404**, а не 403, — страница не выдаёт ни текст, ни сам факт существования черновика.
- Права **чтения** (`canViewPost()`) и права **изменения** (`canModify()`) — отдельные проверки: чтение решает, что показать, изменение — кто может править и удалять. Изменение и удаление по-прежнему требуют входа, CSRF-токена и роли автора/администратора.

### Результаты проверки

Проверка выполнена 12.12.2026 на macOS (Apple Silicon): PHP 8.6.0 (встроенный сервер с `router.php`), MySQL 26.10.0 (Homebrew).

1. Чистая копия папки без `.env` → `cp .env.example .env` → пустая база: `DROP DATABASE diary_lab15`, затем `mysql -u root < database/schema.sql` (в базе 120 записей) → `php -S localhost:8000 -t . router.php`.
2. `php tests/smoke.php` — **20 из 20 проверок пройдено**, «Все проверки пройдены.»
3. Тот же тест на предыдущей версии кода (до исправления) — 2 проверки провалены: гость видел черновик в списке и открывал его по прямой ссылке. После исправления обе проходят.
4. Ручная проверка в двух сессиях: при одном черновике автора счётчик «Все записи» — гость 120, автор 121, администратор 121; после публикации черновика гость открывает запись (200) и видит 121; после удаления снова 120.
5. Полный CRUD (создание, просмотр, правка, удаление) выполнен под учётной записью автора; права изменения не изменились: чужую запись редактировать нельзя (403).

## Чек-лист защиты

- [x] Git-история: коммит по каждой лабораторной, ветка `students` — `git log --oneline` содержит коммиты `[lab-01]` … `[lab-15] Manaxov`.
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
