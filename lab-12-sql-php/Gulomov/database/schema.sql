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
  INDEX idx_comments_post (post_id)
);

-- ---------- тестовые данные ----------
INSERT INTO users (username, email, password_hash, role) VALUES
  ('amir', 'amir@example.com', 'test_hash_not_real', 'admin');

INSERT INTO categories (name, slug) VALUES
  ('Учёба', 'study'),
  ('Хобби', 'hobby'),
  ('Технологии', 'tech'),
  ('Жизнь', 'life');

INSERT INTO posts (title, slug, content, status, user_id, category_id) VALUES
  ('Как начать дневник', 'kak-nachat-dnevnik', 'Первая запись: зачем я веду дневник и что в нём будет.', 'published', 1, 4),
  ('Первая неделя учёбы', 'pervaya-nedelya-ucheby', 'Познакомился с группой, разобрался с расписанием и платформой.', 'published', 1, 1),
  ('Моя первая лаба по PHP', 'pervaya-laba-php', 'Установил окружение и запустил свой первый PHP-сервер.', 'published', 1, 3),
  ('Что такое Git', 'chto-takoe-git', 'Научился делать коммиты и отправлять свою папку в общий репозиторий.', 'published', 1, 3),
  ('Планы на зиму', 'plany-na-zimu', 'Хочу закончить все лабы вовремя и подготовиться к сессии.', 'draft', 1, 4);

-- ---------- дополнительные данные для проверки пагинации и поиска (лаба 12) ----------
INSERT INTO posts (title, slug, content, status, user_id, category_id) VALUES
  ('Знакомство с MySQL', 'znakomstvo-s-mysql', 'Создал базу данных и первые таблицы для дневника.', 'published', 1, 3),
  ('Гитара по вечерам', 'gitara-po-vecheram', 'Учу новые аккорды после учёбы, получается всё лучше.', 'published', 1, 2),
  ('Подготовка к экзамену', 'podgotovka-k-ekzamenu', 'Составил план повторения по математике и базам данных.', 'published', 1, 1),
  ('Прогулка по городу', 'progulka-po-gorodu', 'Погуляли с друзьями, сделали много фотографий.', 'published', 1, 4),
  ('Что такое JOIN', 'chto-takoe-join', 'JOIN соединяет строки двух таблиц по условию, а LEFT JOIN оставляет все строки левой таблицы.', 'published', 1, 3),
  ('Новая книга', 'novaya-kniga', 'Начал читать книгу про привычки, пока нравится.', 'published', 1, 2),
  ('Индексы ускоряют запросы', 'indeksy-uskoryayut-zaprosy', 'EXPLAIN показал, что без индекса MySQL читает всю таблицу.', 'published', 1, 3),
  ('Итоги месяца', 'itogi-mesyaca', 'Закрыл несколько лаб и разобрался с пагинацией.', 'published', 1, 1);

INSERT INTO comments (post_id, user_id, content) VALUES
  (2, 1, 'Расписание наконец-то понятно.'),
  (4, 1, 'Git оказался проще, чем я думал.'),
  (6, 1, 'MySQL уже не пугает.'),
  (10, 1, 'JOIN теперь понятен.'),
  (11, 1, 'Индексы реально работают.');