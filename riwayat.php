<?php
require __DIR__ . "/bootstrap.php";
require __DIR__ . "/db.php";
require __DIR__ . "/lib/auth.php";
require __DIR__ . "/lib/functions.php";

require_login();

$idUser = (int)($_SESSION['user']['id_user'] ?? 0);
if ($idUser <= 0) { header("Location: login.php"); exit; }

// Ambil riwayat hanya milik user yang sedang login (tanpa kolom nama)
$stmt = $pdo->prepare("
  SELECT
    k.id_konsultasi,
    k.tgl_konsultasi,
    k.kode_penyakit_hasil,
    p.nama_penyakit,
    k.skor_kecocokan
  FROM tb_konsultasi k
  LEFT JOIN tb_penyakit p ON p.kode_penyakit = k.kode_penyakit_hasil
  WHERE k.id_user = ?
  ORDER BY k.id_konsultasi DESC
  LIMIT 50
");
$stmt->execute([$idUser]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Riwayat Konsultasi</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body class="text-white">
<nav class="navbar navbar-glass">
  <div class="container">
    <a class="navbar-brand fw-bold text-white" href="start.php">🌽 Sistem Pakar Jagung</a>
    <div class="ms-auto d-flex gap-2">
      <a class="btn btn-sm btn-outline-light" href="start.php">Konsultasi Baru</a>
      <a class="btn btn-sm btn-outline-light" href="logout.php">Logout</a>
    </div>
  </div>
</nav>

<main class="container py-4">
  <div class="card card-glass p-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
      <div>
        <h4 class="fw-bold mb-1">Riwayat Konsultasi</h4>
        <div class="text-muted-soft small">
          Menampilkan 50 data terakhir untuk akun:
          <b><?= h($_SESSION['user']['email'] ?? '-') ?></b>
        </div>
      </div>
      <div style="min-width:260px;">
        <input id="q" class="form-control" placeholder="Cari ID / waktu / hasil...">
      </div>
    </div>

    <?php if (count($rows) === 0): ?>
      <div class="alert alert-info" style="background:rgba(59,130,246,.14); border:1px solid rgba(59,130,246,.25); color:#fff;">
        Belum ada riwayat konsultasi untuk akun ini.
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table id="t" class="table table-darksoft align-middle mb-0">
          <thead>
            <tr>
              <th>ID</th>
              <th>Waktu</th>
              <th>Hasil</th>
              <th>Skor</th>
              <th style="width:120px;">Detail</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= h($r['id_konsultasi']) ?></td>
                <td><?= h($r['tgl_konsultasi']) ?></td>
                <td><?= h(($r['kode_penyakit_hasil'] ?? '-') . ' — ' . ($r['nama_penyakit'] ?? '-')) ?></td>
                <td><?= h($r['skor_kecocokan'] ?? '-') ?>%</td>
                <td>
                  <a class="btn btn-sm btn-outline-light"
                     href="riwayat_detail.php?id=<?= (int)$r['id_konsultasi'] ?>">Lihat</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="small-hint mt-3">
        Catatan: hasil final bisa kosong jika sistem belum yakin (skor rendah) dan kamu tidak memilih mode manual.
      </div>
    <?php endif; ?>
  </div>
</main>

<script>
  const q = document.getElementById('q');
  const tbody = document.querySelector('#t tbody');
  q.addEventListener('input', () => {
    const s = q.value.toLowerCase();
    for (const tr of tbody.querySelectorAll('tr')) {
      tr.style.display = tr.innerText.toLowerCase().includes(s) ? '' : 'none';
    }
  });
</script>
</body>
</html>
