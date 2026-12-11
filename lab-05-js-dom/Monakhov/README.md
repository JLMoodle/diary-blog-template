# Лабораторная работа №5. DOM, форма и localStorage — Монахов Валентин, группа 8-24 ИСиТ

Блог-дневник «Мой дневник». Все пути в проекте относительные, с прямыми слэшами, имена файлов в нижнем регистре — проект одинаково работает на macOS, Linux и Windows.

## Как запустить

Откройте терминал в папке `lab-05-js-dom/Monakhov` и выполните команду для своей системы.

**macOS / Linux**

```bash
python3 -m http.server 8000
```

**Windows (PowerShell или cmd)**

```powershell
py -m http.server 8000
```

Затем откройте в браузере http://localhost:8000/index.html

Вместо Python можно использовать расширение **Live Server** в VS Code: правый клик по `index.html` → «Open with Live Server».

Записи, добавленные через форму, хранятся в localStorage браузера (ключ `diary-blog-user-posts`). У адресов `localhost:8000` и `file://` хранилища разные, поэтому лучше всегда открывать страницу через сервер.
