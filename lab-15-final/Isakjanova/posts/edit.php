<?php
require dirname(__DIR__) . '/includes/functions.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);

$pageTitle = 'Редактирование';
$errors = [];
$old = ['title' => '', 'content' => ''];

$post = getPost($id);

if ($post === null) {
    http_response_code(404);
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><h2>Запись не найдена</h2></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}
// Пользователь может редактировать только собственную запись.
if ((int) $post['user_id'] !== currentUserId()) {
    http_response_code(403);
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main class="layout"><h2>Нет доступа к этой записи</h2></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}
// Проверка CSRF до обработки POST.
require_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title'] = trim($_POST['title'] ?? '');
    $old['content'] = trim($_POST['content'] ?? '');

    if (mb_strlen($old['title']) < 3) {
        $errors['title'] = 'Заголовок — минимум 3 символа';
    }

    if (mb_strlen($old['content']) < 20) {
        $errors['content'] = 'Текст — минимум 20 символов';
    }

    if (count($errors) === 0) {
        $stmt = db()->prepare(
            'UPDATE posts SET title = ?, content = ? WHERE id = ?'
        );

        $stmt->execute([$old['title'], $old['content'], $id]);

        header('Location: view.php?id=' . $id);
        exit;
    }
} else {
    $old['title'] = $post['title'];
    $old['content'] = $post['content'];
}

require dirname(__DIR__) . '/includes/header.php';
?>

<main class="layout">
  <section>
    <h2>Редактирование записи</h2>

    <form action="" method="post" novalidate>
      <?= csrf_field() ?>

      <div class="frm-row">
        <label for="title">Заголовок</label>
        <input type="text" id="title" name="title"
               value="<?= e($old['title']) ?>">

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
