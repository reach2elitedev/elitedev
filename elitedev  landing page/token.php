<?php
require __DIR__ . '/bootstrap.php';
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
echo json_encode(['token' => $_SESSION['csrf']]);
