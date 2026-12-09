SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS diary_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE diary_db;

-- Уникальный slug позволяет переименовать категорию, сохранив её адрес.
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE
);

SET @fresh_posts = NOT EXISTS (
    SELECT 1 FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'posts'
);

-- Поле category нужно странице из №9. Связь новой схемы хранится в category_id.
CREATE TABLE IF NOT EXISTS posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    continuation TEXT,
    category VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

DROP PROCEDURE IF EXISTS lab10_seed_diary;
DELIMITER //
CREATE PROCEDURE lab10_seed_diary()
BEGIN
    IF @fresh_posts THEN
        INSERT INTO categories (name, slug) SELECT 'Музыка', 'music'
        WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'music');
        INSERT INTO categories (name, slug) SELECT 'Фотоплёнка', 'photos'
        WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'photos');
        INSERT INTO categories (name, slug) SELECT 'Заметки', 'notes'
        WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'notes');

        INSERT INTO posts (title, content, continuation, category, created_at)
        SELECT 'Ещё один круг',
               'Самое обидное в короткой дороге — когда ты уже у подъезда, а в наушниках только начался лучший кусок трека.',
               'Есть два варианта: выключить на полуслове или сделать круг вокруг дома. У второго есть минус. На обратном пути может начаться ещё один хороший трек.',
               'Музыка',
               '2026-11-23 12:00:00'
        WHERE NOT EXISTS (SELECT 1 FROM posts WHERE title = 'Ещё один круг' AND created_at = '2026-11-23 12:00:00');

        INSERT INTO posts (title, content, continuation, category, created_at)
        SELECT 'Луна размером с пиксель',
               'Глазами видишь огромную луну над крышей. Достаёшь телефон — и вот у тебя на чёрном фоне белая точка.',
               'Такую фотку легко удалить. А потом замечаешь в нижнем углу вывеску магазина и сразу вспоминаешь, откуда смотрел. Ради этого угла пусть лежит.',
               'Фотоплёнка',
               '2026-11-22 12:00:00'
        WHERE NOT EXISTS (SELECT 1 FROM posts WHERE title = 'Луна размером с пиксель' AND created_at = '2026-11-22 12:00:00');

        INSERT INTO posts (title, content, continuation, category, created_at)
        SELECT 'Важная мысль в час ночи',
               'Если ночью записать «утром пойму», утром у тебя будет ровно одна зацепка. Почерк твой.',
               'Предлагаю правило для ночных заметок: оставлять хотя бы одно существительное. «Утром пойму про чайник» — уже какое-то начало расследования.',
               'Заметки',
               '2026-11-21 12:00:00'
        WHERE NOT EXISTS (SELECT 1 FROM posts WHERE title = 'Важная мысль в час ночи' AND created_at = '2026-11-21 12:00:00');

        INSERT INTO posts (title, content, continuation, category, created_at)
        SELECT 'Плейлист на одну остановку',
               'Пока выбирал песню для короткой поездки, автобус уже подъехал к моей остановке.',
               'На обратном пути включил первый трек ещё до посадки. Успел и припев, и свою остановку.',
               'Музыка',
               '2026-11-20 12:00:00'
        WHERE NOT EXISTS (SELECT 1 FROM posts WHERE title = 'Плейлист на одну остановку' AND created_at = '2026-11-20 12:00:00');

        INSERT INTO posts (title, content, continuation, category, created_at)
        SELECT 'Свет в окне напротив',
               'На снимке вечернего двора одно окно получилось ярче всех фонарей.',
               'Приблизил кадр в поисках лампы. Оказалось, стекло поймало последние минуты заката.',
               'Фотоплёнка',
               '2026-11-19 12:00:00'
        WHERE NOT EXISTS (SELECT 1 FROM posts WHERE title = 'Свет в окне напротив' AND created_at = '2026-11-19 12:00:00');
    END IF;
END//
DELIMITER ;
CALL lab10_seed_diary();
DROP PROCEDURE lab10_seed_diary;

-- Уникальные логин и почта однозначно определяют учётную запись.
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('author', 'reader') NOT NULL DEFAULT 'reader'
) ENGINE=InnoDB;

-- Индексы поддерживают выборки по автору, категории, дате и поиск по тексту.
-- SET NULL сохраняет саму запись после удаления категории или автора.
DROP PROCEDURE IF EXISTS lab10_upgrade_posts;
DELIMITER //
CREATE PROCEDURE lab10_upgrade_posts()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'posts' AND column_name = 'slug'
    ) THEN
        ALTER TABLE posts
            MODIFY category VARCHAR(100) NOT NULL DEFAULT '',
            ADD slug VARCHAR(190) NULL UNIQUE,
            ADD user_id INT UNSIGNED NULL,
            ADD category_id INT UNSIGNED NULL,
            ADD status ENUM('draft','published') NOT NULL DEFAULT 'draft',
            ADD INDEX idx_posts_user (user_id),
            ADD INDEX idx_posts_category (category_id),
            ADD INDEX idx_posts_created (created_at),
            ADD FULLTEXT INDEX ft_posts_search (title, content),
            ADD CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id)
                ON DELETE SET NULL ON UPDATE CASCADE,
            ADD CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories(id)
                ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;
END//
DELIMITER ;
CALL lab10_upgrade_posts();
DROP PROCEDURE lab10_upgrade_posts;

-- Комментарий принадлежит конкретной записи и удаляется вместе с ней.
-- Если автор удалён, текст комментария остаётся в дневнике.
CREATE TABLE IF NOT EXISTS comments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_comments_post (post_id),
    INDEX idx_comments_user (user_id),
    CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

START TRANSACTION;
INSERT INTO users (username, email, password_hash, role)
SELECT 'smishlyayev', 'sacredagc@users.noreply.github.com', '!', 'author'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'smishlyayev');

UPDATE posts AS p
LEFT JOIN categories AS c ON c.name = p.category
JOIN users AS u ON u.username = 'smishlyayev'
SET p.slug = CONCAT('post-', p.id), p.category_id = c.id,
    p.user_id = u.id, p.status = 'published'
WHERE p.slug IS NULL;

INSERT INTO comments (post_id, user_id, content)
SELECT p.id, p.user_id, 'На снимке сначала замечаешь вывеску, а потом уже луну.'
FROM posts AS p
WHERE p.title = 'Луна размером с пиксель'
  AND NOT EXISTS (SELECT 1 FROM comments AS c WHERE c.post_id = p.id)
ORDER BY p.id LIMIT 1;
COMMIT;

ALTER TABLE posts MODIFY slug VARCHAR(190) NOT NULL;
