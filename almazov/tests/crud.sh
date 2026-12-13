#!/bin/bash
# CRUD с авторизацией и CSRF (лаба 15). Использование: crud.sh <host:port>
B=$1; pass=0; fail=0; J=/tmp/crudjar.$$
chk(){ if [ "$2" = "$3" ]; then echo "PASS $1"; pass=$((pass+1)); else echo "FAIL $1 (получили '$2', ожидали '$3')"; fail=$((fail+1)); fi; }
code(){ curl -s -o /dev/null -w "%{http_code}" "$@"; }
loc(){ curl -s -o /dev/null -D - "$@" | grep -i '^Location' | tr -d '\r'; }
tok(){ curl -s -c $J -b $J "$B$1" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
T=$(tok /users/login.php)
curl -s -o /dev/null -c $J -b $J --data-urlencode "email=anna@example.com" --data-urlencode "password=Diary2026!" --data-urlencode "csrf_token=$T" $B/users/login.php
P='--data-urlencode'
post(){ curl -s -b $J -c $J "$@"; }
VALID=("$P" 'title=Нормальный заголовок' "$P" 'category_id=1' "$P" 'content=Достаточно длинный текст записи для проверки CRUD.' "$P" 'status=published')
echo "=== 404 для неверного id (и GET, и POST)"
for id in 9999 0 abc -5; do
  chk "view id=$id -> 404" "$(code -b $J "$B/posts/view.php?id=$id")" 404
  chk "edit GET id=$id -> 404" "$(code -b $J "$B/posts/edit.php?id=$id")" 404
  chk "edit POST id=$id -> 404" "$(code -b $J "${VALID[@]}" $P "csrf_token=$(tok /posts/add.php)" "$B/posts/edit.php?id=$id")" 404
  chk "delete POST id=$id -> 404" "$(code -b $J $P "id=$id" $P "csrf_token=$(tok /posts/add.php)" $B/posts/delete.php)" 404
done
chk "delete POST id[]=1 -> 404" "$(code -b $J -d 'id[]=1' $P "csrf_token=$(tok /posts/add.php)" $B/posts/delete.php)" 404
echo "=== Create"
N0=$(mysql -uroot -N diary_db -e "SELECT COUNT(*) FROM posts")
chk "невалидные данные -> 200 с ошибками, в БД ничего" "$(code -b $J $P 'title=ab' $P 'category_id=99' $P 'content=x' $P "csrf_token=$(tok /posts/add.php)" $B/posts/add.php)$(mysql -uroot -N diary_db -e "SELECT COUNT(*) FROM posts")" "200$N0"
L=$(loc -b $J "${VALID[@]}" $P "csrf_token=$(tok /posts/add.php)" $B/posts/add.php)
ID=$(echo "$L" | sed -n 's/.*id=\([0-9]*\).*/\1/p'); chk "PRG после создания" "$(echo "$L" | grep -c "view.php?id=$ID&created=1")" 1
chk "автор записи — вошедший пользователь (anna_k)" "$(mysql -uroot -N diary_db -e "SELECT u.username FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=$ID")" anna_k
echo "=== Update"
chk "форма предзаполнена" "$(curl -s -b $J "$B/posts/edit.php?id=$ID" | grep -c 'value="Нормальный заголовок"')" 1
L2=$(loc -b $J $P 'title=Заголовок изменён' $P 'category_id=2' $P 'content=Новый достаточно длинный текст после редактирования записи.' $P 'status=published' $P "csrf_token=$(tok /posts/add.php)" "$B/posts/edit.php?id=$ID")
chk "PRG после изменения" "$(echo "$L2" | grep -c "updated=1")" 1
chk "изменения в БД" "$(mysql -uroot -N --default-character-set=utf8mb4 diary_db -e "SELECT title, category_id FROM posts WHERE id=$ID" | tr '\t' '|')" "Заголовок изменён|2"
L3=$(loc -b $J $P 'title=Заголовок изменён' $P 'category_id=2' $P 'content=Новый достаточно длинный текст после редактирования записи.' $P 'status=published' $P "csrf_token=$(tok /posts/add.php)" "$B/posts/edit.php?id=$ID")
chk "повторное сохранение без изменений — успех (rowCount=0 не ошибка)" "$(echo "$L3" | grep -c updated=1)" 1
echo "=== Delete"
chk "GET delete показывает подтверждение и ничего не удаляет" "$(curl -s -b $J "$B/posts/delete.php?id=$ID" | grep -c 'name="id" value="'$ID'"')$(mysql -uroot -N diary_db -e "SELECT COUNT(*) FROM posts WHERE id=$ID")" 11
chk "POST delete без токена -> 403, запись жива" "$(code -b $J -d "id=$ID" $B/posts/delete.php)$(mysql -uroot -N diary_db -e "SELECT COUNT(*) FROM posts WHERE id=$ID")" 4031
chk "POST delete с токеном -> редирект" "$(loc -b $J $P "id=$ID" $P "csrf_token=$(tok /posts/add.php)" $B/posts/delete.php | grep -c deleted=1)" 1
chk "запись удалена, view -> 404" "$(code "$B/posts/view.php?id=$ID")" 404
chk "число записей вернулось к исходному" "$(mysql -uroot -N diary_db -e "SELECT COUNT(*) FROM posts")" "$N0"
echo "ИТОГ: PASS=$pass FAIL=$fail"; rm -f $J; [ $fail -eq 0 ]
