<?php
/**
 * posts/edit.php — редактирование записи.
 * Проверка прав и обработка POST выполняются до вывода HTML.
 */

require dirname(__DIR__) . '/includes/functions.php';

require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(404);
    exit('Запись не найдена.');
}

$post = getPost($id);

if ($post === null) {
    http_response_code(404);
    exit('Запись не найдена.');
}

// Редактировать запись может только её автор или администратор.
if (!canManagePost($post)) {
    http_response_code(403);
    exit('Недостаточно прав для редактирования этой записи.');
}

$errors = [];
$old = [
    'title' => $post['title'],
    'content' => $post['content']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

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

        $stmt->execute([
            $old['title'],
            $old['content'],
            $id
        ]);

        header('Location: view.php?id=' . $id, true, 303);
        exit;
    }
}

// HTML подключается только после обработки POST.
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
        <input
          type="text"
          id="title"
          name="title"
          value="<?= e($old['title']) ?>"
        >
        <?php if (isset($errors['title'])): ?>
          <p class="error"><?= e($errors['title']) ?></p>
        <?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="content">Текст записи</label>
        <textarea
          id="content"
          name="content"
          rows="8"
        ><?= e($old['content']) ?></textarea>
        <?php if (isset($errors['content'])): ?>
          <p class="error"><?= e($errors['content']) ?></p>
        <?php endif; ?>
      </div>

      <button type="submit">Сохранить</button>
    </form>
  </section>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>