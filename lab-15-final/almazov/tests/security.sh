#!/bin/bash
# Проверка защиты (лаба 14) против реального сервера и MariaDB. Использование: security.sh <host:port>
B=$1; pass=0; fail=0; J=/tmp/jar.$$; mkdir -p $J
chk(){ if [ "$2" = "$3" ]; then echo "PASS $1"; pass=$((pass+1)); else echo "FAIL $1 (получили '$2', ожидали '$3')"; fail=$((fail+1)); fi; }
tok(){ curl -s -c $J/$1 -b $J/$1 "$B$2" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code(){ curl -s -o /dev/null -w "%{http_code}" "$@"; }
loc(){ curl -s -o /dev/null -D - "$@" | grep -i '^Location' | tr -d '\r' | sed 's/^[Ll]ocation: //'; }
login(){ T=$(tok $1 /users/login.php); curl -s -c $J/$1 -b $J/$1 -o /dev/null -w "%{http_code}" --data-urlencode "email=$2" --data-urlencode "password=$3" --data-urlencode "csrf_token=$T" $B/users/login.php; }
PW='Diary2026!'
echo "=== Доступ и CSRF"
chk "гость: add.php -> редирект на вход" "$(loc $B/posts/add.php | grep -c 'users/login.php')" 1
chk "POST входа без CSRF-токена -> 403" "$(code -d "email=anna@example.com&password=$PW" $B/users/login.php)" 403
T=$(tok A /users/login.php); chk "токен сессии A: 64 hex-символа" "${#T}" 64
chk "токен сессии A в сессии B -> 403" "$(code -b $J/B -c $J/B --data-urlencode "email=anna@example.com" --data-urlencode "password=$PW" --data-urlencode "csrf_token=$T" $B/users/login.php)" 403
echo "=== Вход"
chk "неверный пароль -> 200 (остаёмся на форме)" "$(login A anna@example.com wrongpass)" 200
chk "сообщение об ошибке единое для неверного пароля" "$(T=$(tok A /users/login.php); curl -s -b $J/A -c $J/A --data-urlencode "email=anna@example.com" --data-urlencode "password=bad" --data-urlencode "csrf_token=$T" $B/users/login.php | grep -c 'Неверный email или пароль')" 1
chk "то же сообщение для несуществующего email" "$(T=$(tok A /users/login.php); curl -s -b $J/A -c $J/A --data-urlencode "email=nobody@example.com" --data-urlencode "password=bad" --data-urlencode "csrf_token=$T" $B/users/login.php | grep -c 'Неверный email или пароль')" 1
chk "SQL-инъекция в email при входе не пускает" "$(login A "' OR 1=1 -- " x)" 200
chk "SQL-инъекция в email: пользователь не вошёл" "$(code -b $J/A $B/posts/add.php)" 302
SID0=$(grep -o 'PHPSESSID[[:space:]]*[a-z0-9]*' $J/A | awk '{print $2}')
chk "верный пароль -> 302" "$(login A anna@example.com $PW)" 302
SID1=$(grep -o 'PHPSESSID[[:space:]]*[a-z0-9]*' $J/A | awk '{print $2}')
chk "id сессии сменился после входа (защита от фиксации)" "$([ "$SID0" != "$SID1" ] && echo yes)" yes
HDR=$(curl -s -D - -o /dev/null -c $J/H -b $J/H $B/users/login.php)
chk "cookie сессии: HttpOnly" "$(echo "$HDR" | grep -i '^Set-Cookie' | grep -ci httponly)" 1
chk "cookie сессии: SameSite=Lax" "$(echo "$HDR" | grep -i '^Set-Cookie' | grep -ci 'samesite=lax')" 1
chk "заголовок CSP" "$(echo "$HDR" | grep -ci '^Content-Security-Policy')" 1
chk "заголовок X-Content-Type-Options" "$(echo "$HDR" | grep -ci '^X-Content-Type-Options: nosniff')" 1
echo "=== Создание записи, XSS"
TA=$(tok A /posts/add.php)
chk "POST add без токена -> 403" "$(code -b $J/A -d 'title=Без токена&category_id=1&content=Достаточно длинный текст записи для проверки.' $B/posts/add.php)" 403
PAYLOAD='<script>alert(1)</script> "><img src=x onerror=alert(2)>'
L=$(loc -b $J/A -c $J/A --data-urlencode "title=XSS $PAYLOAD" --data-urlencode "category_id=3" --data-urlencode "content=Тело записи с кодом: $PAYLOAD — достаточно длинное." --data-urlencode "status=published" --data-urlencode "csrf_token=$TA" $B/posts/add.php)
PID=$(echo "$L" | sed -n 's/.*id=\([0-9]*\).*/\1/p'); echo "создана запись id=$PID"
chk "add с токеном -> редирект на view" "$(echo "$L" | grep -c 'created=1')" 1
for P in "/index.php" "/posts/view.php?id=$PID" "/posts/index.php"; do
  H=$(curl -s -b $J/A "$B$P")
  chk "XSS экранирован: $P (нет живого <script>alert / onerror)" "$(echo "$H" | grep -c -E '<script>alert\(1\)|<img src=x onerror')" 0
done
chk "XSS: на view виден экранированный текст" "$(curl -s "$B/posts/view.php?id=$PID" | grep -c '&lt;script&gt;' | awk '{print ($1>0)?1:0}')" 1
chk "API отдаёт Content-Type JSON" "$(curl -s -D - -o /dev/null "$B/api/posts.php?q=XSS" | grep -ci 'application/json')" 1
echo "=== SQL-инъекции"
N=$(mysql -uroot -N diary_db -e "SELECT COUNT(*) FROM posts")
chk "поиск ' OR 1=1 -- ничего не возвращает" "$(curl -s "$B/index.php?q=%27%20OR%201%3D1%20--%20" | grep -c '<article')" 0
chk "поиск ';DROP TABLE posts;-- не ломает БД" "$(curl -s -o /dev/null "$B/index.php?q=x%27%3B%20DROP%20TABLE%20posts%3B%20--"; mysql -uroot -N diary_db -e "SELECT COUNT(*) FROM posts")" "$N"
chk "category с инъекцией игнорируется" "$(curl -s "$B/index.php?category=tech%27%20OR%20%271%27%3D%271" | grep -c '<article')" 4
chk "id с инъекцией -> 404" "$(code "$B/posts/view.php?id=1%20OR%201%3D1")" 404
chk "page с инъекцией -> нормальная страница" "$(code "$B/index.php?page=1%20UNION%20SELECT%201")" 200
echo "=== Права доступа"
login Bu timur@example.com $PW >/dev/null
chk "чужая запись: edit GET -> 403" "$(code -b $J/Bu "$B/posts/edit.php?id=$PID")" 403
TB=$(tok Bu /posts/add.php)
chk "чужая запись: edit POST -> 403" "$(code -b $J/Bu --data-urlencode "title=Взлом чужой записи" --data-urlencode "category_id=1" --data-urlencode "content=Попытка изменить чужую запись без прав доступа." --data-urlencode "csrf_token=$TB" "$B/posts/edit.php?id=$PID")" 403
chk "чужая запись: delete POST -> 403" "$(code -b $J/Bu --data-urlencode "id=$PID" --data-urlencode "csrf_token=$TB" $B/posts/delete.php)" 403
chk "запись осталась на месте" "$(mysql -uroot -N diary_db -e "SELECT COUNT(*) FROM posts WHERE id=$PID")" 1
chk "гость: delete POST без токена -> 403" "$(code -d "id=$PID" $B/posts/delete.php)" 403
chk "гость: delete GET -> редирект на вход" "$(loc "$B/posts/delete.php?id=$PID" | grep -c login)" 1
login Ad rudolf@example.com $PW >/dev/null; TAD=$(tok Ad /posts/add.php)
chk "админ может изменить чужую запись" "$(loc -b $J/Ad --data-urlencode "title=Изменено админом" --data-urlencode "category_id=3" --data-urlencode "content=Администратор меняет запись автора, это разрешено правилами." --data-urlencode "status=published" --data-urlencode "csrf_token=$TAD" "$B/posts/edit.php?id=$PID" | grep -c updated=1)" 1
echo "=== Черновики"
LD=$(loc -b $J/A -c $J/A --data-urlencode "title=Мой черновик" --data-urlencode "category_id=4" --data-urlencode "content=Секретный черновик, который не должны видеть посторонние." --data-urlencode "status=draft" --data-urlencode "csrf_token=$(tok A /posts/add.php)" $B/posts/add.php)
DID=$(echo "$LD" | sed -n 's/.*id=\([0-9]*\).*/\1/p')
chk "гость: чужой черновик -> 404" "$(code "$B/posts/view.php?id=$DID")" 404
chk "другой пользователь: черновик -> 404" "$(code -b $J/Bu "$B/posts/view.php?id=$DID")" 404
chk "автор видит свой черновик" "$(code -b $J/A "$B/posts/view.php?id=$DID")" 200
chk "черновика нет в списке гостя" "$(curl -s $B/posts/index.php | grep -c 'Мой черновик')" 0
chk "черновика нет в API" "$(curl -s "$B/api/posts.php?q=черновик" | grep -c 'Мой черновик')" 0
echo "=== Регистрация и пароли"
TR=$(tok R /users/register.php)
reg(){ curl -s -b $J/R -c $J/R -o /tmp/reg.html -w "%{http_code}" --data-urlencode "username=$1" --data-urlencode "email=$2" --data-urlencode "password=$3" --data-urlencode "password_confirm=$4" --data-urlencode "csrf_token=$(tok R /users/register.php)" $B/users/register.php; }
chk "короткий пароль -> форма с ошибкой" "$(reg newuser new@example.com short short)$(grep -c 'минимум 8' /tmp/reg.html)" 2001
chk "пароли не совпадают -> ошибка" "$(reg newuser new@example.com LongPass123 Different123)$(grep -c 'не совпадают' /tmp/reg.html)" 2001
chk "некорректный email -> ошибка" "$(reg newuser notanemail LongPass123 LongPass123)$(grep -c 'корректный email' /tmp/reg.html)" 2001
chk "XSS в имени пользователя отклонён" "$(reg '<script>x</script>' x@example.com LongPass123 LongPass123)$(grep -c 'Имя: 3' /tmp/reg.html)" 2001
chk "занятый email -> ошибка" "$(reg another anna@example.com LongPass123 LongPass123)$(grep -c 'уже зарегистрированы' /tmp/reg.html)" 2001
chk "успешная регистрация -> 302" "$(reg newuser new@example.com LongPass123 LongPass123)" 302
chk "в БД лежит bcrypt-хеш, а не пароль" "$(mysql -uroot -N diary_db -e "SELECT LEFT(password_hash,4), password_hash<>'LongPass123' FROM users WHERE username='newuser'" | tr '\t' ' ')" '$2y$ 1'
chk "новый пользователь входит" "$(login N new@example.com LongPass123)" 302
echo "=== Выход"
chk "GET logout.php не разлогинивает" "$(loc -b $J/A $B/users/logout.php >/dev/null; code -b $J/A $B/posts/add.php)" 200
chk "POST logout без токена -> 403" "$(code -b $J/A -X POST $B/users/logout.php)" 403
chk "POST logout с токеном -> редирект" "$(loc -b $J/A -c $J/A --data-urlencode "csrf_token=$(tok A /posts/add.php)" $B/users/logout.php | grep -c bye)" 1
chk "после выхода add.php снова просит вход" "$(code -b $J/A $B/posts/add.php)" 302
echo "=== Секреты и служебные файлы"
for P in /.env /includes/db.php /includes/functions.php /database/schema.sql /.htaccess /router.php.bak; do
  chk "закрыт доступ: $P" "$(code $B$P)" "$( [ "$P" = "/router.php.bak" ] && echo 404 || echo 403 )"
done
chk "обычные страницы доступны" "$(code $B/index.php)" 200
chk "CSS доступен" "$(code $B/css/style.css)" 200
echo "ИТОГ: PASS=$pass FAIL=$fail"; rm -rf $J /tmp/reg.html; [ $fail -eq 0 ]
