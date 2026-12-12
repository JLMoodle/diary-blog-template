
<?php

require_once __DIR__ . '/../includes/functions.php';

require_csrf();

$pageTitle = 'Вход';
$basePath = '../';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = formValue($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Поиск пользователя
    $stmt = db()->prepare(
        'SELECT id, username, password_hash
         FROM users
         WHERE email = ?'
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();

    // Проверка пароля
    if ($user && is_string($password) &&
        password_verify($password, $user['password_hash'])) {

        // Обновляем идентификатор сессии
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];

        // Создаём новый CSRF-токен
        unset($_SESSION['csrf_token']);

        header('Location: ../index.php', true, 303);
        exit;

    } else {

        $error = 'Неверный логин или пароль.';
    }
}

require __DIR__ . '/../includes/header.php';
?>

<main class="auth-page">

    <div class="auth-card">

        <h2>Вход в аккаунт</h2>

        <p class="auth-description">
            Добро пожаловать в наш блог!
        </p>

        <?php if ($error !== ''): ?>

            <p class="auth-error">
                <?= e($error) ?>
            </p>

        <?php endif; ?>

        <form method="post" class="auth-form">

            <?php csrf_field(); ?>

            <label for="email">Электронная почта</label>

            <input type="email"
                   id="email"
                   name="email"
                   value="<?= e($email) ?>"
                   autocomplete="username"
                   required>

            <label for="password">Пароль</label>

            <input type="password"
                   id="password"
                   name="password"
                   autocomplete="current-password"
                   required>

            <button type="submit">
                Войти
            </button>

        </form>

        <p class="auth-bottom">
            Нет аккаунта?
            <a href="register.php">Зарегистрироваться</a>
        </p>

    </div>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
