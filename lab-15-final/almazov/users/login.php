<?php
/**
 * users/login.php — вход: поиск по email (prepared) + password_verify().
 * Об ошибке сообщаем одинаково («Неверный email или пароль»), не выдавая, что именно не подошло.
 */
require __DIR__ . '/../includes/functions.php';
require_csrf();

if (currentUser() !== null) {
    redirect('index.php');
}

/** Хеш-«пустышка»: проверяем пароль и для несуществующего email, чтобы время ответа не выдавало, есть ли такой пользователь. */
const DUMMY_HASH = '$2y$10$r/b2YyzVkX7EMBeq7Uruf.BI4oSM7/7SEbtXrIffYs05JTDGs/ayW';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = mb_strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    $valid = password_verify($password, $row['password_hash'] ?? DUMMY_HASH) && $row !== false;

    if ($valid) {
        session_regenerate_id(true);                 // новый id сессии после входа — против фиксации сессии
        $_SESSION['user_id'] = (int) $row['id'];

        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
        }
        redirect('index.php');
    }

    $error = 'Неверный email или пароль.';
}

$pageTitle = 'Вход';
$active    = 'login';
require __DIR__ . '/../includes/header.php';
?>
  <main class="auth-card">
    <h2>Вход</h2>

    <?php if (isset($_GET['registered'])): ?>
      <p class="flash ok" role="status">Аккаунт создан. Теперь можно войти.</p>
    <?php elseif (isset($_GET['need'])): ?>
      <p class="flash err" role="alert">Для этого действия нужно войти.</p>
    <?php elseif (isset($_GET['bye'])): ?>
      <p class="flash ok" role="status">Вы вышли из аккаунта.</p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <p class="flash err" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form action="" method="post" novalidate>
      <?php csrf_field(); ?>
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email">
      </div>
      <div class="field">
        <label for="password">Пароль</label>
        <input type="password" id="password" name="password" autocomplete="current-password">
      </div>
      <button type="submit">Войти</button>
    </form>
    <p class="meta">Нет аккаунта? <a href="<?= e(url('users/register.php')) ?>">Зарегистрироваться</a></p>
  </main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
