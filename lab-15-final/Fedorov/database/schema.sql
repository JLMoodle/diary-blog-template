CREATE DATABASE IF NOT EXISTS diary_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE diary_db;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'user',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  content TEXT NOT NULL,
  status ENUM('draft', 'published') NOT NULL DEFAULT 'published',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT,
  INDEX idx_posts_category_status_date (category_id, status, created_at),
  INDEX idx_posts_user (user_id),
  FULLTEXT INDEX ft_posts_title_content (title, content)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
  INDEX idx_comments_post_date (post_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO users (id, username, email, password_hash, role) VALUES
  (1, 'fedorov_seed', 'seed@example.local', '$2y$10$usesomesillystringfore7hLuam/.AkN.mW2Ucq9.', 'user');

INSERT IGNORE INTO categories (id, name, slug) VALUES
  (1, 'Учёба', 'study'),
  (2, 'Код', 'code'),
  (3, 'Жизнь', 'life');

INSERT IGNORE INTO posts (id, user_id, category_id, title, content, status, created_at) VALUES
  (1, 1, 1, 'Подготовка к зачёту по базам данных', 'Повторяем JOIN, индексы, транзакции и нормализацию схем перед сдачей.', 'published', '2026-11-01 10:00:00'),
  (2, 1, 2, 'Разбор PDO и подготовленных запросов', 'Используем плейсхолдеры и execute для защиты от SQL-инъекций в PHP.', 'published', '2026-11-02 12:00:00'),
  (3, 1, 3, 'Спокойный вечер после пар', 'Немного отдыха, прогулка и наведение порядка в заметках на неделю.', 'published', '2026-11-03 18:30:00'),
  (4, 1, 2, 'Пагинация и сохранение фильтров', 'Передаём page, category и q через строки запроса, чтобы не терять контекст.', 'published', '2026-11-04 15:15:00'),
  (5, 1, 1, 'Конспект по безопасности веб-приложений', 'Проверяем экранирование через e(), CSRF-токены и хеширование паролей.', 'published', '2026-11-05 09:45:00'),
  (6, 1, 2, 'Проверка прав автора на сервере', 'Даже если кнопка скрыта в интерфейсе, на сервере сверяем user_id записи и сессии.', 'published', '2026-11-06 14:20:00');
