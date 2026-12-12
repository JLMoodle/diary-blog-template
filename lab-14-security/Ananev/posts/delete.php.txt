<?php
require __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    die('Запись не найдена');
}

// Обработка POST (удаление)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF-защита
    if (!verify_csrf()) {
        http_response_code(403);
        die('CSRF-проверка не пройдена.');
    }

    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    
    header('Location: ../index.php');
    exit;
}

$pageTitle = 'Удалить запись';
require __DIR__ . '/../includes/header.php';
?>

<div class="layout">
  <main>
    <section>
      <h2>Удалить запись?</h2>
      <p>Вы уверены, что хотите удалить запись <strong>«<?= e($post['title']) ?>»</strong>? Это действие необратимо.</p>
      
      <!-- Форма удаления с CSRF-токеном -->
      <form action="delete.php?id=<?= $id ?>" method="post" style="margin-top: 20px;">
        <?php csrf_field(); ?> <!-- СКРЫТЫЙ ТОКЕН CSRF -->
        
        <button type="submit" class="read-more" style="background-color: #e53e3e; border: none; cursor: pointer; font-size: 1rem;">Да, удалить</button>
        <a href="view.php?id=<?= $id ?>" class="read-more" style="background-color: #4a5568; margin-left: 10px;">Отмена</a>
      </form>
    </section>
  </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>