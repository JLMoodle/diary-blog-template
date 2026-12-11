# Лабораторная работа №7. PHP: старт серверной части — Монахов Валентин, группа 8-24 ИСиТ

Блог-дневник «Мой дневник». Страницы собираются на сервере из общих фрагментов `includes/header.php` и `includes/footer.php`, записи берутся из PHP-массива `getPosts()` и выводятся циклом `foreach`. Весь вывод экранирован функцией `e()`.

Все пути в проекте относительные или строятся через `__DIR__`, имена файлов в нижнем регистре, кодировка UTF-8 (LF, без BOM) — проект одинаково работает на macOS, Linux и Windows.

## Как запустить

> Подробная пошаговая инструкция для macOS и Windows (установка PHP и MySQL/XAMPP, файл `.env`, импорт базы, частые ошибки) — в README итогового проекта: [lab-15-final/Monakhov/README.md](../../lab-15-final/Monakhov/README.md#как-запустить).

Нужен PHP 8 (проверка: `php -v`).

**macOS / Linux**

```bash
brew install php          # macOS; в Linux: sudo apt install php-cli
cd lab-07-php/Monakhov
php -S localhost:8000 -t .
```

**Windows (PowerShell или cmd)**

1. Скачайте PHP 8 (Thread Safe, x64) с https://windows.php.net/download, распакуйте, например, в `C:\php` и добавьте эту папку в переменную `PATH` (либо используйте XAMPP / OpenServer).
2. Откройте терминал в папке проекта и запустите сервер:

```powershell
cd lab-07-php\Monakhov
php -S localhost:8000 -t .
```

Затем откройте в браузере http://localhost:8000/index.php (остановка сервера — `Ctrl+C`).

## Структура

```
index.php            главная: цикл foreach по записям
about.php            страница «О блоге»
includes/functions.php   e(), getPosts(), getCategories(), formatDate()
includes/header.php      шапка и меню ($pageTitle, $activePage)
includes/footer.php      подвал, подключение js/main.js
css/style.css, js/main.js
```

## Ответы на вопросы самопроверки

- **Зачем `e()` даже для «своих» данных?** Сегодня текст записи написан мной, а завтра он придёт из формы или из базы данных. Если в нём окажется `<script>`, без экранирования он выполнится в браузере посетителя (XSS). Критично это станет, как только данные начнёт вводить кто-то другой (лабы 8, 11, 14).
- **Чем `require` отличается от `include`?** При отсутствии файла `require` останавливает скрипт фатальной ошибкой, а `include` только выдаёт предупреждение и продолжает работу. Шапка, подвал и функции обязательны для страницы, поэтому подключаю их через `require`.
- **Что такое `<?=`?** Это короткая запись `<?php echo ... ?>`: `<?= e($x) ?>` равносильно `<?php echo e($x); ?>`.
