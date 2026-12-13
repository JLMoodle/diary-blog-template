<?php
/**
 * posts/view.php?id=N — одна запись. Неверный или несуществующий id → 404.
 */
require __DIR__ . '/../includes/functions.php';

$id   = parseId($_GET['id'] ?? null);
$post = $id > 0 ? findPost($id) : null;
if ($post === null) {
    abort404();
}

// Черновик не должен «светиться» посторонним: для них его как будто нет (404, а не 403).
$user = currentUser();
if ($post['status'] === 'draft' && !canModify($user, $post)) {
    abort404();
}

$categoryMap = getCategoryMap();
$comments    = getComments($id);
$pageTitle   = $post['title'];
$active      = 'posts';

require __DIR__ . '/../includes/header.php';
?>
  <div class="layout">
    <main>
      <?php if (isset($_GET['created'])): ?>
        <p class="flash ok" role="status">Запись создана.</p>
      <?php elseif (isset($_GET['updated'])): ?>
        <p class="flash ok" role="status">Изменения сохранены.</p>
      <?php endif; ?>

      <article class="post<?= $post['status'] === 'draft' ? ' draft' : '' ?>">
        <span class="badge"><?= e($categoryMap[(int) $post['category_id']] ?? 'Без категории') ?></span>
        <?php if ($post['status'] === 'draft'): ?><span class="badge">Черновик</span><?php endif; ?>
        <h2><?= e($post['title']) ?></h2>
        <time datetime="<?= e($post['created_at']) ?>"><?= e(formatDate($post['created_at'])) ?></time>
        <p><?= nl2br(e($post['content'])) ?></p>
        <div class="post-actions">
          <?php if (canModify($user, $post)): ?>
            <a class="btn btn-light" href="<?= e(url('posts/edit.php?id=' . (int) $post['id'])) ?>">Изменить</a>
            <a class="btn btn-danger" href="<?= e(url('posts/delete.php?id=' . (int) $post['id'])) ?>">Удалить</a>
          <?php endif; ?>
          <a href="<?= e(url('index.php')) ?>">← На главную</a>
        </div>
      </article>

      <section>
        <h2>Комментарии (<?= count($comments) ?>)</h2>
        <?php if (!$comments): ?>
          <p class="empty">Комментариев пока нет.</p>
        <?php endif; ?>
        <?php foreach ($comments as $comment): ?>
          <div class="comment">
            <strong><?= e($comment['username'] ?? 'аноним') ?></strong>
            <span class="meta"> · <?= e(formatDate($comment['created_at'])) ?></span>
            <p><?= e($comment['content']) ?></p>
          </div>
        <?php endforeach; ?>
      </section>
    </main>
    <aside>
      <h2>Навигация</h2>
      <ul>
        <li><a href="<?= e(url('posts/index.php')) ?>">Все записи</a></li>
        <li><a href="<?= e(url('posts/add.php')) ?>">Новая запись</a></li>
      </ul>
    </aside>
  </div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
