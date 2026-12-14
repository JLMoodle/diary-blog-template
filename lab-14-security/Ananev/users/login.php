<?php
require __DIR__ . '/../includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        die('CSRF-проверка не пройдена.');
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Заполните все поля.';
    } else {
        $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            header('Location: ../index.php');
            exit;
        } else {
            $error = 'Неверный логин или пароль.';
        }
    }
}

$pageTitle = 'Вход';
require __DIR__ . '/../includes/header.php';
?>

<div class="layout">
  <main>
    <section>
      <h2>Вход</h2>
      <?php if ($error): ?><p style="color: red;"><?= e($error) ?></p><?php endif; ?>
      
      <form action="login.php" method="post" novalidate>
        <?php csrf_field(); ?>
        
        <div class="form-group">
          <label>Email:</label>
          <input type="email" name="email" required>
        </div>

        <div class="form-group">
          <label>Пароль:</label>
          <input type="password" name="password" required>
        </div>

        <button type="submit">Войти</button>
      </form>
    </section>
  </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>