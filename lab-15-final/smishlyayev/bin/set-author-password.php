<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/password.php';
$password = rtrim((string)fgets(STDIN), "\r\n");
if (!validPassword($password)) {
    fwrite(STDERR, "Нужно от 8 символов до 72 байт.\n");
    exit(1);
}
$stmt = db()->prepare('UPDATE users SET password_hash=? WHERE username=?');
$stmt->execute([password_hash($password, PASSWORD_DEFAULT), 'smishlyayev']);
if ($stmt->rowCount() !== 1) {
    fwrite(STDERR, "Сначала импортируйте database/schema.sql.\n");
    exit(1);
}
echo "Пароль автора установлен.\n";
