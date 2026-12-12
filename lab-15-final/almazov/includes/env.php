<?php
/**
 * includes/env.php — загрузка переменных окружения из файла .env (без библиотек).
 * Уже заданные в окружении значения НЕ перезаписываются: настройки сервера главнее файла.
 */
$envFile = dirname(__DIR__) . '/.env';

if (is_readable($envFile)) {
    foreach (parse_ini_file($envFile, false, INI_SCANNER_RAW) ?: [] as $key => $value) {
        if (getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}
