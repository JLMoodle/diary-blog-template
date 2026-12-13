<?php
/**
 * posts/index.php — список всех записей (включая черновики) в виде таблицы управления.
 */
require __DIR__ . '/../includes/functions.php';

$pageTitle   = 'Все записи';
$active      = 'posts';
$posts       = getAllPosts();
$categoryMap = getCategoryMap();

require __DIR__ . '/../includes/header.php';
?>
  <div class="layout">
    <main>
      <div class="page-title-row">
        <h2>Все записи</h2>
        <a class="btn" href="<?= e(url('posts/add.php')) ?>">Новая запись</a>
      </div>

      <?php if (isset($_GET['deleted'])): ?>
        <p class="flash ok" role="status">Запись удалена.</p>
      <?php endif; ?>

      <?php if (count($posts) === 0): ?>
        <p class="empty">Записей пока нет.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="posts-table">
            <thead>
              <tr><th>Заголовок</th><th>Категория</th><th>Статус</th><th>Дата</th><th>Действия</th></tr>
            </thead>
            <tbody>
              <?php foreach ($posts as $post): ?>
                <tr>
                  <td><a href="<?= e(url('posts/view.php?id=' . (int) $post['id'])) ?>"><?= e($post['title']) ?></a></td>
                  <td><?= e($categoryMap[(int) $post['category_id']] ?? '—') ?></td>
                  <td><?= $post['status'] === 'draft' ? 'Черновик' : 'Опубликовано' ?></td>
                  <td><?= e(formatDate($post['created_at'])) ?></td>
                  <td>
                    <a href="<?= e(url('posts/edit.php?id=' . (int) $post['id'])) ?>">Изменить</a> ·
                    <a href="<?= e(url('posts/delete.php?id=' . (int) $post['id'])) ?>">Удалить</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </main>
    <aside>
      <h2>Сводка</h2>
      <p>Всего записей: <?= count($posts) ?>.</p>
    </aside>
  </div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
