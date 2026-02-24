<?php
require __DIR__ . "/_header.php";

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;

$msg = null;
$err = null;

$csrf = csrf_token();

// master penyakit & gejala
$penyakitList = $pdo->query("SELECT kode_penyakit, nama_penyakit FROM tb_penyakit ORDER BY kode_penyakit")->fetchAll();
$gejalaList   = $pdo->query("SELECT kode_gejala, gejala FROM tb_gejala ORDER BY kode_gejala")->fetchAll();

// default form
$form = [
  'kode_rule' => '',
  'kode_penyakit' => '',
  'nama_rule' => '',
  'prioritas' => 0,
];
$selectedGejala = [];

// load data untuk edit
if ($isEdit) {
  $stmt = $pdo->prepare("SELECT * FROM tb_rule WHERE id_rule=?");
  $stmt->execute([$id]);
  $row = $stmt->fetch();

  if (!$row) {
    header("Location: rules.php?err=Rule tidak ditemukan");
    exit;
  }

  $form['kode_rule'] = $row['kode_rule'];
  $form['kode_penyakit'] = $row['kode_penyakit'];
  $form['nama_rule'] = $row['nama_rule'];
  $form['prioritas'] = (int)$row['prioritas'];

  $stmt = $pdo->prepare("SELECT kode_gejala FROM tb_rule_detail WHERE id_rule=? ORDER BY kode_gejala");
  $stmt->execute([$id]);
  $selectedGejala = array_map(function($x){ return $x['kode_gejala']; }, $stmt->fetchAll());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();

  $kode_rule    = strtoupper(trim($_POST['kode_rule'] ?? ''));
  $kode_penyakit= strtoupper(trim($_POST['kode_penyakit'] ?? ''));
  $nama_rule    = trim($_POST['nama_rule'] ?? '');
  $prioritas    = (int)($_POST['prioritas'] ?? 0);
  $gejalaIn     = $_POST['gejala'] ?? [];

  // normalisasi array gejala
  $picked = [];
  if (is_array($gejalaIn)) {
    foreach ($gejalaIn as $g) {
      $g = strtoupper(trim($g));
      if ($g !== '') $picked[] = $g;
    }
  }
  $picked = array_values(array_unique($picked));

  // validasi minimal
  if (!preg_match('/^R\d{3,}$/', $kode_rule)) {
    $err = "Kode rule tidak valid. Contoh: R001, R010, R120.";
  } elseif (!preg_match('/^P\d{2}$/', $kode_penyakit)) {
    $err = "Kode penyakit tidak valid. Contoh: P01, P02, dst.";
  } elseif (count($picked) < 1) {
    $err = "Pilih minimal 1 gejala untuk rule ini.";
  } else {
    try {
      $pdo->beginTransaction();

      if ($isEdit) {
        // update header
        $stmt = $pdo->prepare("
          UPDATE tb_rule
          SET kode_rule=?, kode_penyakit=?, nama_rule=?, prioritas=?
          WHERE id_rule=?
        ");
        $stmt->execute([$kode_rule, $kode_penyakit, ($nama_rule ?: null), $prioritas, $id]);

        // reset detail
        $stmt = $pdo->prepare("DELETE FROM tb_rule_detail WHERE id_rule=?");
        $stmt->execute([$id]);

        $idRule = $id;
      } else {
        // insert header
        $stmt = $pdo->prepare("
          INSERT INTO tb_rule (kode_rule, kode_penyakit, nama_rule, prioritas)
          VALUES (?,?,?,?)
        ");
        $stmt->execute([$kode_rule, $kode_penyakit, ($nama_rule ?: null), $prioritas]);
        $idRule = (int)$pdo->lastInsertId();
      }

      // insert detail
      $stmtD = $pdo->prepare("INSERT INTO tb_rule_detail (id_rule, kode_gejala) VALUES (?, ?)");
      foreach ($picked as $kg) {
        $stmtD->execute([$idRule, $kg]);
      }

      $pdo->commit();

      header("Location: rules.php?msg=Rule berhasil disimpan");
      exit;

    } catch (Exception $e) {
      $pdo->rollBack();

      // kode_rule unik → duplicate akan masuk sini
      $err = "Gagal menyimpan rule. Kemungkinan kode_rule duplikat atau ada gejala yang tidak valid.";
    }
  }

  // jika error, kembalikan nilai ke form
  $form['kode_rule'] = $kode_rule;
  $form['kode_penyakit'] = $kode_penyakit;
  $form['nama_rule'] = $nama_rule;
  $form['prioritas'] = $prioritas;
  $selectedGejala = $picked;
}

$selectedSet = array_fill_keys($selectedGejala, true);
?>

<div class="card card-glass p-4 mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h4 class="fw-bold mb-1"><?= $isEdit ? "Edit Rule" : "Tambah Rule" ?></h4>
      <div class="text-muted-soft small">Simpan rule header + daftar gejala (rule detail) dalam satu transaksi.</div>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-light" href="rules.php">← Kembali</a>
    </div>
  </div>

  <?php if ($err): ?>
    <div class="alert alert-danger mt-3"><?= htmlspecialchars($err) ?></div>
  <?php endif; ?>
</div>

<form method="post">
  <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

  <div class="row g-4">
    <div class="col-lg-5">
      <div class="card card-glass p-4">
        <h5 class="fw-semibold mb-3">Rule Header</h5>

        <div class="mb-3">
          <label class="form-label text-soft">Kode Rule</label>
          <input class="form-control" name="kode_rule" value="<?= htmlspecialchars($form['kode_rule']) ?>"
                 placeholder="R001" required>
          <div class="small-hint mt-1">Format disarankan: R001, R010, R120 ...</div>
        </div>

        <div class="mb-3">
          <label class="form-label text-soft">Penyakit / Hama</label>
          <select class="form-select" name="kode_penyakit" required>
            <option value="">-- Pilih --</option>
            <?php foreach ($penyakitList as $p): ?>
              <option value="<?= htmlspecialchars($p['kode_penyakit']) ?>"
                <?= ($form['kode_penyakit'] === $p['kode_penyakit']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['kode_penyakit']) ?> — <?= htmlspecialchars($p['nama_penyakit']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label text-soft">Nama Rule (opsional)</label>
          <input class="form-control" name="nama_rule" value="<?= htmlspecialchars($form['nama_rule'] ?? '') ?>"
                 placeholder="Contoh: Karat (inti): uredinia + serbuk karat">
        </div>

        <div class="mb-3">
          <label class="form-label text-soft">Prioritas</label>
          <input class="form-control" type="number" name="prioritas" value="<?= (int)$form['prioritas'] ?>"
                 min="0" max="99">
          <div class="small-hint mt-1">Makin besar = makin diutamakan saat konflik kandidat.</div>
        </div>

        <button class="btn btn-primary w-100">Simpan Rule</button>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card card-glass p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
          <div>
            <h5 class="fw-semibold mb-1">Rule Detail (Pilih Gejala)</h5>
            <div class="text-muted-soft small">Centang gejala yang menjadi premis IF pada rule ini.</div>
          </div>
          <div style="min-width:260px;">
            <input id="q" class="form-control" placeholder="Cari kode gejala / kata kunci...">
          </div>
        </div>

        <div class="small-hint mb-2">Gejala terpilih: <b id="cnt">0</b></div>

        <div id="list" class="row g-2" style="max-height:520px; overflow:auto;">
          <?php foreach ($gejalaList as $g): ?>
            <?php
              $kg = $g['kode_gejala'];
              $checked = isset($selectedSet[$kg]);
            ?>
            <div class="col-12 item">
              <label class="w-100 kpill d-flex gap-2 align-items-start" style="border-radius:12px;">
                <input class="form-check-input mt-1" type="checkbox" name="gejala[]"
                       value="<?= htmlspecialchars($kg) ?>" <?= $checked ? 'checked' : '' ?>>
                <div>
                  <div class="fw-semibold"><?= htmlspecialchars($kg) ?></div>
                  <div class="text-soft" style="font-size:.92rem;"><?= htmlspecialchars($g['gejala']) ?></div>
                </div>
              </label>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="small-hint mt-3">
          Saran: untuk diagnosis bertahap, rule yang baik biasanya punya 2–4 gejala inti (tidak terlalu panjang).
        </div>
      </div>
    </div>
  </div>
</form>

<script>
  const q = document.getElementById('q');
  const items = document.querySelectorAll('#list .item');
  const cnt = document.getElementById('cnt');

  function updateCount(){
    cnt.textContent = document.querySelectorAll('input[name="gejala[]"]:checked').length;
  }
  updateCount();
  document.addEventListener('change', (e)=>{
    if (e.target && e.target.name === 'gejala[]') updateCount();
  });

  q.addEventListener('input', () => {
    const s = q.value.toLowerCase();
    for (const it of items) {
      it.style.display = it.innerText.toLowerCase().includes(s) ? '' : 'none';
    }
  });
</script>

<?php require __DIR__ . "/_footer.php"; ?>
