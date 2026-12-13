#!/usr/bin/env bash
# tools/smoke.sh — быстрая проверка основных страниц (коды ответов).
# Запуск:  bash tools/smoke.sh http://localhost:8000
BASE="${1:-http://localhost:8000}"
FAIL=0
expect() { # ожидаемый_код путь [curl-аргументы...]
  local want="$1" path="$2"; shift 2
  local got; got=$(curl -s -o /dev/null -w '%{http_code}' "$@" "$BASE$path")
  if [ "$got" = "$want" ]; then echo "PASS  $path -> $got"; else echo "FAIL  $path -> $got (ожидали $want)"; FAIL=1; fi
}
expect 200 /index.php
expect 200 '/index.php?page=2'
expect 200 '/index.php?category=tech'
expect 200 '/index.php?q=MySQL'
expect 200 '/api/posts.php?q=MySQL'
expect 400 '/api/posts.php?q=ab'
expect 200 /posts/index.php
expect 200 /posts/view.php?id=1
expect 404 /posts/view.php?id=99999
expect 404 /posts/view.php?id=abc
expect 200 /users/login.php
expect 200 /users/register.php
expect 302 /posts/add.php
expect 302 /posts/edit.php?id=1 -X POST   # без входа — редирект на вход
DRAFT_ID="${2:-9}"   # id черновика в seed.sql
expect 404 "/posts/view.php?id=$DRAFT_ID"   # гость не читает черновик по прямой ссылке
if curl -s "$BASE/posts/index.php" "$BASE/index.php" | grep -q "план на каникулы"; then echo "FAIL  черновик виден гостю в списке/комментариях"; FAIL=1; else echo "PASS  черновик не виден гостю в списках и комментариях"; fi
exit $FAIL
