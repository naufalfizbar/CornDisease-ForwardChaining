<?php
require __DIR__ . "/_header.php";

$msg = $_GET['msg'] ?? null;
$err = $_GET['err'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $action = $_POST['action'] ?? '';

  if ($action === 'delete') {
    $id = (int)($_POST['id_rule'] ?? 0);
    if ($id <= 0) {
      header("Location: rules.php?err=ID tidak valid");
      exit;
    }

    try {
      // Jika FK tb_rule_detail ON DELETE CASCADE, detail akan ikut terhapus otomatis.
      $stmt = $pdo->prepare("DELETE FROM tb_rule WHERE id_rule = ?");
      $stmt->execute([$id]);

      header("Location: rules.php?msg=Rule berhasil dihapus");
      exit;
    } catch (Exception $e) {
      // kemungkinan: masih dipakai relasi lain / FK schema berbeda
      header("Location: rules.php?err=Gagal hapus rule. Pastikan rule tidak terkunci FK atau schema ON DELETE sudah benar.");
      exit;
    }
  }
}

$csrf = csrf_token();

// ambil semua rule + nama penyakit + jumlah gejala
$sql = "
  SELECT r.id_rule, r.kode_rule, r.kode_penyakit, r.nama_rule, r.prioritas,
         p.nama_penyakit,
         COUNT(d.id_detail) AS jml_gejala
  FROM tb_rule r
  JOIN tb_penyakit p ON p.kode_penyakit = r.kode_penyakit
  LEFT JOIN tb_rule_detail d ON d.id_rule = r.id_rule
  GROUP BY r.id_rule
  ORDER BY r.prioritas DESC, r.kode_rule ASC
";
$rows = $pdo->query($sql)->fetchAll();
?>

<div class="card card-glass p-4 mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h4 class="fw-bold mb-1">Kelola Aturan (Rule)</h4>
      <div class="text-muted-soft small">Tambah/edit rule header + daftar gejala rule.</div>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-primary" href="rule_form.php">+ Tambah Rule</a>
    </div>
  </div>

  <?php if ($msg): ?>
    <div class="alert alert-success mt-3"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>
  <?php if ($err): ?>
    <div class="alert alert-danger mt-3"><?= htmlspecialchars($err) ?></div>
  <?php endif; ?>

  <div class="mt-3" style="max-width:420px;">
    <input id="q" class="form-control" placeholder="Cari kode rule / penyakit / kata kunci...">
  </div>
</div>

<div class="card card-glass p-4">
  <div class="table-responsive">
    <table id="t" class="table table-darksoft align-middle mb-0">
      <thead>
        <tr>
          <th>ID</th>
          <th>Kode Rule</th>
          <th>Penyakit</th>
          <th>Nama Rule</th>
          <th>Prioritas</th>
          <th>Jumlah Gejala</th>
          <th style="width:180px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= (int)$r['id_rule'] ?></td>
            <td><b><?= htmlspecialchars($r['kode_rule']) ?></b></td>
            <td><?= htmlspecialchars($r['kode_penyakit']) ?> — <?= htmlspecialchars($r['nama_penyakit']) ?></td>
            <td><?= htmlspecialchars($r['nama_rule'] ?? '-') ?></td>
            <td><?= (int)$r['prioritas'] ?></td>
            <td><?= (int)$r['jml_gejala'] ?></td>
            <td class="d-flex gap-2">
              <a class="btn btn-sm btn-outline-light" href="rule_form.php?id=<?= (int)$r['id_rule'] ?>">Edit</a>

              <form method="post" onsubmit="return confirm('Hapus rule ini?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id_rule" value="<?= (int)$r['id_rule'] ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="small-hint mt-3">
    Catatan: penghapusan rule akan menghapus detail gejala rule jika FK <b>ON DELETE CASCADE</b> aktif.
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
