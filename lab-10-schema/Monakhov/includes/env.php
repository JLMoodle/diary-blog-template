<?php
/**
 * includes/env.php — простая загрузка переменных из .env (без библиотек).
 *
 * Перед работой скопируйте .env.example в .env и впишите свои доступы к БД.
 * Файл .env в .gitignore и никогда не попадает в репозиторий.
 * Парсер читает файл построчно: понимает комментарии (#), кавычки и
 * CRLF-окончания строк (файлы, созданные в Windows).
 */
function loadEnv(string $file): void
{
    if (!is_readable($file)) {
        return;
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);                       // trim убирает и "\r" от CRLF
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
            $value = substr($value, 1, -1);
        }
        putenv("$key=$value");
        $_ENV[$key] = $value;
    }
}

loadEnv(__DIR__ . '/../.env');
