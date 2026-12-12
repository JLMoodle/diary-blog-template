# Лаба 6 — Fetch API и JSON (Алиев Махмуд)

Запуск (нужен веб-сервер, `fetch` не работает с `file://`):

```bash
cd lab-06-fetch/aliev
php -S localhost:8000      # или: python3 -m http.server 8000
# открыть http://localhost:8000/index.html
```

- Записи лежат в `data/posts.json` и грузятся через `fetch` + `async/await`.
- Пока идёт загрузка — «Загрузка записей…»; при ошибке — сообщение и кнопка «Повторить загрузку».
- Фильтр по категориям и форма добавления (localStorage) работают на загруженных данных.
