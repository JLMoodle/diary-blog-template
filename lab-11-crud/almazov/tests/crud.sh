#!/bin/bash
# Тест CRUD лабы 11 против реального сервера и MariaDB. Использование: lab11.sh <host:port>
B=$1; pass=0; fail=0
chk(){ if [ "$2" = "$3" ]; then echo "PASS $1"; pass=$((pass+1)); else echo "FAIL $1 (получили '$2', ожидали '$3')"; fail=$((fail+1)); fi; }
code(){ curl -s -o /dev/null -w "%{http_code}" "$@"; }
chk "view: несуществующий id -> 404" "$(code $B/posts/view.php?id=9999)" 404
chk "view: id=0 -> 404" "$(code $B/posts/view.php?id=0)" 404
chk "view: id=abc -> 404" "$(code $B/posts/view.php?id=abc)" 404
chk "view: id[]=1 -> 404" "$(code "$B/posts/view.php?id[]=1")" 404
chk "view: id=-5 -> 404" "$(code $B/posts/view.php?id=-5)" 404
chk "view: id=1' OR 1=1 -> 404" "$(code "$B/posts/view.php?id=1%27%20OR%201%3D1")" 404
chk "edit GET: несуществующий id -> 404" "$(code $B/posts/edit.php?id=9999)" 404
chk "edit POST: несуществующий id -> 404 (а не 302)" "$(code -d 'title=Нормальный заголовок&category_id=1&content=Достаточно длинный текст записи для проверки.&status=published' $B/posts/edit.php?id=9999)" 404
chk "edit POST: id=0 -> 404" "$(code -d 'title=Нормальный заголовок&category_id=1&content=Достаточно длинный текст записи для проверки.' $B/posts/edit.php?id=0)" 404
chk "delete GET: несуществующий id -> 404" "$(code $B/posts/delete.php?id=9999)" 404
chk "delete POST: несуществующий id -> 404 (а не 302)" "$(code -d 'id=9999' $B/posts/delete.php)" 404
chk "delete POST: id[]=1 -> 404" "$(code -d 'id[]=1' $B/posts/delete.php)" 404
N0=$(curl -s $B/posts/index.php | grep -c 'posts/view.php?id=')
chk "список: 8 записей в таблице" "$N0" 8
chk "delete GET не удаляет" "$(code $B/posts/delete.php?id=8)$(curl -s $B/posts/index.php | grep -c 'posts/view.php?id=')" 2008
# --- Create
chk "add: невалидные данные -> 200 с ошибками" "$(code -d 'title=ab&category_id=99&content=x' $B/posts/add.php)" 200
chk "add: ошибки показаны, ввод сохранён" "$(curl -s -d 'title=ab&category_id=99&content=x' $B/posts/add.php | grep -c 'class="errors"')$(curl -s -d 'title=ab&category_id=99&content=x' $B/posts/add.php | grep -c 'value="ab"')" 11
LOC=$(curl -s -D - -o /dev/null -d 'title=Тест CRUD <script>alert(1)</script>&category_id=3&content=Проверяем создание записи: текст достаточно длинный.&status=published' $B/posts/add.php | grep -i '^Location' | tr -d '\r')
echo "Location: $LOC"
chk "add: PRG-редирект на view" "$(echo "$LOC" | grep -c 'view.php?id=.*created=1')" 1
ID=$(echo "$LOC" | sed -n 's/.*id=\([0-9]*\).*/\1/p')
chk "view: созданная запись открывается" "$(code "$B/posts/view.php?id=$ID")" 200
chk "XSS в заголовке экранирован" "$(curl -s "$B/posts/view.php?id=$ID" | grep -c '<script>alert(1)</script>')" 0
chk "XSS: виден экранированный текст" "$(curl -s "$B/posts/view.php?id=$ID" | grep -c '&lt;script&gt;alert(1)&lt;/script&gt;' | awk '{print ($1>0)?1:0}')" 1
chk "список: стало на 1 больше" "$(curl -s $B/posts/index.php | grep -c 'posts/view.php?id=')" $((N0+1))
# --- Update
chk "edit GET: форма предзаполнена" "$(curl -s "$B/posts/edit.php?id=$ID" | grep -c 'Проверяем создание записи')" 1
LOC2=$(curl -s -D - -o /dev/null -d 'title=Тест CRUD изменён&category_id=2&content=Новый достаточно длинный текст записи после изменения.&status=draft' "$B/posts/edit.php?id=$ID" | grep -i '^Location' | tr -d '\r')
chk "edit POST: PRG-редирект на view" "$(echo "$LOC2" | grep -c "view.php?id=$ID&updated=1")" 1
chk "edit: изменения сохранены" "$(curl -s "$B/posts/view.php?id=$ID" | grep -c 'Тест CRUD изменён' | awk '{print ($1>0)?1:0}')" 1
chk "edit: статус draft -> нет на главной" "$(curl -s $B/index.php | grep -c 'Тест CRUD изменён')" 0
LOC3=$(curl -s -D - -o /dev/null -d 'title=Тест CRUD изменён&category_id=2&content=Новый достаточно длинный текст записи после изменения.&status=draft' "$B/posts/edit.php?id=$ID" | grep -i '^Location' | tr -d '\r')
chk "edit: сохранение тех же значений (rowCount=0) — всё равно успех" "$(echo "$LOC3" | grep -c updated=1)" 1
# --- Delete
chk "delete GET: страница подтверждения" "$(curl -s "$B/posts/delete.php?id=$ID" | grep -c 'method="post"')" 1
LOC4=$(curl -s -D - -o /dev/null -d "id=$ID" $B/posts/delete.php | grep -i '^Location' | tr -d '\r')
chk "delete POST: редирект на список" "$(echo "$LOC4" | grep -c 'deleted=1')" 1
chk "после удаления view -> 404" "$(code "$B/posts/view.php?id=$ID")" 404
chk "список: снова 8" "$(curl -s $B/posts/index.php | grep -c 'posts/view.php?id=')" 8
chk "каскад: комментарии удалённой записи исчезли из БД" "$(mysql -uroot -N diary_db -e "SELECT COUNT(*) FROM comments WHERE post_id=$ID")" 0
echo "ИТОГ: PASS=$pass FAIL=$fail"; [ $fail -eq 0 ]
