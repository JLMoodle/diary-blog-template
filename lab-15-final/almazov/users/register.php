<?php
/**
 * users/register.php — регистрация. Пароль хранится только как password_hash() (bcrypt).
 */
require __DIR__ . '/../includes/functions.php';
require_csrf();

if (currentUser() !== null) {
    redirect('index.php');
}

$errors = [];
$old    = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $str = fn (string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';

    $old      = ['username' => trim($str('username')), 'email' => mb_strtolower(trim($str('email')))];
    $password = $str('password');
    $confirm  = $str('password_confirm');

    if (mb_strlen($old['username']) < 3 || mb_strlen($old['username']) > 50 || !preg_match('/^[\p{L}\p{N}_.-]+$/u', $old['username'])) {
        $errors['username'] = 'Имя: 3–50 символов, только буквы, цифры, «_», «.», «-».';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 190) {
        $errors['email'] = 'Введите корректный email.';
    }
    if (mb_strlen($password) < 8) {
        $errors['password'] = 'Пароль: минимум 8 символов.';
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'Пароли не совпадают.';
    }

    if ($errors === []) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = db()->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$old['username'], $old['email'], $hash]);
            redirect('users/login.php?registered=1');
        } catch (PDOException $exception) {
            // 23000 — нарушение UNIQUE (имя или email заняты). Проверку на гонку делает сама БД.
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $errors['username'] = 'Такое имя или email уже зарегистрированы.';
        }
    }
}

$pageTitle = 'Регистрация';
$active    = 'register';
require __DIR__ . '/../includes/header.php';
?>
  <main class="auth-card">
    <h2>Регистрация</h2>

    <?php if ($errors): ?>
      <ul class="errors" role="alert">
        <?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <form action="" method="post" novalidate>
      <?php csrf_field(); ?>
      <div class="field">
        <label for="username">Имя пользователя</label>
        <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" autocomplete="username" class="<?= isset($errors['username']) ? 'error' : '' ?>">
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" class="<?= isset($errors['email']) ? 'error' : '' ?>">
      </div>
      <div class="field">
        <label for="password">Пароль (от 8 символов)</label>
        <input type="password" id="password" name="password" autocomplete="new-password" class="<?= isset($errors['password']) ? 'error' : '' ?>">
      </div>
      <div class="field">
        <label for="password_confirm">Повторите пароль</label>
        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" class="<?= isset($errors['password_confirm']) ? 'error' : '' ?>">
      </div>
      <button type="submit">Зарегистрироваться</button>
    </form>
    <p class="meta">Уже есть аккаунт? <a href="<?= e(url('users/login.php')) ?>">Войти</a></p>
  </main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
