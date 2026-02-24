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

$status = $_GET['status'] ?? 'finish';

$ya    = normalize_gejala_array($_SESSION['ya'] ?? []);
$tidak = normalize_gejala_array($_SESSION['tidak'] ?? []);

$candidateIds = get_candidate_rule_ids($pdo, $ya, $tidak);

$final = null;
$top = [];
$penyakit = null;
$ruleDetail = [];
$scorePct = null;

// CASE 1: kandidat kosong dan bukan manual
if (count($candidateIds) === 0 && $status !== 'manual') {
  $rankedAll = score_rules($pdo, $ya, $tidak, null);
  $rankedAll = array_values(array_filter($rankedAll, fn($r) => (float)$r['score'] > 0));
  $top = array_slice($rankedAll, 0, 3);
} else {
  // ranking dari kandidat (atau fallback semua rule jika manual dan kandidat kosong)
  $ranked = score_rules($pdo, $ya, $tidak, (count($candidateIds) > 0 ? $candidateIds : null));
  $top = array_slice($ranked, 0, 3);
  $final = $top[0] ?? null;

  // skor 0 -> anggap tidak ada diagnosis (manual pun jangan tampilkan penyakit kalau 0)
  if ($final && (float)$final['score'] <= 0) {
    $final = null;
  }

  if ($final) {
    $scorePct = round(((float)$final['score']) * 100, 2);

    $stmtP = $pdo->prepare("SELECT * FROM tb_penyakit WHERE kode_penyakit = ? LIMIT 1");
    $stmtP->execute([$final['kode_penyakit']]);
    $penyakit = $stmtP->fetch(PDO::FETCH_ASSOC);

    if (!$penyakit) {
      $final = null;
    } else {
      $ruleDetail = get_rule_gejala_detail($pdo, (int)$final['id_rule']);

      // simpan hasil hanya jika manual atau yakin
      $isConfident = ($scorePct >= 80);
      if ($status === 'manual' || $isConfident) {
        $stmtU = $pdo->prepare("
          UPDATE tb_konsultasi
          SET kode_penyakit_hasil = ?, id_rule_hasil = ?, skor_kecocokan = ?
          WHERE id_konsultasi = ?
        ");
        $stmtU->execute([$final['kode_penyakit'], (int)$final['id_rule'], $scorePct, $idK]);
      }
    }
  }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hasil Diagnosis</title>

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
      <a class="btn btn-sm btn-outline-light" href="tanya.php">Lanjut Tanya</a>
      <a class="btn btn-sm btn-outline-light" href="start.php">Konsultasi Baru</a>
      <a class="btn btn-sm btn-outline-light" href="riwayat.php">Riwayat</a>
      <a class="btn btn-sm btn-outline-light" href="logout.php">Logout</a>
    </div>
  </div>
</nav>

<main class="container py-4">

  <div class="card card-glass p-4 mb-4">
    <div class="d-flex flex-wrap gap-2 mb-3">
      <span class="badge badge-soft text-white">ID Konsultasi: <b><?= h($idK) ?></b></span>
      <span class="badge badge-soft text-white">YA: <b><?= h(count($ya)) ?></b></span>
      <span class="badge badge-soft text-white">TIDAK: <b><?= h(count($tidak)) ?></b></span>
    </div>

    <div class="row g-3">
      <div class="col-md-6">
        <div class="text-muted-soft small">YA</div>
        <div><?= h(implode(', ', $ya) ?: '-') ?></div>
      </div>
      <div class="col-md-6">
        <div class="text-muted-soft small">TIDAK</div>
        <div><?= h(implode(', ', $tidak) ?: '-') ?></div>
      </div>
    </div>

    <hr class="hr-soft my-4">

    <?php if ($final === null): ?>
      <div class="alert alert-warning mb-0" style="background:rgba(245,158,11,.14); border:1px solid rgba(245,158,11,.25); color:#fff;">
        <div class="fw-semibold">Tidak ditemukan diagnosis yang cocok</div>
        <div class="small-hint mt-1">
          Kemungkinan jawaban bertentangan dengan rule-base atau rule-base belum mencakup kasus tersebut.
        </div>
      </div>
    <?php else: ?>
      <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <div class="text-muted-soft small">Diagnosis</div>
          <h2 class="fw-bold mb-1"><?= h($penyakit['kode_penyakit']) ?> — <?= h($penyakit['nama_penyakit']) ?></h2>
          <div class="text-soft">
            Rule: <b><?= h($final['kode_rule']) ?></b> — <?= h($final['nama_rule'] ?? '-') ?>
          </div>
        </div>
        <div class="text-end">
          <div class="text-muted-soft small">Skor kecocokan</div>
          <div class="display-6 fw-bold mb-0 score-accent"><?= h($scorePct) ?>%</div>
          <div class="small-hint">Semakin tinggi semakin konsisten</div>
        </div>
      </div>

      <?php if (!empty($penyakit['penyebab'])): ?>
        <div class="card card-glass p-3 mt-3">
          <div class="fw-semibold mb-1" style="color:#e0f2fe;">Penyebab</div>
          <div class="text-soft"><?= h($penyakit['penyebab']) ?></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($penyakit['solusi'])): ?>
        <div class="card card-glass p-3 mt-3">
          <div class="fw-semibold mb-1" style="color:#e0f2fe;">Solusi / Penanganan</div>
          <div class="text-soft"><?= h($penyakit['solusi']) ?></div>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div class="card card-glass p-4 mb-4">
    <h5 class="fw-semibold mb-3">Top Kandidat</h5>

    <?php if (count($top) === 0): ?>
      <p class="text-soft mb-0">Tidak ada kandidat dengan skor &gt; 0.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-darksoft align-middle mb-0">
          <thead>
            <tr>
              <th>Rank</th>
              <th>Penyakit</th>
              <th>Rule</th>
              <th>Skor</th>
              <th>Prioritas</th>
              <th>Jumlah Gejala</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($top as $i => $r): ?>
              <tr>
                <td><span class="badge bg-primary"><?= h($i+1) ?></span></td>
                <td><?= h($r['kode_penyakit']) ?> — <?= h($r['nama_penyakit']) ?></td>
                <td><?= h($r['kode_rule']) ?></td>
                <td><?= h(round(((float)$r['score'])*100,2)) ?>%</td>
                <td><?= h($r['prioritas']) ?></td>
                <td><?= h($r['required_count']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($final): ?>
    <div class="card card-glass p-4">
      <h5 class="fw-semibold mb-3">Jejak Rule Terpilih</h5>
      <div class="small-hint mb-3">Status gejala pada rule yang dipilih (YA / TIDAK / belum ditanya).</div>
      <ul class="mb-0">
        <?php
        $yaSet = array_fill_keys($ya, true);
        $tdkSet = array_fill_keys($tidak, true);
        foreach ($ruleDetail as $gd):
          $kg = $gd['kode_gejala'];
          if (isset($yaSet[$kg])) { $mark = "✅ YA"; }
          elseif (isset($tdkSet[$kg])) { $mark = "❌ TIDAK"; }
          else { $mark = "⚠️ BELUM DITANYA"; }
        ?>
          <li class="mb-2">
            <span class="gejala-accent"><b><?= h($kg) ?></b> — <?= h($gd['gejala']) ?></span>
            <span class="text-muted-soft">(<?= h($mark) ?>)</span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

</main>
</body>
</html>
