-- ============================================================
-- Схема к лабораторной №11 (схема из лабы 10) — Валентин Манахов.
-- База diary_lab11: users, categories, posts, comments.
-- Файл пере-импортируемый: все таблицы и индексы создаются внутри
-- CREATE TABLE IF NOT EXISTS, данные вставляются только в пустые
-- таблицы (или через INSERT IGNORE по UNIQUE-ключу).
--
-- Импорт (macOS/Linux):  mysql -u root -p < database/schema.sql
-- Импорт (Windows cmd):  mysql -u root -p < database\schema.sql
-- Импорт (PowerShell):   Get-Content database\schema.sql | mysql -u root -p
-- ============================================================

CREATE DATABASE IF NOT EXISTS diary_lab11
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE diary_lab11;

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- users: авторы записей и комментариев.
-- Почему UNIQUE на username и email: по ним человек входит в систему;
-- без UNIQUE можно завести двух «valentin» и войти под чужим аккаунтом.
-- В базе хранится только хеш пароля (password_hash), сам пароль — никогда.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL,
  email         VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('author', 'admin') NOT NULL DEFAULT 'author',
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_users_username UNIQUE (username),
  CONSTRAINT uq_users_email    UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- categories: учёба / шахматы / путешествия / технологии.
-- slug нужен для красивых URL (?category=chess вместо ?category=2):
-- он читается человеком и не меняется, если порядок строк изменится.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL,
  CONSTRAINT uq_categories_slug UNIQUE (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- posts: записи дневника.
-- category_id: ON DELETE RESTRICT — категорию нельзя удалить, пока в ней
--   есть записи. Тихо потерять рубрику или оставить записи «без рубрики»
--   хуже, чем получить ошибку и сначала перенести записи.
-- user_id: ON DELETE SET NULL — если аккаунт автора удалён, сами записи
--   дневника остаются (колонка поэтому NULL-able).
-- ON UPDATE CASCADE — если id родителя изменится, ссылки обновятся сами.
-- status: ENUM('draft','published') — черновик не показывается на сайте.
-- Индексы: created_at (сортировка «свежие сверху»), FK-колонки (JOIN и
--   проверка внешних ключей), FULLTEXT по title+content (поиск в лабе 12).
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS posts (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NULL,
  category_id INT UNSIGNED NOT NULL,
  title       VARCHAR(200) NOT NULL,
  content     TEXT         NOT NULL,
  status      ENUM('draft', 'published') NOT NULL DEFAULT 'published',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_posts_title CHECK (CHAR_LENGTH(title) >= 3),
  CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_posts_created  (created_at),
  INDEX idx_posts_category (category_id),
  INDEX idx_posts_user     (user_id),
  FULLTEXT INDEX ft_posts_search (title, content)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- comments: комментарии к записям.
-- post_id: ON DELETE CASCADE — комментарий не имеет смысла без записи,
--   поэтому он удаляется вместе с ней (в отличие от категорий и авторов).
-- user_id: SET NULL — комментарий остаётся, даже если аккаунт удалён.
-- status: ENUM('visible','hidden') — скрытый комментарий (модерация) не
--   удаляется из базы. CHECK не даёт сохранить пустой текст.
-- idx_comments_post нужен, чтобы каскадное удаление и вывод комментариев
--   записи не сканировали всю таблицу.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS comments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  content    TEXT         NOT NULL,
  status     ENUM('visible', 'hidden') NOT NULL DEFAULT 'visible',
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_comments_content CHECK (CHAR_LENGTH(TRIM(content)) > 0),
  CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_comments_post    (post_id),
  INDEX idx_comments_user    (user_id),
  INDEX idx_comments_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Начальные данные
-- ------------------------------------------------------------
INSERT IGNORE INTO users (id, username, email, password_hash, role) VALUES
  (1, 'valentin', 'valentin@example.com', '$2y$12$YVH17NRfbX/LiBqbTHAjeutFLmN1ZzX0AqMZ.pMsuUfWI41w8UaZa', 'admin'),
  (2, 'guest',    'guest@example.com',    '$2y$12$YVH17NRfbX/LiBqbTHAjeutFLmN1ZzX0AqMZ.pMsuUfWI41w8UaZa', 'author');

INSERT IGNORE INTO categories (id, name, slug) VALUES
  (1, 'Учёба',       'study'),
  (2, 'Шахматы',     'chess'),
  (3, 'Путешествия', 'travel'),
  (4, 'Технологии',  'tech');

INSERT INTO posts (user_id, category_id, title, content, created_at)
SELECT 1, c.id, s.title, s.content, s.created_at
FROM (
  SELECT 'Первые недели семестра' AS title,
         'Начался новый семестр: клиент-серверные приложения, базы данных и английский для IT. Веду дневник, чтобы видеть, как растёт мой уровень от недели к неделе.' AS content,
         'study' AS slug, '2026-09-02 19:30:00' AS created_at
  UNION ALL SELECT 'Самарканд: Регистан на рассвете',
         'Приехал на площадь Регистан до открытия, когда там почти нет людей. Утренний свет на майолике медресе стоит ранней электрички.',
         'travel', '2026-10-03 08:15:00'
  UNION ALL SELECT 'Почему я полюбил Git',
         'Раньше у меня были папки «курсовая_финал_2» и «курсовая_финал_точно». Теперь есть коммиты с понятными сообщениями и возможность вернуться к любой версии проекта за секунду.',
         'tech', '2026-10-12 21:05:00'
  UNION ALL SELECT 'Бухара: прогулка по старому городу',
         'Провёл выходные в Бухаре. Торговые купола, медресе Мири-Араб и чай в тихом дворике — лучший способ перезагрузить голову перед новым учебным месяцем.',
         'travel', '2026-10-18 17:40:00'
  UNION ALL SELECT 'Как я готовлюсь к зимней сессии',
         'Разбил предметы по неделям, составил список вопросов по базам данных и информационной безопасности и договорился сам с собой: два часа учёбы без телефона каждый вечер.',
         'study', '2026-11-05 20:10:00'
  UNION ALL SELECT 'Университетский шахматный турнир',
         'В субботу сыграл в турнире нашего факультета: четыре победы, одна ничья и одно обидное поражение из-за зевка ладьи. Итог — третье место и понимание, что эндшпили надо учить системно.',
         'chess', '2026-11-21 22:00:00'
) AS s
JOIN categories c ON c.slug = s.slug
WHERE NOT EXISTS (SELECT 1 FROM posts)
ORDER BY s.created_at;

INSERT INTO comments (post_id, user_id, content, created_at)
SELECT p.id, 2, s.content, s.created_at
FROM (
  SELECT 'Самарканд: Регистан на рассвете' AS title, 'Тоже ездил в октябре, рассвет там действительно особенный.' AS content, '2026-10-04 09:20:00' AS created_at
  UNION ALL SELECT 'Почему я полюбил Git', 'Добавь ещё про ветки, это отдельная магия.', '2026-10-13 12:00:00'
  UNION ALL SELECT 'Почему я полюбил Git', 'Папку «финал_точно» узнал в себе :)', '2026-10-14 18:45:00'
  UNION ALL SELECT 'Университетский шахматный турнир', 'Поздравляю с третьим местом! Эндшпили и правда решают.', '2026-11-22 10:30:00'
) AS s
JOIN posts p ON p.title = s.title
WHERE NOT EXISTS (SELECT 1 FROM comments)
ORDER BY s.created_at;
