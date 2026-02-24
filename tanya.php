<?php

require __DIR__ . "/bootstrap.php";
require __DIR__ . "/db.php";
require __DIR__ . "/lib/auth.php";
require __DIR__ . "/lib/functions.php";
require_login();

$idK = (int)($_SESSION['id_konsultasi'] ?? 0);
if ($idK <= 0) { header("Location: start.php"); exit; }

$idUser = (int)($_SESSION['user']['id_user'] ?? 0);
if ($idUser <= 0) { header("Location: login.php"); exit; }

// cek kepemilikan konsultasi
assert_konsultasi_milik_user($pdo, $idK, $idUser);

$ya    = normalize_gejala_array($_SESSION['ya'] ?? []);
$tidak = normalize_gejala_array($_SESSION['tidak'] ?? []);
$asked = normalize_gejala_array($_SESSION['asked'] ?? []);

$candidateIds = get_candidate_rule_ids($pdo, $ya, $tidak);

if (count($candidateIds) === 0) {
  header("Location: hasil.php?status=none");
  exit;
}

$ranked = score_rules($pdo, $ya, $tidak, $candidateIds);
$score1 = (float)($ranked[0]['score'] ?? 0);

if ($score1 >= 1.0) {
  header("Location: hasil.php?status=auto_stop");
  exit;
}


$top = $ranked[0] ?? null;
$next = null;

if ($top) {
  // gejala wajib rule teratas (TRIM biar tidak ada spasi)
  $rawList = $top['gejala_list'] ?? '';
  $required = array_filter(array_map('trim', explode(',', $top['gejala_list'] ?? '')), fn($x) => $x !== '');


  // yang belum pernah ditanya
  $unaskedRequired = array_values(array_diff($required, $asked));

  if (count($unaskedRequired) > 0) {
    // pilih gejala wajib yang paling jarang muncul di kandidat
    $counts = count_gejala_in_rules($pdo, $candidateIds, $unaskedRequired);

    $bestKode = null;
    $bestCnt = PHP_INT_MAX;
    foreach ($unaskedRequired as $kg) {
      $cnt = $counts[$kg] ?? 0;
      if ($cnt < $bestCnt) {
        $bestCnt = $cnt;
        $bestKode = $kg;
      }
    }

    if ($bestKode) {
      $stmt = $pdo->prepare("SELECT kode_gejala, gejala FROM tb_gejala WHERE kode_gejala = ?");
      $stmt->execute([$bestKode]);
      $g = $stmt->fetch();
      if ($g) {
        $next = ['kode_gejala' => $g['kode_gejala'], 'gejala' => $g['gejala']];
      }
    }
  }
}

// kalau tidak ada gejala wajib yang tersisa, pakai pemecah kandidat (global)
if ($next === null) {
  $pick = pick_next_gejala($pdo, $candidateIds, $asked);
  if ($pick) $next = ['kode_gejala' => $pick['kode_gejala'], 'gejala' => $pick['gejala']];
}

// kalau sudah tidak ada pertanyaan lagi
if ($next === null) {
  header("Location: hasil.php?status=finish");
  exit;
}

$step = count($asked) + 1;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Konsultasi — Pertanyaan</title>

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
      <a class="btn btn-sm btn-outline-light" href="riwayat.php">Riwayat</a>
      <a class="btn btn-sm btn-outline-light" href="start.php">Mulai ulang</a>
    </div>
  </div>
</nav>

<main class="container py-4">
  <div class="d-flex flex-wrap gap-2 mb-3">
    <span class="badge badge-soft text-white">Langkah: <b><?= h($step) ?></b></span>
    <span class="badge badge-soft text-white">Kandidat rule: <b><?= h(count($candidateIds)) ?></b></span>
    <span class="badge badge-soft text-white">YA: <b><?= h(count($ya)) ?></b></span>
    <span class="badge badge-soft text-white">TIDAK: <b><?= h(count($tidak)) ?></b></span>
  </div>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card card-glass p-4">
        <div class="d-flex align-items-start justify-content-between gap-3">
          <div>
            <div class="text-muted-soft small">Kode gejala</div>
            <h2 class="fw-bold mb-2"><?= h($next['kode_gejala']) ?></h2>
          </div>
          <span class="kpill">Jawab sesuai kondisi tanaman</span>
        </div>

        <p class="fs-5 text-soft mb-4"><?= h($next['gejala']) ?></p>

        <form method="post" action="jawab.php" class="d-flex flex-wrap gap-2">
          <input type="hidden" name="kode_gejala" value="<?= h($next['kode_gejala']) ?>">
          <button type="submit" name="jawaban" value="1" class="btn btn-yes btn-lg fw-semibold px-4">YA</button>
          <button type="submit" name="jawaban" value="0" class="btn btn-no btn-lg fw-semibold px-4">TIDAK</button>
          <a class="btn btn-outline-light btn-lg ms-auto" href="hasil.php?status=manual">Selesai (hasil sementara)</a>
        </form>

        <div class="small-hint mt-3">
          Catatan: “hasil sementara” dipakai jika ada gejala inti yang belum kamu pastikan.
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card card-glass p-4 mb-4">
        <h5 class="fw-semibold mb-3">Ringkasan Jawaban</h5>

        <div class="mb-3">
          <div class="text-muted-soft small mb-1">YA</div>
          <div class="text-white"><?= h(implode(', ', $ya) ?: '-') ?></div>
        </div>

        <div>
          <div class="text-muted-soft small mb-1">TIDAK</div>
          <div class="text-white"><?= h(implode(', ', $tidak) ?: '-') ?></div>
        </div>
      </div>

      <div class="card card-glass p-4">
        <h6 class="text-muted-soft mb-2">Tips cepat</h6>
        <ul class="text-soft mb-0">
          <li>Jawab yang benar-benar kamu lihat.</li>
          <li>Jika ragu, lanjut beberapa pertanyaan dulu.</li>
          <li>Jika jawaban bertentangan, hasil bisa “Tidak ditemukan”.</li>
        </ul>
      </div>
    </div>
  </div>
</main>
</body>
</html>
