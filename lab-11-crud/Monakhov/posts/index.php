<?php
/**
 * posts/index.php — READ списка всех записей (лаба 11), включая черновики.
 */

require dirname(__DIR__) . '/includes/functions.php';

$pageTitle  = 'Все записи';
$activePage = 'posts';
$posts      = getAllPosts();
require dirname(__DIR__) . '/includes/header.php';
?>
  <div class="layout layout-single">
    <main>
      <section class="posts">
        <h2>Все записи (<?= count($posts) ?>)</h2>
        <p><a class="btn" href="add.php">Новая запись</a></p>

        <?php if (count($posts) === 0): ?>
          <p class="empty">Записей пока нет.</p>
        <?php endif; ?>

        <?php foreach ($posts as $post): ?>
          <article class="post">
            <h3><a href="view.php?id=<?= (int) $post['id'] ?>"><?= e($post['title']) ?></a></h3>
            <time datetime="<?= e(substr($post['created_at'], 0, 10)) ?>"><?= e(formatDate(substr($post['created_at'], 0, 10))) ?></time>
            <span class="tag"><?= e($post['category_name']) ?></span>
            <?php if ($post['status'] === 'draft'): ?><span class="tag draft">Черновик</span><?php endif; ?>
            <p><?= e(mb_strimwidth($post['content'], 0, 160, '…')) ?></p>
            <p class="actions">
              <a href="view.php?id=<?= (int) $post['id'] ?>">Читать</a>
              <a href="edit.php?id=<?= (int) $post['id'] ?>">Изменить</a>
              <a class="danger" href="delete.php?id=<?= (int) $post['id'] ?>">Удалить</a>
            </p>
          </article>
        <?php endforeach; ?>
      </section>
    </main>
  </div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
