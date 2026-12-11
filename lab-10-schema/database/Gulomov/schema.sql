-- ============================================================
-- diary_db — полная схема блога (лаба 10)
-- Таблицы: users, categories, posts, comments
-- Файл можно импортировать повторно: сначала DROP, потом CREATE.
-- ============================================================

CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE diary_db;

-- Удаляем от «детей» к «родителям», иначе внешние ключи не дадут удалить.
DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- ---------- users ----------
-- username и email UNIQUE: нельзя завести двух пользователей с одним логином
-- или почтой, иначе вход и восстановление пароля сломаются.
-- В password_hash лежит только хэш, пароль в открытом виде не храним.
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  email         VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------- categories ----------
-- slug UNIQUE: по нему делаем красивые адреса (/category/study)
-- вместо /category?id=1.
CREATE TABLE categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE
);

-- ---------- posts ----------
-- user_id и category_id могут быть NULL и имеют ON DELETE SET NULL:
-- если удалить автора или категорию, записи остаются, а не пропадают.
-- status: ENUM разрешает только draft или published.
CREATE TABLE posts (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  slug        VARCHAR(200) NULL UNIQUE,
  content     TEXT NOT NULL,
  status      ENUM('draft','published') NOT NULL DEFAULT 'published',
  user_id     INT UNSIGNED NULL,
  category_id INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE SET NULL ON UPDATE CASCADE,

  -- «свежие сверху»: сортировка по дате
  INDEX idx_posts_created (created_at),
  -- поиск по заголовку и тексту (пригодится в лабе 12)
  FULLTEXT INDEX ft_posts_search (title, content)
);

-- ---------- comments ----------
-- post_id ON DELETE CASCADE: комментарий не может жить без записи,
-- удалили запись, удалились и её комментарии.
-- user_id ON DELETE SET NULL: если автора удалили, комментарий остаётся.
CREATE TABLE comments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  content    TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE,

  -- нужен, чтобы быстро находить комментарии