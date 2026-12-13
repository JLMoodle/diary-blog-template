#!/bin/bash
# Быстрая проверка запущенного проекта (лаба 15). Использование: tests/smoke.sh localhost:8000
B=${1:-localhost:8000}; fail=0
check(){ if [ "$2" = "$3" ]; then echo "PASS $1"; else echo "FAIL $1 (получили $2, ожидали $3)"; fail=1; fi; }
code(){ curl -s -o /dev/null -w "%{http_code}" "$@"; }
check "главная открывается" "$(code $B/index.php)" 200
check "страница «О блоге»" "$(code $B/about.php)" 200
check "список записей" "$(code $B/posts/index.php)" 200
check "вход и регистрация" "$(code $B/users/login.php)$(code $B/users/register.php)" 200200
check "несуществующая запись -> 404" "$(code $B/posts/view.php?id=99999)" 404
check "добавление без входа -> редирект" "$(code $B/posts/add.php)" 302
check "API отдаёт JSON" "$(curl -s "$B/api/posts.php" | python3 -c 'import sys,json; print(len(json.load(sys.stdin)["posts"])>0)')" True
check "поиск находит запись" "$(curl -s "$B/index.php?q=git" | grep -c '<article')" 1
check ".env недоступен" "$(code $B/.env)" 403
exit $fail
