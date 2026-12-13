CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE diary_db;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(64) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  title VARCHAR(255) NOT NULL,
  content TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_posts_category
    FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories (slug, name) VALUES
  ('study', 'Учёба'),
  ('php', 'PHP и БД'),
  ('notes', 'Заметки'),
  ('life', 'Жизнь');

INSERT INTO posts (category_id, title, content, created_at)
SELECT c.id, v.title, v.content, v.created_at
FROM (
  SELECT 'study' AS slug, 'Подключение PHP к MySQL через PDO' AS title,
         'Настроили единую точку подключения db() с ATTR_ERRMODE => ERRMODE_EXCEPTION и ATTR_DEFAULT_FETCH_MODE => FETCH_ASSOC.' AS content,
         '2026-12-14 10:00:00' AS created_at
  UNION ALL
  SELECT 'php', 'Почему важен utf8mb4 в DSN',
         'Кодировка utf8mb4 корректно передаёт кириллицу и любые символы Unicode без потери данных при чтении и записи.' AS content,
         '2026-12-12 15:30:00' AS created_at
  UNION ALL
  SELECT 'notes', 'Параметры подключения через getenv()',
         'Хост, имя базы, логин и пароль берём из переменных окружения, а секреты не кладём в репозиторий.' AS content,
         '2026-12-10 12:15:00' AS created_at
  UNION ALL
  SELECT 'study', 'Один запрос на главной странице',
         'Метод getPosts() выполняет один SELECT * FROM posts ORDER BY created_at DESC и возвращает массив записей.' AS content,
         '2026-12-08 09:45:00' AS created_at
  UNION ALL
  SELECT 'life', 'Безопасный вывод через e()',
         'Все данные из базы при рендеринге в HTML проходят через htmlspecialchars с ENT_QUOTES и UTF-8.' AS content,
         '2026-12-06 18:20:00' AS created_at
) AS v
LEFT JOIN categories c ON c.slug = v.slug;
