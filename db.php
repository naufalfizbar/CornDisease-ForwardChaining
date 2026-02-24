<?php
// db.php
$host = "localhost";
$db   = "sistem_pakar_jagung";
$user = "root";
$pass = ""; // XAMPP default biasanya kosong
$charset = "utf8mb4";

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
  PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
  $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
  exit("Koneksi DB gagal: " . $e->getMessage());
}
