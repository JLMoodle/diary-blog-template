<?php
/**
 * posts/delete.php — DELETE (лаба 11).
 * GET ?id=N  — только страница подтверждения (ничего не удаляет!).
 * POST id=N  — настоящее удаление, затем редирект на список (PRG).
 * Удаление не ссылкой: GET может «дёрнуть» префетч, поисковик или кнопка «назад».
 */

require dirname(__DIR__) . '/includes/functions.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id   = (int) ($_POST['id'] ?? 0);
    $post = getPost($id);
    if ($post === null) {
        notFound();
    }
    if (!canModify($post['user_id'] === null ? null : (int) $post['user_id'])) {
        http_response_code(403);
        exit('Чужую запись удалять нельзя.');
    }
    deletePost($id);
    setFlash('Запись «' . $post['title'] . '» удалена.');
    header('Location: index.php');
    exit;
}

$id   = (int) ($_GET['id'] ?? 0);
$post = getPost($id);
if ($post === null) {
    notFound();
}

$pageTitle  = 'Удаление записи';
$activePage = 'posts';
require dirname(__DIR__) . '/includes/header.php';
?>
  <div class="layout layout-single">
    <main>
      <section class="card">
        <h2>Удалить запись?</h2>
        <p>Запись «<?= e($post['title']) ?>» будет удалена безвозвратно вместе с комментариями. Точно удалить?</p>
        <form action="delete.php" method="post" class="form-buttons">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
          <button type="submit" class="btn-danger">Да, удалить</button>
          <a class="btn-link" href="view.php?id=<?= (int) $post['id'] ?>">Отмена</a>
        </form>
      </section>
    </main>
  </div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
