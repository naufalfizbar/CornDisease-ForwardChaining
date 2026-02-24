<?php

require __DIR__ . "/bootstrap.php";
require __DIR__ . "/db.php";
require __DIR__ . "/lib/auth.php";
require __DIR__ . "/lib/functions.php";

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: tanya.php");
  exit;
}

$idK = (int)($_SESSION['id_konsultasi'] ?? 0);
if ($idK <= 0) { header("Location: start.php"); exit; }

$idUser = (int)($_SESSION['user']['id_user'] ?? 0);
if ($idUser <= 0) { header("Location: login.php"); exit; }

// cek kepemilikan konsultasi
assert_konsultasi_milik_user($pdo, $idK, $idUser);

$kode = strtoupper(trim($_POST['kode_gejala'] ?? ""));
$jawaban = $_POST['jawaban'] ?? null;

if (!preg_match('/^G\d{3}$/', $kode)) {
  exit("Kode gejala tidak valid. <a href='tanya.php'>Kembali</a>");
}
if ($jawaban !== "1" && $jawaban !== "0") {
  exit("Jawaban tidak valid. <a href='tanya.php'>Kembali</a>");
}
$jawabanInt = (int)$jawaban;

// update session
$ya    = normalize_gejala_array($_SESSION['ya'] ?? []);
$tidak = normalize_gejala_array($_SESSION['tidak'] ?? []);
$asked = normalize_gejala_array($_SESSION['asked'] ?? []);

$asked[] = $kode;
$asked = array_values(array_unique($asked));

if ($jawabanInt === 1) {
  $ya[] = $kode;
  $ya = array_values(array_unique($ya));
  $tidak = array_values(array_filter($tidak, fn($g) => $g !== $kode));
} else {
  $tidak[] = $kode;
  $tidak = array_values(array_unique($tidak));
  $ya = array_values(array_filter($ya, fn($g) => $g !== $kode));
}

$_SESSION['ya'] = $ya;
$_SESSION['tidak'] = $tidak;
$_SESSION['asked'] = $asked;

// simpan ke DB (upsert)
$stmt = $pdo->prepare("
  INSERT INTO tb_konsultasi_detail (id_konsultasi, kode_gejala, jawaban)
  VALUES (?, ?, ?)
  ON DUPLICATE KEY UPDATE jawaban = VALUES(jawaban)
");
$stmt->execute([$idK, $kode, $jawabanInt]);

header("Location: tanya.php");
exit;
