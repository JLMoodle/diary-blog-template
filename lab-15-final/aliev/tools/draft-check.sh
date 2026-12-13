#!/usr/bin/env bash
# tools/draft-check.sh — политика чтения черновиков (гость, другой пользователь, автор, админ).
# Нужны: запущенный сайт, mysql в PATH, чистая БД после schema.sql + seed.sql (черновик id=9).
# Запуск:  DB_USER=root DB_PASS= bash tools/draft-check.sh http://localhost:8000
B="${1:-http://localhost:8000}"
DBU="${DB_USER:-root}"; DBP="${DB_PASS:-}"
M="mysql -u$DBU ${DBP:+-p$DBP} --default-character-set=utf8mb4 diary_db -N -e"
reg(){ # name jar
  local jar=$2; rm -f $jar
  tok=$(curl -s -c $jar -b $jar $B/users/register.php | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
  curl -s -o /dev/null -w 'register %{http_code}\n' -c $jar -b $jar --data-urlencode "csrf_token=$tok" --data-urlencode "username=$1" --data-urlencode "email=$1@t.test" --data-urlencode "password=Passw0rd!x1" --data-urlencode "password_confirm=Passw0rd!x1" $B/users/register.php
  tok=$(curl -s -c $jar -b $jar $B/users/login.php | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
  curl -s -o /dev/null -w 'login %{http_code}\n' -c $jar -b $jar --data-urlencode "csrf_token=$tok" --data-urlencode "email=$1@t.test" --data-urlencode "password=Passw0rd!x1" $B/users/login.php
}
chk(){ # описание ожидание_кода url jar
  got=$(curl -s -o /dev/null -w '%{http_code}' -b "$4" $3 2>/dev/null || true); 
  [ "$got" = "$2" ] && echo "PASS $1 -> $got" || { echo "FAIL $1 -> $got (ждали $2)"; F=1; }
}
has(){ # описание yes/no url jar
  body=$(curl -s -b "$4" $3); if echo "$body" | grep -q "план на каникулы"; then r=yes; else r=no; fi
  [ "$r" = "$2" ] && echo "PASS $1 (черновик в выдаче: $r)" || { echo "FAIL $1 (черновик: $r, ждали $2)"; F=1; }
}
F=0
: > /tmp/guest.jar
echo "== гость"
chk "view draft" 404 $B/posts/view.php?id=9 /tmp/guest.jar
chk "view published" 200 $B/posts/view.php?id=1 /tmp/guest.jar
has "posts/index" no $B/posts/index.php /tmp/guest.jar
has "главная (лента+комментарии)" no $B/index.php /tmp/guest.jar
has "api" no "$B/api/posts.php?q=каникулы" /tmp/guest.jar
echo "== другой пользователь"
reg other /tmp/other.jar
chk "view draft" 404 $B/posts/view.php?id=9 /tmp/other.jar
has "posts/index" no $B/posts/index.php /tmp/other.jar
has "главная" no $B/index.php /tmp/other.jar
chk "edit чужого draft" 403 $B/posts/edit.php?id=9 /tmp/other.jar
echo "== автор"
reg author /tmp/author.jar
$M "UPDATE posts SET user_id=(SELECT id FROM users WHERE username='author') WHERE id=9"
chk "view draft" 200 $B/posts/view.php?id=9 /tmp/author.jar
has "posts/index" yes $B/posts/index.php /tmp/author.jar
has "главная (комментарии)" yes $B/index.php /tmp/author.jar
echo "== админ"
reg boss /tmp/boss.jar
$M "UPDATE users SET role='admin' WHERE username='boss'"
chk "view draft" 200 $B/posts/view.php?id=9 /tmp/boss.jar
has "posts/index" yes $B/posts/index.php /tmp/boss.jar
echo "== после смены автора гость всё ещё не видит"
chk "view draft" 404 $B/posts/view.php?id=9 /tmp/guest.jar
# уборка: тестовые пользователи удаляются, черновик возвращается к исходному автору (SET NULL -> первый пользователь)
$M "DELETE FROM users WHERE username IN ('other','author','boss')" 2>/dev/null
$M "UPDATE posts SET user_id=(SELECT MIN(id) FROM users) WHERE id=9" 2>/dev/null
exit $F
