<?php
require __DIR__ . '/../includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        echo 'CSRF-проверка не пройдена.';
        exit;
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        header('Location: ../index.php');
        exit;
    } else {
        $error = 'Неверный логин или пароль';
    }
}

$pageTitle = 'Вход';
require __DIR__ . '/../includes/header.php';
?>
<main class="layout">
    <h2>Вход</h2>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <form action="" method="post">
        <?= csrf_field() ?>
        <div class="frm-row">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
        </div>
        <div class="frm-row">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit">Войти</button>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>