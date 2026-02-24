<?php
require __DIR__ . "/bootstrap.php";
header("Content-Type: text/plain; charset=utf-8");
echo "session_name: " . session_name() . PHP_EOL;
echo "session_id  : " . session_id() . PHP_EOL;
echo "user?       : " . (isset($_SESSION['user']) ? "YES" : "NO") . PHP_EOL;
echo "id_konsultasi: " . ($_SESSION['id_konsultasi'] ?? '-') . PHP_EOL;
