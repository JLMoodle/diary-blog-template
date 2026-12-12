<?php
/**
 * users/login.php — вход (лаба 14).
 * Пароль сверяется password_verify() с хэшем из БД. При неудаче — ОДНА общая ошибка,
 * чтобы не выдавать, существует ли такой e-mail.
 */

require dirname(__DIR__) . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = null;
$old = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old['email'] = trim((string) ($_POST['email'] ?? ''));
    $password     = (string) ($_POST['password'] ?? '');

    $user = findUserByEmail($old['email']);

    // Если пользователя нет, всё равно считаем хэш: время ответа не выдаёт, есть ли такой e-mail
    $hash = $user['password_hash'] ?? password_hash('dummy-password', PASSWORD_DEFAULT);

    if (password_verify($password, $hash) && $user !== null) {
        session_regenerate_id(true); // защита от фиксации сессии
        $_SESSION['user_id'] = (int) $user['id'];
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }

    $error = 'Неверный логин или пароль';
}

$notice = flash();
$pageTitle = 'Вход';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <h2>Вход</h2>

    <?php if ($notice !== null): ?>
      <p class="flash flash-success"><?= e($notice) ?></p>
    <?php endif; ?>

    <?php if ($error !== null): ?>
      <p class="flash flash-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form action="" method="post" novalidate>
      <?= csrf_field() ?>

      <div class="frm-row">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email">
      </div>

      <div class="frm-row">
        <label for="password">Пароль</label>
        <input type="password" id="password" name="password" autocomplete="current-password">
      </div>

      <button type="submit">Войти</button>
    </form>
    <p>Нет аккаунта? <a href="register.php">Регистрация</a></p>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
