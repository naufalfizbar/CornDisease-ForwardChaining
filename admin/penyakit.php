<?php
require __DIR__ . "/_header.php";

$msg = $err = null;
$csrf = csrf_token();

// mode edit via GET
$editKode = strtoupper(trim($_GET['edit'] ?? ''));
$editRow = null;

if ($editKode && preg_match('/^P\d{2}$/', $editKode)) {
  $st = $pdo->prepare("SELECT * FROM tb_penyakit WHERE kode_penyakit=?");
  $st->execute([$editKode]);
  $editRow = $st->fetch();
  if (!$editRow) $editKode = '';
}

// handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $action = $_POST['action'] ?? '';

  if ($action === 'save') {
    $mode = $_POST['mode'] ?? 'add'; // add|edit
    $kode = strtoupper(trim($_POST['kode_penyakit'] ?? ''));
    $nama = trim($_POST['nama_penyakit'] ?? '');
    $penyebab = trim($_POST['penyebab'] ?? '');
    $solusi = trim($_POST['solusi'] ?? '');

    if (!preg_match('/^P\d{2}$/', $kode) || $nama === '') {
      $err = "Input tidak valid. Kode: P01, P02, dst dan nama wajib diisi.";
    } else {
      if ($mode === 'edit') {
        $st = $pdo->prepare("
          UPDATE tb_penyakit
          SET nama_penyakit = ?, penyebab = ?, solusi = ?
          WHERE kode_penyakit = ?
        ");
        $st->execute([
          $nama,
          ($penyebab === '' ? null : $penyebab),
          ($solusi === '' ? null : $solusi),
          $kode
        ]);
        $msg = "Penyakit berhasil diperbarui.";
      } else {
        // add
        $st = $pdo->prepare("
          INSERT INTO tb_penyakit (kode_penyakit, nama_penyakit, penyebab, solusi)
          VALUES (?,?,?,?)
        ");
        try {
          $st->execute([
            $kode,
            $nama,
            ($penyebab === '' ? null : $penyebab),
            ($solusi === '' ? null : $solusi)
          ]);
          $msg = "Penyakit berhasil ditambahkan.";
        } catch (Exception $e) {
          $err = "Gagal tambah. Kemungkinan kode penyakit sudah ada. Gunakan tombol Edit.";
        }
      }

      // setelah save, kembali ke mode add supaya tidak nyangkut edit
      $editKode = '';
      $editRow = null;
    }
  }

  if ($action === 'delete') {
    $kode = strtoupper(trim($_POST['kode_penyakit'] ?? ''));
    if (!preg_match('/^P\d{2}$/', $kode)) $err = "Kode tidak valid.";
    else {
      try {
        $st = $pdo->prepare("DELETE FROM tb_penyakit WHERE kode_penyakit=?");
        $st->execute([$kode]);
        $msg = "Penyakit berhasil dihapus.";
        if ($editKode === $kode) { $editKode=''; $editRow=null; }
      } catch (Exception $e) {
        $err = "Gagal hapus. Pastikan tidak terkunci relasi.";
      }
    }
  }
}

// list
$rows = $pdo->query("SELECT * FROM tb_penyakit ORDER BY kode_penyakit")->fetchAll();

// nilai default form
$form = [
  'mode' => $editRow ? 'edit' : 'add',
  'kode_penyakit' => $editRow['kode_penyakit'] ?? '',
  'nama_penyakit' => $editRow['nama_penyakit'] ?? '',
  'penyebab' => $editRow['penyebab'] ?? '',
  'solusi' => $editRow['solusi'] ?? '',
];
?>

<div class="card card-glass p-4 mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h4 class="fw-bold mb-1">Kelola Penyakit (Penyebab & Solusi)</h4>
      <div class="text-muted-soft small">Tambah / edit / hapus penyakit. Penyebab & solusi disimpan untuk ditampilkan di hasil diagnosis.</div>
    </div>
    <?php if ($editRow): ?>
      <a class="btn btn-outline-light" href="penyakit.php">Batal Edit</a>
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
      <input class="form-control" name="kode_penyakit" value="<?= htmlspecialchars($form['kode_penyakit']) ?>"
             placeholder="P01" <?= $editRow ? 'readonly' : 'required' ?>>
      <div class="small-hint mt-1"><?= $editRow ? "Kode tidak bisa diubah saat edit." : "Format: P01, P02, dst." ?></div>
    </div>

    <div class="col-md-4">
      <label class="form-label text-soft">Nama penyakit/hama</label>
      <input class="form-control" name="nama_penyakit" value="<?= htmlspecialchars($form['nama_penyakit']) ?>" required>
    </div>

    <div class="col-md-6">
      <label class="form-label text-soft">Penyebab</label>
      <textarea class="form-control" name="penyebab" rows="2"
                placeholder="Contoh: Jamur, bakteri, hama serangga, kondisi lingkungan..."><?= htmlspecialchars($form['penyebab']) ?></textarea>
    </div>

    <div class="col-12">
      <label class="form-label text-soft">Solusi / Penanganan</label>
      <textarea class="form-control" name="solusi" rows="3"
                placeholder="Tuliskan langkah penanganan yang disarankan..."><?= htmlspecialchars($form['solusi']) ?></textarea>
    </div>

    <div class="col-12 d-flex gap-2">
      <button class="btn btn-primary"><?= $editRow ? "Update" : "Tambah" ?></button>
      <?php if ($editRow): ?>
        <a class="btn btn-outline-light" href="penyakit.php">Batal</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="card card-glass p-4">
  <h5 class="fw-semibold mb-3">Daftar Penyakit</h5>
  <div class="table-responsive">
    <table class="table table-darksoft align-middle mb-0">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama</th>
          <th>Penyebab</th>
          <th>Solusi</th>
          <th style="width:180px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><b><?= htmlspecialchars($r['kode_penyakit']) ?></b></td>
            <td><?= htmlspecialchars($r['nama_penyakit']) ?></td>
            <td><?= htmlspecialchars($r['penyebab'] ?? '-') ?></td>
            <td><?= htmlspecialchars($r['solusi'] ?? '-') ?></td>
            <td class="d-flex gap-2">
              <a class="btn btn-sm btn-outline-light"
                 href="penyakit.php?edit=<?= urlencode($r['kode_penyakit']) ?>">Edit</a>

              <form method="post" onsubmit="return confirm('Hapus penyakit ini?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="kode_penyakit" value="<?= htmlspecialchars($r['kode_penyakit']) ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . "/_footer.php"; ?>
