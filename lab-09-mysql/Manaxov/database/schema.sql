-- ============================================================
-- Схема к лабораторной №9 — Валентин Манахов.
-- База diary_lab09, таблицы categories и posts.
-- Файл пере-импортируемый: CREATE ... IF NOT EXISTS, данные
-- вставляются только в пустые таблицы.
--
-- Импорт (macOS/Linux):  mysql -u root -p < database/schema.sql
-- Импорт (Windows cmd):  mysql -u root -p < database\schema.sql
-- Импорт (PowerShell):   Get-Content database\schema.sql | mysql -u root -p
-- ============================================================

CREATE DATABASE IF NOT EXISTS diary_lab09
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE diary_lab09;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS posts (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  content     TEXT NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO categories (id, name, slug) VALUES
  (1, 'Учёба',       'study'),
  (2, 'Шахматы',     'chess'),
  (3, 'Путешествия', 'travel'),
  (4, 'Технологии',  'tech');

INSERT INTO posts (title, content, category_id, created_at)
SELECT * FROM (
  SELECT 'Первые недели семестра' AS title,
         'Начался новый семестр: клиент-серверные приложения, базы данных и английский для IT. Веду дневник, чтобы видеть, как растёт мой уровень от недели к неделе.' AS content,
         1 AS category_id, '2026-09-02 19:30:00' AS created_at
  UNION ALL SELECT 'Самарканд: Регистан на рассвете',
         'Приехал на площадь Регистан до открытия, когда там почти нет людей. Утренний свет на майолике медресе стоит ранней электрички.',
         3, '2026-10-03 08:15:00'
  UNION ALL SELECT 'Почему я полюбил Git',
         'Раньше у меня были папки «курсовая_финал_2» и «курсовая_финал_точно». Теперь есть коммиты с понятными сообщениями и возможность вернуться к любой версии проекта за секунду.',
         4, '2026-10-12 21:05:00'
  UNION ALL SELECT 'Бухара: прогулка по старому городу',
         'Провёл выходные в Бухаре. Торговые купола, медресе Мири-Араб и чай в тихом дворике — лучший способ перезагрузить голову перед новым учебным месяцем.',
         3, '2026-10-18 17:40:00'
  UNION ALL SELECT 'Как я готовлюсь к зимней сессии',
         'Разбил предметы по неделям, составил список вопросов по базам данных и информационной безопасности и договорился сам с собой: два часа учёбы без телефона каждый вечер.',
         1, '2026-11-05 20:10:00'
  UNION ALL SELECT 'Университетский шахматный турнир',
         'В субботу сыграл в турнире нашего факультета: четыре победы, одна ничья и одно обидное поражение из-за зевка ладьи. Итог — третье место и понимание, что эндшпили надо учить системно.',
         2, '2026-11-21 22:00:00'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM posts);
