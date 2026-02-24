<?php
require __DIR__ . "/_header.php";

$msg = $err = null;
$csrf = csrf_token();

// mode edit via GET
$editKode = strtoupper(trim($_GET['edit'] ?? ''));
$editRow = null;

if ($editKode && preg_match('/^G\d{3}$/', $editKode)) {
  $st = $pdo->prepare("SELECT * FROM tb_gejala WHERE kode_gejala=?");
  $st->execute([$editKode]);
  $editRow = $st->fetch();
  if (!$editRow) $editKode = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $action = $_POST['action'] ?? '';

  if ($action === 'save') {
    $mode = $_POST['mode'] ?? 'add';
    $kode = strtoupper(trim($_POST['kode_gejala'] ?? ''));
    $gejala = trim($_POST['gejala'] ?? '');

    if (!preg_match('/^G\d{3}$/', $kode) || $gejala === '') {
      $err = "Input tidak valid. Kode: G001.. dan deskripsi gejala wajib diisi.";
    } else {
      if ($mode === 'edit') {
        $st = $pdo->prepare("UPDATE tb_gejala SET gejala=? WHERE kode_gejala=?");
        $st->execute([$gejala, $kode]);
        $msg = "Gejala berhasil diperbarui.";
      } else {
        $st = $pdo->prepare("INSERT INTO tb_gejala (kode_gejala, gejala) VALUES (?, ?)");
        try {
          $st->execute([$kode, $gejala]);
          $msg = "Gejala berhasil ditambahkan.";
        } catch (Exception $e) {
          $err = "Gagal tambah. Kemungkinan kode gejala sudah ada. Gunakan tombol Edit.";
        }
      }

      $editKode = '';
      $editRow = null;
    }
  }

  if ($action === 'delete') {
    $kode = strtoupper(trim($_POST['kode_gejala'] ?? ''));
    if (!preg_match('/^G\d{3}$/', $kode)) $err = "Kode tidak valid.";
    else {
      try {
        $st = $pdo->prepare("DELETE FROM tb_gejala WHERE kode_gejala=?");
        $st->execute([$kode]);
        $msg = "Gejala berhasil dihapus.";
        if ($editKode === $kode) { $editKode=''; $editRow=null; }
      } catch (Exception $e) {
        // FK tb_rule_detail biasanya RESTRICT
        $err = "Gagal hapus. Gejala masih dipakai pada rule (hapus dari rule dulu).";
      }
    }
  }
}

$rows = $pdo->query("SELECT * FROM tb_gejala ORDER BY kode_gejala")->fetchAll();

$form = [
  'mode' => $editRow ? 'edit' : 'add',
  'kode_gejala' => $editRow['kode_gejala'] ?? '',
  'gejala' => $editRow['gejala'] ?? '',
];
?>

<div class="card card-glass p-4 mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h4 class="fw-bold mb-1">Kelola Gejala</h4>
      <div class="text-muted-soft small">Tambah / edit / hapus gejala. Penghapusan ditolak jika gejala masih dipakai rule.</div>
    </div>
    <?php if ($editRow): ?>
      <a class="btn btn-outline-light" href="gejala.php">Batal Edit</a>
    <?php endif; ?>
  </div>

  <?php if ($msg): ?><div class="alert alert-success mt-3"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger mt-3"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <form method="post" class="row g-3 mt-1">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="mode" value="<?= htmlspecialchars($form['mode']) ?>">

    <div class="col-md-2">
      <label class="form-label text-soft">Kode</label>
      <input class="form-control" name="kode_gejala" value="<?= htmlspecialchars($form['kode_gejala']) ?>"
             placeholder="G001" <?= $editRow ? 'readonly' : 'required' ?>>
      <div class="small-hint mt-1"><?= $editRow ? "Kode tidak bisa diubah saat edit." : "Format: G001, G002, dst." ?></div>
    </div>

    <div class="col-md-10">
      <label class="form-label text-soft">Deskripsi Gejala</label>
      <textarea class="form-control" name="gejala" rows="2" required
                placeholder="Contoh: daun berlubang, bercak berwarna coklat, dll..."><?= htmlspecialchars($form['gejala']) ?></textarea>
    </div>

    <div class="col-12 d-flex gap-2">
      <button class="btn btn-primary"><?= $editRow ? "Update" : "Tambah" ?></button>
      <?php if ($editRow): ?>
        <a class="btn btn-outline-light" href="gejala.php">Batal</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="card card-glass p-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h5 class="fw-semibold mb-0">Daftar Gejala</h5>
    <div style="min-width:280px;">
      <input id="q" class="form-control" placeholder="Cari Gxxx atau kata kunci...">
    </div>
  </div>

  <div class="table-responsive">
    <table id="t" class="table table-darksoft align-middle mb-0">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Gejala</th>
          <th style="width:180px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><b><?= htmlspecialchars($r['kode_gejala']) ?></b></td>
            <td><?= htmlspecialchars($r['gejala']) ?></td>
            <td class="d-flex gap-2">
              <a class="btn btn-sm btn-outline-light"
                 href="gejala.php?edit=<?= urlencode($r['kode_gejala']) ?>">Edit</a>

              <form method="post" onsubmit="return confirm('Hapus gejala ini?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="kode_gejala" value="<?= htmlspecialchars($r['kode_gejala']) ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="small-hint mt-3">
    Jika gagal hapus, artinya gejala masih dipakai di rule. Edit rule dulu untuk melepas gejala tersebut.
  </div>
</div>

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

<?php require __DIR__ . "/_footer.php"; ?>
