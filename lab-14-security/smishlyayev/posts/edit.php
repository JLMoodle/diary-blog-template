<?php
require __DIR__ . '/../includes/functions.php';
requireLogin();
$post = postById();
requireOwner($post);
require __DIR__ . '/../includes/editor.php';
