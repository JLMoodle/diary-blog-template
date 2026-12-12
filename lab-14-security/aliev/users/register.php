<?php
/**
 * users/register.php — регистрация (лаба 14).
 * Пароль хранится только как хэш password_hash() (bcrypt), открытым текстом — никогда.
 */

require dirname(__DIR__) . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$errors = [];
$old = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old['username'] = trim((string) ($_POST['username'] ?? ''));
    $old['email']    = trim((string) ($_POST['email'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $confirm         = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($old['username']) < 3 || mb_strlen($old['username']) > 50
        || !preg_match('/^[\p{L}\p{N}_.-]+$/u', $old['username'])) {
        $errors['username'] = 'Имя: 3–50 символов, только буквы, цифры, «_», «.» и «-»';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) {
        $errors['email'] = 'Введите корректный e-mail';
    }
    if (mb_strlen($password) < 8) {
        $errors['password'] = 'Пароль — минимум 8 символов';
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'Пароли не совпадают';
    }

    if (count($errors) === 0) {
        $check = db()->prepare('SELECT 1 FROM users WHERE email = ? OR username = ?');
        $check->execute([$old['email'], $old['username']]);
        if ($check->fetchColumn() !== false) {
            $errors['username'] = 'Такой e-mail или имя уже заняты';
        }
    }

    if (count($errors) === 0) {
        try {
            $stmt = db()->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$old['username'], $old['email'], password_hash($password, PASSWORD_DEFAULT)]);

            flash('Регистрация прошла успешно. Теперь войдите.');
            header('Location: login.php');
            exit;
        } catch (PDOException $exception) {
            // 23000 — нарушение UNIQUE (гонка двух регистраций); остальное — настоящая ошибка
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $errors['username'] = 'Такой e-mail или имя уже заняты';
        }
    }
}

$pageTitle = 'Регистрация';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="layout">
  <section>
    <h2>Регистрация</h2>

    <form action="" method="post" novalidate>
      <?= csrf_field() ?>

      <div class="frm-row">
        <label for="username">Имя пользователя</label>
        <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" autocomplete="username">
        <?php if (isset($errors['username'])): ?><p class="error"><?= e($errors['username']) ?></p><?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email">
        <?php if (isset($errors['email'])): ?><p class="error"><?= e($errors['email']) ?></p><?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="password">Пароль (минимум 8 символов)</label>
        <input type="password" id="password" name="password" autocomplete="new-password">
        <?php if (isset($errors['password'])): ?><p class="error"><?= e($errors['password']) ?></p><?php endif; ?>
      </div>

      <div class="frm-row">
        <label for="password_confirm">Повторите пароль</label>
        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password">
        <?php if (isset($errors['password_confirm'])): ?><p class="error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
      </div>

      <button type="submit">Зарегистрироваться</button>
    </form>
  </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
