<?php
/**
 * index.php — главная (лаба 9): записи читаются из таблицы posts через PDO.
 * На странице выполняется ровно один SQL-запрос.
 */
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Главная';
$active    = 'home';

$q     = trim((string) ($_GET['q'] ?? ''));
$posts = $q !== '' ? searchPosts($q) : getPosts();

require __DIR__ . '/includes/header.php';
?>
  <div class="layout">
    <main>
      <section>
        <h2>Последние записи</h2>

        <form class="search-form" action="<?= e(url('index.php')) ?>" method="get">
          <input type="search" name="q" value="<?= e($q) ?>" placeholder="Поиск по записям…" aria-label="Поиск">
          <button type="submit">Найти</button>
        </form>

        <?php if ($q !== ''): ?>
          <p class="status-line">Найдено записей: <?= count($posts) ?> · запрос «<?= e($q) ?>» · <a href="<?= e(url('index.php')) ?>">сбросить</a></p>
        <?php endif; ?>

        <?php if (count($posts) === 0): ?>
          <p class="empty">Записей не найдено.</p>
        <?php endif; ?>

        <?php foreach ($posts as $post): ?>
          <article class="post">
            <h3><?= e($post['title']) ?></h3>
            <time datetime="<?= e($post['created_at']) ?>"><?= e(formatDate($post['created_at'])) ?></time>
            <p><?= e($post['content']) ?></p>
          </article>
        <?php endforeach; ?>
      </section>
    </main>

    <aside>
      <h2>О проекте</h2>
      <p>Записи лежат в MySQL (таблица <code>posts</code>) и читаются через PDO одним запросом.</p>
    </aside>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
