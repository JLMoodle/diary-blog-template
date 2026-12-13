<?php
/**
 * posts/index.php — список записей + живой поиск (лаба 13).
 */

require dirname(__DIR__) . '/includes/functions.php';

$pageTitle = 'Все записи';

$q = trim($_GET['q'] ?? '');
$posts = getPosts();

if ($q !== '') {
    $posts = array_filter($posts, function ($post) use ($q) {
        return mb_stripos($post['title'] . ' ' . $post['content'], $q) !== false;
    });
}

require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section class="posts">
    <h2>Все записи</h2>

    <p><a class="btn" href="add.php">Новая запись</a></p>

    <form method="get" action="index.php">
      <input type="search" id="search-input" name="q" placeholder="Поиск по записям" value="<?= e($q) ?>">
    </form>

    <div id="posts">
      <?php if (count($posts) === 0): ?>
        <p class="empty">Записей не найдено.</p>
      <?php endif; ?>

      <?php foreach ($posts as $post): ?>
        <article class="post">
          <h3><?= e($post['title']) ?></h3>
          <time datetime="<?= e($post['created_at']) ?>"><?= e($post['created_at']) ?></time>
          <p><?= e(mb_strimwidth($post['content'], 0, 200, '…')) ?></p>
          <p>
            <a class="read-more" data-action="view" href="view.php?id=<?= (int) $post['id'] ?>">Читать</a>
            · <a data-action="edit" href="edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
            · <a data-action="delete" href="delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
          </p>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>