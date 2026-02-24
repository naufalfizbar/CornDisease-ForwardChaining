<?php require __DIR__ . "/_header.php";

$c1 = $pdo->query("SELECT COUNT(*) c FROM tb_users")->fetch()['c'];
$c2 = $pdo->query("SELECT COUNT(*) c FROM tb_penyakit")->fetch()['c'];
$c3 = $pdo->query("SELECT COUNT(*) c FROM tb_gejala")->fetch()['c'];
$c4 = $pdo->query("SELECT COUNT(*) c FROM tb_rule")->fetch()['c'];
?>
<div class="card card-glass p-4">
  <h3 class="fw-bold mb-3">Ringkasan</h3>
  <div class="row g-3">
    <div class="col-md-3"><div class="card card-glass p-3">Users/Admin<br><b><?= (int)$c1 ?></b></div></div>
    <div class="col-md-3"><div class="card card-glass p-3">Penyakit<br><b><?= (int)$c2 ?></b></div></div>
    <div class="col-md-3"><div class="card card-glass p-3">Gejala<br><b><?= (int)$c3 ?></b></div></div>
    <div class="col-md-3"><div class="card card-glass p-3">Rule<br><b><?= (int)$c4 ?></b></div></div>
  </div>
</div>
<?php require __DIR__ . "/_footer.php"; ?>
