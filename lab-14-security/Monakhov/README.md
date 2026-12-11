# Лабораторная работа №14. Безопасность веб-приложения — Монахов Валентин, группа 8-24 ИСиТ

Блог-дневник «Мой дневник» (база `diary_lab14`, результат лабораторной №13) защищён от типичных атак и получил учётные записи: регистрация, вход, выход, права на изменение записей.

| Угроза | Как закрыта | Где в коде |
|---|---|---|
| XSS | весь вывод через `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`); в JS текст вставляется только через `textContent` | все `*.php`, `js/main.js` |
| SQL-инъекции | только prepared statements; `LIMIT`/`OFFSET` — целые числа через `bindValue`; конкатенации значений в SQL нет | `includes/functions.php` |
| CSRF | скрытое поле `csrf_token` в каждой POST-форме, `require_csrf()` в начале обработки POST, при ошибке `403` | `csrf_*()` в `includes/functions.php`, `posts/*`, `users/*` |
| Пароли | `password_hash()` при регистрации, `password_verify()` при входе; в БД только хэш (`$2y$...`) | `users/register.php`, `users/login.php` |
| Фиксация сессии | `session_regenerate_id(true)` после входа; cookie `HttpOnly` + `SameSite=Lax` | `users/login.php`, `functions.php` |
| Перебор e-mail | при любой ошибке входа одно сообщение «Неверный логин или пароль»; пароль сверяется и для несуществующего e-mail | `users/login.php` |
| Чужие записи | `require_login()` для add/edit/delete; менять запись может автор или admin (`canModify()`) | `posts/*.php` |
| Секреты | пароль БД только в `.env` (в `.gitignore`), в репозитории — `.env.example` | `includes/env.php`, `.gitignore` |
| Clickjacking, sniffing | заголовки `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` | `includes/functions.php` |

Чего я боялся больше всего — **SQL-инъекции**: одна забытая конкатенация открывает всю базу. Поэтому все запросы переписаны на prepared statements, а поиск по FULLTEXT получает только очищенную строку (`buildFulltextQuery()` оставляет буквы и цифры) и тоже передаётся параметром. Проверка: `' OR 1=1 --` в поиске и в форме входа ничего не находит.

## Как запустить

> Подробная пошаговая инструкция для macOS и Windows (установка PHP и MySQL/XAMPP, файл `.env`, импорт базы, частые ошибки) — в README итогового проекта: [lab-15-final/Monakhov/README.md](../../lab-15-final/Monakhov/README.md#как-запустить).

Нужны PHP 8 с расширением `pdo_mysql` и MySQL 8.

### macOS / Linux

```bash
cd lab-14-security/Monakhov
cp .env.example .env                  # впишите DB_USER и DB_PASS
mysql -u root -p < database/schema.sql
php -S localhost:8000 -t .
```

### Windows (PowerShell или cmd)

1. Установите PHP 8 (https://windows.php.net/download, добавьте в `PATH`) и MySQL 8 либо XAMPP / OpenServer; в `php.ini` включите `extension=pdo_mysql` и `extension=mbstring`.
2. В папке проекта:

```powershell
cd lab-14-security\Monakhov
copy .env.example .env
notepad .env
mysql -u root -p < database\schema.sql
php -S localhost:8000 -t .
```

В PowerShell вместо `<` используйте `Get-Content database\schema.sql | mysql -u root -p`. Откройте http://localhost:8000/index.php, зарегистрируйтесь на `/users/register.php` и войдите.

Атаки из чек-листа одной командой (macOS/Linux, нужен запущенный сервер): `bash database/attack_demo.sh` — выводит коды ответа для POST без токена, с неверным токеном, с верным, вход с неверным паролем, `' OR 1=1 --`, XSS-запись и поиск.

## Структура

```
users/register.php, login.php, logout.php   регистрация, вход, выход (POST + CSRF)
includes/functions.php   e(), csrf_*(), require_login(), canModify(), findUserByEmail(), сессия
posts/                   CRUD: add/edit/delete только после входа, с CSRF-токеном
api/posts.php            JSON живого поиска (права на кнопки решает сервер)
database/attack_demo.sh  проверка атак через curl
.env.example             шаблон настроек (без пароля)
```

## Ответы на вопросы самопроверки

- **Зачем `e()` для полей, которые заполняю только я?** Данные из БД могли попасть туда из формы или из другого источника; экранирование должно быть привычкой, а не решением «доверяю этому полю». Заголовок `<script>…` сохраняется в базе как есть, но на странице превращается в безобидный текст.
- **Почему `md5($password)` плох, даже при трёх аккаунтах?** md5 быстрый и без соли: по утёкшей базе пароли подбираются миллиардами попыток в секунду и ищутся по готовым радужным таблицам. `password_hash` медленный, с солью и параметром стоимости.
- **CSRF через `<img src=".../delete.php?id=5">`.** Картинка делает GET. Сейчас GET на `delete.php` только показывает страницу подтверждения, а удаление идёт POST с токеном, поэтому атака ничего не удалит. Будь действие прямой GET-ссылкой, запись удалилась бы от имени вошедшего пользователя.
- **Почему GET-страницам токен не нужен?** Они ничего не меняют (поиск, пагинация, просмотр), а чужой сайт не может прочитать ответ на кросс-доменный запрос; защищать нужно действия, меняющие состояние.
