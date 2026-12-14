<?php
require dirname(__DIR__) . '/includes/functions.php';

$userId = requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $userId = require_auth_csrf();
}

$id   = (int) ($_GET['id'] ?? 0);
$post = getPost($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Запись не найдена';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><h2>Запись не найдена</h2></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

if (!isPostOwner($post, $userId)) {
    http_response_code(403);
    $pageTitle = 'Доступ запрещён';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><section><h2>Доступ запрещён</h2><p>Редактировать можно только свои записи.</p></section></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$errors = [];
$old = [
    'title'   => (string) $post['title'],
    'content' => (string) $post['content'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title']   = trim((string) ($_POST['title'] ?? ''));
    $old['content'] = trim((string) ($_POST['content'] ?? ''));

    if (mb_strlen($old['title']) < 3) {
        $errors['title'] = 'Заголовок — минимум 3 символа';
    }
    if (mb_strlen($old['content']) < 20) {
        $errors['content'] = 'Текст — минимум 20 символов';
    }

    if (count($errors) === 0) {
        $stmt = db()->prepare('UPDATE posts SET title = ?, content = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$old['title'], $old['content'], $id, $userId]);

        header('Location: view.php?id=' . $id);
        exit;
    }
}

$pageTitle = 'Редактирование';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <h2>Редактирование записи</h2>

    <form action="" method="post" novalidate>
      <?= csrf_field() ?>

      <div class="frm-row">
        <label for="title">Заголовок</label>
        <input type="text" id="title" name="title" value="<?= e($old['title']) ?>">
        <?php if (isset($errors['title'])): ?>
          <p class="error"><?= e($errors['title']) ?></p>
        <?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="content">Текст записи</label>
        <textarea id="content" name="content" rows="8"><?= e($old['content']) ?></textarea>
        <?php if (isset($errors['content'])): ?>
          <p class="error"><?= e($errors['content']) ?></p>
        <?php endif; ?>
      </div>

      <button type="submit">Сохранить</button>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>