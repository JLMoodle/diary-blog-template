#!/usr/bin/env bash
# Демонстрация защиты (лаба 14): запускает на локальном сайте типичные «атаки» через curl.
# Запуск: bash database/attack_demo.sh   (сервер: php -S localhost:8000 -t .)
# На Windows те же проверки делаются руками в браузере (см. README).
BASE=${BASE:-http://localhost:8000}
JAR=$(mktemp)
N=$RANDOM
USER_NAME="demo$N"; MAIL="demo$N@example.com"; PASS='Demo-pass-123'   # тестовые данные

token() { curl -s -c "$JAR" -b "$JAR" "$BASE/$1" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//; s/"$//'; }
code()  { curl -s -o /dev/null -w "HTTP %{http_code}" -c "$JAR" -b "$JAR" "$@"; echo; }

echo "1. Регистрация БЕЗ токена:";         code -X POST --data-urlencode "username=$USER_NAME" --data-urlencode "email=$MAIL" --data-urlencode "password=$PASS" --data-urlencode "password_confirm=$PASS" "$BASE/users/register.php"
echo "2. Регистрация с НЕВЕРНЫМ токеном:"; code -X POST -d "csrf_token=wrong" --data-urlencode "username=$USER_NAME" --data-urlencode "email=$MAIL" --data-urlencode "password=$PASS" --data-urlencode "password_confirm=$PASS" "$BASE/users/register.php"
T=$(token users/register.php)
echo "3. Регистрация с верным токеном:";   code -X POST -d "csrf_token=$T" --data-urlencode "username=$USER_NAME" --data-urlencode "email=$MAIL" --data-urlencode "password=$PASS" --data-urlencode "password_confirm=$PASS" "$BASE/users/register.php"
T=$(token users/login.php)
echo "4. Вход с неверным паролем:";        curl -s -c "$JAR" -b "$JAR" -d "csrf_token=$T" --data-urlencode "email=$MAIL" --data-urlencode "password=wrong-pass" "$BASE/users/login.php" | grep -o 'Неверный логин или пароль'
echo "5. SQL-инъекция в поле e-mail:";     curl -s -c "$JAR" -b "$JAR" -d "csrf_token=$T" --data-urlencode "email=' OR 1=1 --" --data-urlencode "password=x" "$BASE/users/login.php" | grep -o 'Неверный логин или пароль'
echo "6. Вход с верным паролем:";          code -X POST -d "csrf_token=$T" --data-urlencode "email=$MAIL" --data-urlencode "password=$PASS" "$BASE/users/login.php"
T=$(token posts/add.php)
echo "7. Новая запись с неверным токеном:"; code -X POST -d "csrf_token=wrong&title=Test&category=tech&status=published" --data-urlencode "content=Текст записи достаточно длинный для проверки." "$BASE/posts/add.php"
echo "8. XSS-запись с верным токеном:";    code -X POST -d "csrf_token=$T&category=tech&status=published" --data-urlencode "title=<script>alert(1)</script> XSS" --data-urlencode "content=Проверка экранирования: <img src=x onerror=alert(2)> должен быть виден как текст." "$BASE/posts/add.php"
echo "9. Поиск «' OR 1=1 --» (найдено записей):"; curl -s -G "$BASE/api/posts.php" --data-urlencode "q=' OR 1=1 --" | grep -o '"total":[0-9]*'
rm -f "$JAR"
