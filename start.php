<?php
require __DIR__ . "/bootstrap.php";
require __DIR__ . "/db.php";
require __DIR__ . "/lib/auth.php";
require __DIR__ . "/lib/functions.php";

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // reset sesi konsultasi
  $_SESSION['ya'] = [];
  $_SESSION['tidak'] = [];
  $_SESSION['asked'] = [];

  $idUser = (int)($_SESSION['user']['id_user'] ?? 0);
  if ($idUser <= 0) { header("Location: login.php"); exit; }

  // buat konsultasi baru (tanpa data profil)
  $stmt = $pdo->prepare("INSERT INTO tb_konsultasi (id_user) VALUES (?)");
  $stmt->execute([$idUser]);

  $_SESSION['id_konsultasi'] = (int)$pdo->lastInsertId();

  header("Location: tanya.php");
  exit;
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sistem Pakar Jagung — Mulai</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body class="text-white">
<nav class="navbar navbar-expand-lg navbar-glass">
  <div class="container">
    <a class="navbar-brand fw-bold text-white" href="start.php">🌽 Sistem Pakar Jagung</a>
    <div class="ms-auto d-flex gap-2">
      <a class="btn btn-sm btn-outline-light" href="riwayat.php">Riwayat</a>
      <a class="btn btn-sm btn-outline-light" href="logout.php">Logout</a>
    </div>
  </div>
</nav>

<main class="container py-5">
  <div class="row g-4 align-items-stretch">
    <div class="col-lg-7">
      <div class="card card-glass p-4 h-100">
        <h1 class="fw-bold mb-2">Diagnosa Bertahap</h1>
        <p class="text-soft mb-4">
          Sistem akan menanyakan gejala satu per satu. Jawaban <b>YA/TIDAK</b> dipakai untuk mempersempit kandidat rule sampai keluar diagnosis.
        </p>

        <div class="d-flex flex-wrap gap-2">
          <span class="kpill">⚡ Cepat</span>
          <span class="kpill">🧠 Forward chaining</span>
          <span class="kpill">🧾 Riwayat per akun</span>
        </div>

        <hr class="hr-soft my-4">

        <div class="small-hint">
          Login sebagai: <b><?= h($_SESSION['user']['nama'] ?? $_SESSION['user']['email'] ?? '-') ?></b><br>
          Klik tombol di kanan untuk memulai konsultasi baru.
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card card-glass p-4 h-100">
        <h4 class="fw-semibold mb-3">Mulai Konsultasi</h4>
        

        <form method="post" class="d-grid gap-2">
          <button type="submit" class="btn btn-primary btn-lg fw-semibold">Mulai Konsultasi</button>
          <a href="riwayat.php" class="btn btn-outline-light">Lihat Riwayat</a>
        </form>

        <hr class="hr-soft my-4">
        <div class="small-hint">
          Tips: jawab sesuai pengamatan di lapangan. Jika ragu, kamu bisa pilih “Selesai (hasil sementara)” di halaman pertanyaan.
        </div>
      </div>
    </div>
  </div>
</main>

</body>
</html>
