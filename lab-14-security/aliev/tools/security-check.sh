#!/usr/bin/env bash
# tools/security-check.sh — проверка атак из лабы 14 против запущенного приложения.
# Запуск:  bash tools/security-check.sh http://localhost:8000
# Нужны: curl, mysql (клиент) с доступом к diary_db — только для проверки хранения пароля.
# Скрипт создаёт временного пользователя и записи, в конце удаляет их.

BASE="${1:-http://localhost:8000}"
JAR="$(mktemp)"; JAR2="$(mktemp)"
RUN="$(date +%s)"
USER1="sec$RUN"; MAIL1="sec$RUN@example.com"; PASS1="StrongPass-$RUN"
PASS_COUNT=0; FAIL_COUNT=0

ok()   { echo "PASS  $1"; PASS_COUNT=$((PASS_COUNT+1)); }
bad()  { echo "FAIL  $1"; FAIL_COUNT=$((FAIL_COUNT+1)); }
check(){ if [ "$2" = "1" ]; then ok "$1"; else bad "$1"; fi; }
token(){ curl -s -c "$1" -b "$1" "$BASE$2" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

# --- 1. Регистрация и вход (CSRF-токен берём со страницы) ---
T=$(token "$JAR" /users/register.php)
curl -s -o /dev/null -b "$JAR" -c "$JAR" --data-urlencode "csrf_token=$T" --data-urlencode "username=$USER1" \
     --data-urlencode "email=$MAIL1" --data-urlencode "password=$PASS1" --data-urlencode "password_confirm=$PASS1" "$BASE/users/register.php"
T=$(token "$JAR" /users/login.php)
LOGIN_CODE=$(code -b "$JAR" -c "$JAR" --data-urlencode "csrf_token=$T" --data-urlencode "email=$MAIL1" --data-urlencode "password=$PASS1" "$BASE/users/login.php")
check "Регистрация и вход работают (302 после входа)" "$([ "$LOGIN_CODE" = 302 ] && echo 1 || echo 0)"

# --- 2. Пароль хранится хэшем ---
if command -v mysql >/dev/null 2>&1; then
  HASH=$(mysql -N diary_db -e "SELECT password_hash FROM users WHERE email='$MAIL1'" 2>/dev/null)
  check "В БД лежит bcrypt-хэш (\$2y\$...), а не пароль" "$([[ "$HASH" == \$2y\$* && "$HASH" != *"$PASS1"* ]] && echo 1 || echo 0)"
fi

# --- 3. Одинаковая ошибка для неверного e-mail и неверного пароля ---
T=$(token "$JAR2" /users/login.php)
E1=$(curl -s -b "$JAR2" -c "$JAR2" --data-urlencode "csrf_token=$T" --data-urlencode "email=nobody$RUN@example.com" --data-urlencode "password=x" "$BASE/users/login.php" | grep -o 'flash-error">[^<]*')
T=$(token "$JAR2" /users/login.php)
E2=$(curl -s -b "$JAR2" -c "$JAR2" --data-urlencode "csrf_token=$T" --data-urlencode "email=$MAIL1" --data-urlencode "password=wrong-password" "$BASE/users/login.php" | grep -o 'flash-error">[^<]*')
check "Ошибка входа общая: «$E1»" "$([ -n "$E1" ] && [ "$E1" = "$E2" ] && echo 1 || echo 0)"

# --- 4. Cookie сессии: HttpOnly и SameSite ---
HDR=$(curl -s -D - -o /dev/null "$BASE/users/login.php" | tr -d '\r' | grep -i '^set-cookie')
check "Cookie сессии: HttpOnly + SameSite=Lax" "$([[ "$HDR" == *HttpOnly* && "$HDR" == *SameSite=Lax* ]] && echo 1 || echo 0)"

# --- 5. Заголовки защиты ---
H=$(curl -s -D - -o /dev/null "$BASE/index.php" | tr -d '\r')
check "Заголовок Content-Security-Policy есть" "$([[ "$H" == *Content-Security-Policy* ]] && echo 1 || echo 0)"
check "Заголовок X-Content-Type-Options: nosniff есть" "$([[ "$H" == *nosniff* ]] && echo 1 || echo 0)"

# --- 6. CSRF: POST без токена и с чужим токеном отклоняется ---
check "POST add.php без токена -> 403" "$([ "$(code -b "$JAR" --data-urlencode 'title=Взлом' --data-urlencode 'content=Текст без токена, достаточно длинный' "$BASE/posts/add.php")" = 403 ] && echo 1 || echo 0)"
check "POST add.php с неверным токеном -> 403" "$([ "$(code -b "$JAR" --data-urlencode 'csrf_token=0000' --data-urlencode 'title=Взлом' --data-urlencode 'content=Текст с неверным токеном, достаточно длинный' "$BASE/posts/add.php")" = 403 ] && echo 1 || echo 0)"
check "POST logout.php без токена -> 403" "$([ "$(code -b "$JAR" -X POST "$BASE/users/logout.php")" = 403 ] && echo 1 || echo 0)"
check "GET logout.php не выходит (405)" "$([ "$(code -b "$JAR" "$BASE/users/logout.php")" = 405 ] && echo 1 || echo 0)"

# --- 7. Доступ: без входа нельзя добавлять ---
check "add.php без входа -> редирект на login (302)" "$([ "$(code "$BASE/posts/add.php")" = 302 ] && echo 1 || echo 0)"

# --- 8. XSS: скрипт в записи выводится как текст ---
PAYLOAD='<script>alert(1)</script><img src=x onerror=alert(2)>'
T=$(token "$JAR" /posts/add.php)
LOC=$(curl -s -D - -o /dev/null -b "$JAR" -c "$JAR" --data-urlencode "csrf_token=$T" --data-urlencode "title=$PAYLOAD" \
      --data-urlencode "content=Проверка XSS: $PAYLOAD и ещё текст для длины" "$BASE/posts/add.php" | tr -d '\r' | grep -i '^location' | sed 's/^[Ll]ocation: //')
VIEW_URL="$LOC"; [[ "$VIEW_URL" != http* ]] && VIEW_URL="$BASE/posts/$LOC"
PAGE=$(curl -s -b "$JAR" "$VIEW_URL")
check "XSS: <script> в записи экранирован (&lt;script&gt;)" "$([[ "$PAGE" == *'&lt;script&gt;alert(1)'* && "$PAGE" != *'<script>alert(1)'* ]] && echo 1 || echo 0)"
HOME_PAGE=$(curl -s -b "$JAR" "$BASE/index.php")
check "XSS: на главной тоже экранирован" "$([[ "$HOME_PAGE" == *'&lt;script&gt;alert(1)'* && "$HOME_PAGE" != *'<script>alert(1)'* && "$HOME_PAGE" != *'<img src=x'* ]] && echo 1 || echo 0)"

# --- 9. SQL-инъекция в поиске и категории ---
ALL=$(curl -s "$BASE/index.php" | grep -c '<article')
INJ=$(curl -s -G --data-urlencode "q=' OR 1=1 -- " "$BASE/index.php" | grep -c '<article')
INJ2=$(curl -s -G --data-urlencode "category=x' OR '1'='1" "$BASE/index.php" | grep -c '<article')
check "SQL-инъекция в q не возвращает все записи ($INJ из $ALL)" "$([ "$INJ" -lt 1 ] && echo 1 || echo 0)"
check "SQL-инъекция в category не возвращает все записи ($INJ2)" "$([ "$INJ2" -lt 1 ] && echo 1 || echo 0)"
check "Инъекция в id записи -> 404, не ошибка 500" "$([ "$(code "$BASE/posts/view.php?id=1%20OR%201=1")" = 404 ] && echo 1 || echo 0)"

# --- 10. Чужую запись менять нельзя (запись №1 принадлежит другому автору) ---
check "Изменить чужую запись -> 403" "$([ "$(code -b "$JAR" "$BASE/posts/edit.php?id=1")" = 403 ] && echo 1 || echo 0)"
check "Удалить чужую запись -> 403" "$([ "$(code -b "$JAR" "$BASE/posts/delete.php?id=1")" = 403 ] && echo 1 || echo 0)"

# --- Уборка ---
if command -v mysql >/dev/null 2>&1; then
  mysql diary_db -e "DELETE FROM posts WHERE user_id IN (SELECT id FROM users WHERE email='$MAIL1'); DELETE FROM users WHERE email='$MAIL1'" 2>/dev/null
fi
rm -f "$JAR" "$JAR2"
echo; echo "Итого: $PASS_COUNT пройдено, $FAIL_COUNT провалено"
[ "$FAIL_COUNT" -eq 0 ]
