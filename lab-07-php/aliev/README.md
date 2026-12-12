# Лаба 7 — PHP: серверный рендеринг (Алиев Махмуд)

Запуск (из корня репозитория или из этой папки):

```bash
cd lab-07-php/aliev
php -S localhost:8000 -t .
# открыть http://localhost:8000/index.php
```

- `includes/functions.php` — `e()` (экранирование) и `getPosts()` (6 моих записей).
- `includes/header.php`, `includes/footer.php` — общие шапка и подвал, подключаются через `require`.
- `index.php` — главная: записи выводятся циклом `foreach`, весь вывод через `e()`.
