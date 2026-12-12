<?php
function validPassword(string $password): bool {
    return strlen($password) <= 72 && !str_contains($password, "\0")
        && preg_match('/^.{8,}$/usD', $password) === 1;
}
