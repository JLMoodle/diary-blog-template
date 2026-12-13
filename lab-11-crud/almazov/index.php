<?php
/**
 * index.php — главная (лаба 11): опубликованные записи с действиями «Читать / Изменить / Удалить».
 */
require __DIR__ . '/includes/functions.php';

$pageTitle   = 'Главная';
$active      = 'home';
$q           = trim((string) ($_GET['q'] ?? ''));
$posts       = getPublishedPosts($q);
$categoryMap = getCategoryMap();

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
            <span class="badge"><?= e($categoryMap[(int) $post['category_id']] ?? 'Без категории') ?></span>
            <h3><?= e($post['title']) ?></h3>
            <time datetime="<?= e($post['created_at']) ?>"><?= e(formatDate($post['created_at'])) ?></time>
            <p><?= e(mb_strimwidth($post['content'], 0, 220, '…')) ?></p>
            <div class="post-actions">
              <a class="btn" href="<?= e(url('posts/view.php?id=' . (int) $post['id'])) ?>">Читать</a>
              <a class="btn btn-light" href="<?= e(url('posts/edit.php?id=' . (int) $post['id'])) ?>">Изменить</a>
              <a class="btn btn-danger" href="<?= e(url('posts/delete.php?id=' . (int) $post['id'])) ?>">Удалить</a>
            </div>
          </article>
        <?php endforeach; ?>
      </section>
    </main>

    <aside>
      <h2>Категории</h2>
      <ul>
        <?php foreach ($categoryMap as $name): ?>
          <li><span><?= e($name) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <p style="margin-top:1rem"><a class="btn" href="<?= e(url('posts/add.php')) ?>">Новая запись</a></p>
    </aside>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
