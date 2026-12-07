SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS diary_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE diary_db;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    continuation TEXT,
    category VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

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
