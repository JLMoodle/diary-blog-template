<?php
/**
 * users/register.php — регистрация (лаба 14).
 * Пароль хранится ТОЛЬКО как password_hash(); форма защищена CSRF-токеном.
 */

require dirname(__DIR__) . '/includes/functions.php';

$errors = [];
$old    = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old['username'] = trim($_POST['username'] ?? '');
    $old['email']    = trim($_POST['email'] ?? '');
    $password        = $_POST['password'] ?? '';
    $confirm         = $_POST['password_confirm'] ?? '';

    if (mb_strlen($old['username']) < 3 || mb_strlen($old['username']) > 50) {
        $errors['username'] = 'Логин — от 3 до 50 символов';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Некорректный e-mail';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Пароль — минимум 8 символов';
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = 'Пароли не совпадают';
    }

    // Логин и e-mail уникальны (UNIQUE в БД) — проверяем до вставки, чтобы показать понятную ошибку.
    if (!isset($errors['email']) && findUserByEmail($old['email']) !== null) {
        $errors['email'] = 'Этот e-mail уже зарегистрирован';
    }
    if (!isset($errors['username'])) {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE username = ?');
        $stmt->execute([$old['username']]);
        if ($stmt->fetchColumn()) {
            $errors['username'] = 'Этот логин уже занят';
        }
    }

    if (count($errors) === 0) {
        $hash = password_hash($password, PASSWORD_DEFAULT);   // bcrypt ($2y$), соль внутри хэша

        $stmt = db()->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([$old['username'], $old['email'], $hash]);

        setFlash('Аккаунт создан. Теперь можно войти.');
        header('Location: login.php');
        exit;
    }
}

$pageTitle  = 'Регистрация';
$activePage = 'register';
require dirname(__DIR__) . '/includes/header.php';
?>
  <div class="layout layout-single">
    <main>
      <section class="card">
        <h2>Регистрация</h2>

        <form action="" method="post" novalidate data-validate>
          <?= csrf_field() ?>

          <div class="frm-row">
            <label for="username">Логин</label>
            <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" autocomplete="username" required minlength="3" maxlength="50" data-msg="Логин — от 3 до 50 символов">
            <?php if (isset($errors['username'])): ?><p class="error"><?= e($errors['username']) ?></p><?php endif; ?>
          </div>

          <div class="frm-row">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required data-msg="Введите корректный e-mail">
            <?php if (isset($errors['email'])): ?><p class="error"><?= e($errors['email']) ?></p><?php endif; ?>
          </div>

          <div class="frm-row">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" autocomplete="new-password" required minlength="8" data-msg="Пароль — минимум 8 символов">
            <?php if (isset($errors['password'])): ?><p class="error"><?= e($errors['password']) ?></p><?php endif; ?>
          </div>

          <div class="frm-row">
            <label for="password_confirm">Пароль ещё раз</label>
            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required data-match="#password" data-msg="Пароли не совпадают">
            <?php if (isset($errors['password_confirm'])): ?><p class="error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
          </div>

          <div class="form-buttons">
            <button type="submit">Зарегистрироваться</button>
            <a class="btn-link" href="login.php">Уже есть аккаунт</a>
          </div>
        </form>
      </section>
    </main>
  </div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
