<?php
require __DIR__ . '/../includes/functions.php';

$errors = [];
$old = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Защита от CSRF
    if (!verify_csrf()) {
        http_response_code(403);
        die('CSRF-проверка не пройдена.');
    }

    $old['username'] = trim($_POST['username'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (mb_strlen($old['username']) < 3) $errors['username'] = 'Минимум 3 символа.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Некорректный email.';
    if (mb_strlen($password) < 8) $errors['password'] = 'Пароль должен быть не менее 8 символов.';
    if ($password !== $passwordConfirm) $errors['password_confirm'] = 'Пароли не совпадают.';

    // Проверка на существующего пользователя
    if (empty($errors)) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
        $stmt->execute([$old['email'], $old['username']]);
        if ($stmt->fetch()) {
            $errors['general'] = 'Пользователь с таким email или именем уже существует.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = db()->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$old['username'], $old['email'], $hash, 'author']);
        
        header('Location: login.php');
        exit;
    }
}

$pageTitle = 'Регистрация';
require __DIR__ . '/../includes/header.php';
?>

<div class="layout">
  <main>
    <section>
      <h2>Регистрация</h2>
      <?php if (isset($errors['general'])): ?>
        <p style="color: red;"><?= e($errors['general']) ?></p>
      <?php endif; ?>
      
      <form action="register.php" method="post" novalidate>
        <?php csrf_field(); ?>
        
        <div class="form-group">
          <label>Имя пользователя:</label>
          <input type="text" name="username" value="<?= e($old['username']) ?>">
          <?php if(isset($errors['username'])): ?><p class="error visible"><?= e($errors['username']) ?></p><?php endif; ?>
        </div>

        <div class="form-group">
          <label>Email:</label>
          <input type="email" name="email" value="<?= e($old['email']) ?>">
          <?php if(isset($errors['email'])): ?><p class="error visible"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>

        <div class="form-group">
          <label>Пароль (мин. 8 символов):</label>
          <input type="password" name="password">
          <?php if(isset($errors['password'])): ?><p class="error visible"><?= e($errors['password']) ?></p><?php endif; ?>
        </div>

        <div class="form-group">
          <label>Повторите пароль:</label>
          <input type="password" name="password_confirm">
          <?php if(isset($errors['password_confirm'])): ?><p class="error visible"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
        </div>

        <button type="submit">Зарегистрироваться</button>
      </form>
    </section>
  </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>