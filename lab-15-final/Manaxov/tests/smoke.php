<?php
/**
 * tests/smoke.php — быстрый тест работающего сайта (лаба 15), без зависимостей.
 * Запуск (сервер уже работает):  php tests/smoke.php [http://localhost:8000]
 * Работает одинаково на macOS, Linux и Windows (только PHP-потоки, без curl/shell).
 */

$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');

function request(string $method, string $url, array $form = [], ?string $cookie = null): array
{
    $headers = "Content-Type: application/x-www-form-urlencoded\r\n" . ($cookie ? "Cookie: $cookie\r\n" : '');
    $ctx = stream_context_create(['http' => [
        'method' => $method, 'header' => $headers, 'content' => http_build_query($form),
        'ignore_errors' => true, 'follow_location' => 0,
    ]]);
    $body = @file_get_contents($url, false, $ctx);
    $code = 0;
    $setCookie = null;
    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('#^HTTP/\S+ (\d{3})#', $line, $m)) { $code = (int) $m[1]; }
        if (stripos($line, 'Set-Cookie:') === 0) { $setCookie = trim(explode(';', substr($line, 11))[0]); }
    }
    return [$code, (string) $body, $setCookie];
}

$failed = 0;
function check(string $name, bool $ok): void
{
    global $failed;
    echo ($ok ? '[ OK ] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$ok) { $failed++; }
}

[$code, $body, $cookie] = request('GET', "$base/index.php");
check('главная отвечает 200', $code === 200);
check('на главной есть записи из БД', substr_count($body, '<article class="post"') >= 1);
check('пагинация присутствует', str_contains($body, 'class="pagination"'));

[$code] = request('GET', "$base/index.php?page=2");
check('страница 2 пагинации (200)', $code === 200);

[$code, $body] = request('GET', "$base/index.php?category=chess");
check('фильтр по категории работает', $code === 200 && str_contains($body, 'в категории'));

[$code, $body] = request('GET', "$base/api/posts.php?q=" . urlencode("' OR 1=1 --"));
check("поиск «' OR 1=1 --» ничего не находит", $code === 200 && str_contains($body, '"total":0'));

[$code] = request('GET', "$base/posts/view.php?id=999999");
check('несуществующая запись даёт 404', $code === 404);

[$code] = request('GET', "$base/posts/add.php");
check('гость не открывает форму добавления (редирект)', $code === 302);

[$code] = request('POST', "$base/users/login.php", ['email' => 'a@b.c', 'password' => 'x']);
check('POST входа без CSRF-токена даёт 403', $code === 403);

[$code, $body] = request('GET', "$base/users/login.php", [], $cookie);
preg_match('/name="csrf_token" value="([0-9a-f]+)"/', $body, $m);
[$code, $body] = request('POST', "$base/users/login.php", ['csrf_token' => $m[1] ?? '', 'email' => "' OR 1=1 --", 'password' => 'x'], $cookie);
check('вход с SQL-инъекцией отклонён общей ошибкой', $code === 200 && str_contains($body, 'Неверный логин или пароль'));

[$code] = request('GET', "$base/users/logout.php");
check('выход через GET запрещён (405)', $code === 405);

[$code, $body] = request('GET', "$base/.env");
check('файл .env не отдаётся как статика', !str_contains($body, 'DB_PASS='));

// ---------- Черновики (MAN-01): гость не видит, владелец и админ видят ----------
// Используются демо-аккаунты из database/schema.sql (пароль diary2026).
function login(string $base, string $email, string $password): ?string
{
    [, $body, $cookie] = request('GET', "$base/users/login.php");
    preg_match('/name="csrf_token" value="([0-9a-f]+)"/', $body, $m);
    [$code, , $newCookie] = request('POST', "$base/users/login.php",
        ['csrf_token' => $m[1] ?? '', 'email' => $email, 'password' => $password], $cookie);
    return $code === 302 ? ($newCookie ?? $cookie) : null;
}
function csrfFrom(string $body): string
{
    preg_match('/name="csrf_token" value="([0-9a-f]+)"/', $body, $m);
    return $m[1] ?? '';
}

$draftTitle = 'Черновик smoke-теста ' . bin2hex(random_bytes(3));
$owner = login($base, 'guest@example.com', 'diary2026');
check('вход автора (guest@example.com)', $owner !== null);
if ($owner !== null) {
    [, $body] = request('GET', "$base/posts/add.php", [], $owner);
    [$code] = request('POST', "$base/posts/add.php", [
        'csrf_token' => csrfFrom($body), 'title' => $draftTitle, 'category' => 'study',
        'status' => 'draft', 'content' => 'Текст черновика, который не должен видеть гость.',
    ], $owner);
    check('автор создаёт черновик (302)', $code === 302);

    [, $list] = request('GET', "$base/posts/index.php", [], $owner);
    preg_match('/view\.php\?id=(\d+)">' . preg_quote($draftTitle, '/') . '/u', $list, $m);
    $draftId = (int) ($m[1] ?? 0);
    check('владелец видит свой черновик в списке', $draftId > 0);

    [$code, $body] = request('GET', "$base/posts/view.php?id=$draftId", [], $owner);
    check('владелец открывает свой черновик (200)', $code === 200 && str_contains($body, $draftTitle));

    [, $guestList] = request('GET', "$base/posts/index.php");
    check('гость не видит черновик в списке', !str_contains($guestList, $draftTitle));

    [$code, $body] = request('GET', "$base/posts/view.php?id=$draftId");
    check('гость получает 404 по прямой ссылке на черновик', $code === 404 && !str_contains($body, $draftTitle));

    $admin = login($base, 'valentin@example.com', 'diary2026');
    [$code] = request('GET', "$base/posts/view.php?id=$draftId", [], $admin);
    check('администратор открывает черновик (200)', $admin !== null && $code === 200);

    [, $body] = request('GET', "$base/posts/delete.php?id=$draftId", [], $owner);
    [$code] = request('POST', "$base/posts/delete.php", ['csrf_token' => csrfFrom($body), 'id' => $draftId], $owner);
    check('тестовый черновик удалён (302)', $code === 302);
}

echo PHP_EOL . ($failed === 0 ? 'Все проверки пройдены.' : "Провалено проверок: $failed") . PHP_EOL;
exit($failed === 0 ? 0 : 1);
