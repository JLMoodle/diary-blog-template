<?php
/**
 * users/login.php — вход (лаба 14).
 * Пароль сверяется через password_verify(); при любой неудаче — ОДНА общая ошибка,
 * чтобы не выдавать, существует ли такой e-mail.
 */

require dirname(__DIR__) . '/includes/functions.php';

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = findUserByEmail($email);

    // Даже если пользователя нет, проверяем пароль против «пустышки»: время ответа не выдаёт, есть ли e-mail.
    $hash = $user['password_hash'] ?? '$2y$12$rfRzv//BPsZrBbiMif7fxe8/crAp7d/9chpTxxC.7zbd6YFNA1u/K';
    if (password_verify($password, $hash) && $user !== null) {
        session_regenerate_id(true);          // новый id сессии после входа: защита от фиксации сессии
        $_SESSION['user_id']  = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
        setFlash('Добро пожаловать, ' . $user['username'] . '!');
        header('Location: /index.php');
        exit;
    }

    $error = 'Неверный логин или пароль';
}

$pageTitle  = 'Вход';
$activePage = 'login';
require dirname(__DIR__) . '/includes/header.php';
?>
  <div class="layout layout-single">
    <main>
      <section class="card">
        <h2>Вход</h2>

        <?php if ($error !== null): ?>
          <p class="status is-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <form action="" method="post" novalidate data-validate>
          <?= csrf_field() ?>

          <div class="frm-row">
            <label for="email">E-mail</label>
            <input type="text" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" required data-msg="Введите e-mail">
          </div>

          <div class="frm-row">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required data-msg="Введите пароль">
          </div>

          <div class="form-buttons">
            <button type="submit">Войти</button>
            <a class="btn-link" href="register.php">Регистрация</a>
          </div>
        </form>
      </section>
    </main>
  </div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
