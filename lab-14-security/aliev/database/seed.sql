-- ============================================================
-- seed.sql — мои записи и комментарии (лабы 9 и 12).
-- Импортируется ПОСЛЕ schema.sql. Повторный импорт безопасен:
-- записи добавляются только в пустую таблицу posts, комментарии — в пустую comments.
-- ============================================================

-- Кодировка клиента задана явно: импорт работает независимо от локали терминала.
SET NAMES utf8mb4;

USE diary_db;

INSERT INTO posts (title, content, created_at, user_id, category_id, status)
SELECT t.title, t.content, t.created_at,
       (SELECT id FROM users WHERE username = 'aliev'),
       (SELECT id FROM categories WHERE slug = t.slug),
       t.status
FROM (
  SELECT 'Первый день в НИТУ МИСИС' AS title,
         'Познакомился с группой 8-24 ИСиТ, узнал расписание и получил доступ к учебной платформе.' AS content,
         '2026-09-01 09:00:00' AS created_at, 'study' AS slug, 'published' AS status
  UNION ALL SELECT 'Excel: сводные таблицы',
         'Разобрался, как строить сводные таблицы и диаграммы по данным о продажах.',
         '2026-09-12 18:30:00', 'tech', 'published'
  UNION ALL SELECT 'Выходные за городом',
         'Поездка с друзьями на природу: шашлык, футбол и долгие разговоры у костра.',
         '2026-09-20 21:10:00', 'life', 'published'
  UNION ALL SELECT 'Настольный теннис',
         'Начал ходить на секцию по настольному теннису два раза в неделю.',
         '2026-10-03 19:00:00', 'hobby', 'published'
  UNION ALL SELECT 'Первая страница на PHP',
         'Запустил локальный сервер и вывел список записей блога из массива PHP.',
         '2026-11-15 20:15:00', 'tech', 'published'
  UNION ALL SELECT 'Подготовка к зачётной неделе',
         'Составил план повторения по информационным технологиям и базам данных.',
         '2026-12-01 22:00:00', 'study', 'published'
  UNION ALL SELECT 'MySQL: связи между таблицами',
         'Разобрался с внешними ключами и правилами удаления: SET NULL для автора, CASCADE для комментариев.',
         '2026-12-03 20:00:00', 'tech', 'published'
  UNION ALL SELECT 'Турнир по настольному теннису',
         'В субботу сыграл первый турнир в секции: дошёл до четвертьфинала и понял, над чем работать.',
         '2026-12-05 17:45:00', 'hobby', 'published'
  UNION ALL SELECT 'Черновик: план на каникулы',
         'Пока только набросок, поэтому запись не должна показываться на главной странице блога.',
         '2026-12-06 12:00:00', 'life', 'draft'
) AS t
WHERE (SELECT COUNT(*) FROM posts) = 0;

INSERT INTO comments (post_id, user_id, content, created_at)
SELECT (SELECT id FROM posts WHERE title = t.title LIMIT 1),
       (SELECT id FROM users WHERE username = 'aliev'),
       t.content, t.created_at
FROM (
  SELECT 'Первый день в НИТУ МИСИС' AS title, 'Хорошее начало, осталось не пропускать пары.' AS content, '2026-09-02 10:00:00' AS created_at
  UNION ALL SELECT 'Excel: сводные таблицы', 'Пригодится для курсовой по информационным системам.', '2026-09-13 12:00:00'
  UNION ALL SELECT 'Настольный теннис', 'Надо записаться на турнир секции.', '2026-10-04 09:30:00'
  UNION ALL SELECT 'Первая страница на PHP', 'Следующий шаг — подключить базу данных.', '2026-11-16 08:15:00'
  UNION ALL SELECT 'Подготовка к зачётной неделе', 'Начать повторять с баз данных.', '2026-12-02 07:40:00'
  UNION ALL SELECT 'MySQL: связи между таблицами', 'Проверить, что удаление записи убирает и комментарии.', '2026-12-04 21:00:00'
) AS t
WHERE (SELECT COUNT(*) FROM comments) = 0;
