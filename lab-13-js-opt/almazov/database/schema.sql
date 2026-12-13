-- ============================================================
-- diary_db — полная схема блога-дневника (лаба 10, автор: Рудольф Алмазов).
-- Таблицы: users, categories, posts, comments.
-- Импорт: mysql -u root -p < database/schema.sql
--
-- Файл ПЕРЕИМПОРТИРУЕМЫЙ: сначала удаляются таблицы (в порядке «дети → родители»),
-- потом создаются заново. Данные учебные, поэтому потерять нечего; DROP без IF NOT EXISTS
-- выбран сознательно: так схема из лабы 9 (таблица posts без связей) корректно заменяется
-- и работает одинаково в MySQL 8 и MariaDB 10.x (там нет ADD COLUMN IF NOT EXISTS).
--
-- Демо-пароль всех пользователей: Diary2026!  (в базе хранится только хеш password_hash()).
-- ============================================================

CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

SET NAMES utf8mb4;
USE diary_db;

DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- ------------------------------------------------------------
-- users: авторы и читатели.
-- username и email UNIQUE: по ним входят и ищут пользователя, дубли недопустимы.
-- В password_hash лежит ТОЛЬКО хеш (bcrypt, ~60 символов; 255 — запас под другие алгоритмы).
-- ------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  email         VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT chk_users_username CHECK (CHAR_LENGTH(username) >= 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- categories: справочник. slug UNIQUE — по нему строятся ссылки ?category=tech.
-- ------------------------------------------------------------
CREATE TABLE categories (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- posts: записи дневника.
--  * user_id     → users.id       ON DELETE SET NULL: удалили аккаунт — записи остаются в дневнике
--                                 без автора (колонка поэтому NULL-able).
--  * category_id → categories.id  ON DELETE SET NULL: удаление категории не должно уничтожать
--                                 посты, они просто становятся «без категории».
--                                 (RESTRICT тоже возможен, но мешал бы чистить справочник.)
--  * status ENUM: только draft/published; черновики не видны на главной.
--  * ON UPDATE CASCADE: если когда-нибудь изменится id родителя, ссылки обновятся сами.
-- Индексы:
--  * idx_posts_created       — сортировка «свежие сверху» (ORDER BY created_at DESC).
--  * idx_posts_cat_status    — фильтр по категории и статусу + сортировка (JOIN, WHERE).
--  * idx_posts_user          — JOIN с users и выборка «записи автора».
--  * ft_posts_search         — FULLTEXT для MATCH ... AGAINST (поиск в лабе 12).
-- ------------------------------------------------------------
CREATE TABLE posts (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NULL,
  category_id INT UNSIGNED NULL,
  title       VARCHAR(200) NOT NULL,
  content     TEXT NOT NULL,
  status      ENUM('draft', 'published') NOT NULL DEFAULT 'published',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_posts_created (created_at),
  KEY idx_posts_cat_status (category_id, status, created_at),
  KEY idx_posts_user (user_id),
  FULLTEXT KEY ft_posts_search (title, content),
  CONSTRAINT fk_posts_user     FOREIGN KEY (user_id)     REFERENCES users (id)      ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT chk_posts_title   CHECK (CHAR_LENGTH(title) >= 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- comments: комментарии к записям.
--  * post_id → posts.id  ON DELETE CASCADE: комментарий не существует без записи, поэтому
--                        вместе с записью удаляются и её комментарии.
--  * user_id → users.id  ON DELETE SET NULL: комментарий остаётся, автор станет «аноним».
--  * idx_comments_post   — без него удаление записи и вывод комментариев сканировали бы всю таблицу.
-- ------------------------------------------------------------
CREATE TABLE comments (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  post_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  content    TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_comments_post (post_id, created_at),
  KEY idx_comments_user (user_id),
  CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Учебные данные
-- ============================================================
INSERT INTO users (username, email, password_hash, role) VALUES
  ('rudolf', 'rudolf@example.com', '$2y$10$EIeiIapkVv6/.RlnSkztAOwztO6.sComaYnh.2T3CYzeQOrVMdkPK', 'admin'),
  ('anna_k', 'anna@example.com', '$2y$10$EIeiIapkVv6/.RlnSkztAOwztO6.sComaYnh.2T3CYzeQOrVMdkPK', 'user'),
  ('timur', 'timur@example.com', '$2y$10$EIeiIapkVv6/.RlnSkztAOwztO6.sComaYnh.2T3CYzeQOrVMdkPK', 'user');

INSERT INTO categories (name, slug) VALUES
  ('Учёба', 'study'),
  ('Хобби', 'hobby'),
  ('Технологии', 'tech'),
  ('Жизнь', 'life');

INSERT INTO posts (user_id, category_id, title, content, status, created_at) VALUES
  (1, 3, 'Зачем мне Git, если я работаю один', 'Сделал первый коммит в учебном репозитории. Раньше я копировал папки с названиями вроде «проект_финал_2». Теперь вся история изменений хранится в Git, и любую ошибку можно откатить за секунду.', 'published', '2026-09-02 18:20:00'),
  (1, 1, 'Семантика вместо каши из div', 'Переписал главную страницу с тегами header, main и article. Код стал читаться как оглавление, а скринридеру сразу понятно, где навигация, а где сами записи дневника.', 'published', '2026-09-16 09:05:00'),
  (1, 2, 'Утренний бег и дедлайны', 'Начал бегать по утрам до пар. Тридцати минут хватает, чтобы голова очистилась и задачи по программированию перестали казаться неподъёмными. Заодно приучаю себя вставать вовремя.', 'published', '2026-10-01 07:40:00'),
  (1, 3, 'CSS-переменные спасли мой вечер', 'Захотел сменить акцентный цвет сайта и вместо сорока правок поменял одну строку в :root. После этого понял, зачем нужны custom properties, и теперь выношу в них цвета, отступы и радиусы.', 'published', '2026-10-19 21:15:00'),
  (1, 4, 'Как не утонуть в лабораторных', 'Расписал все пятнадцать лабораторных по неделям и стараюсь сдавать хотя бы по одной в два дня. Небольшими порциями работать проще, чем в последнюю ночь перед зачётом.', 'published', '2026-11-07 19:30:00'),
  (1, 1, 'Первая настоящая база данных', 'Спроектировал четыре таблицы: users, categories, posts и comments. Больше всего времени ушло на внешние ключи и правила удаления. Теперь понимаю, почему комментарии должны исчезать вместе с записью.', 'published', '2026-11-24 16:45:00'),
  (1, 2, 'Фильмы про хакеров: что правда, а что нет', 'Пересматривал любимые фильмы про взлом и ловил себя на мысли, что настоящая безопасность скучнее: экранирование вывода, подготовленные запросы и токены форм. Зато она реально защищает.', 'published', '2026-12-05 22:10:00'),
  (1, 4, 'Идеи для следующих записей', 'Черновик: хочу написать про первые впечатления от защиты приложения и про то, как я проверял форму на XSS. Пока только набросок.', 'draft', '2026-12-10 12:00:00');

INSERT INTO comments (post_id, user_id, content, created_at) VALUES
  (1, 2, 'Git и правда спасает. Я тоже раньше жила с папками «финал_правда_финал».', '2026-09-03 10:12:00'),
  (1, 3, 'Добавь в следующей записи про .gitignore, это отдельная боль.', '2026-09-03 12:40:00'),
  (2, 2, 'Скринридеры и правда читают такую страницу заметно лучше.', '2026-09-17 08:30:00'),
  (4, 3, 'Переменные в :root — лучшее, что случилось с моими стилями.', '2026-10-20 18:05:00'),
  (6, 1, 'Спасибо за комментарии! Внешние ключи ещё придётся поддерживать, но теперь понятно зачем.', '2026-11-25 09:00:00'),
  (7, 2, 'Согласна: настоящая защита выглядит скучно, но работает.', '2026-12-06 20:15:00');
