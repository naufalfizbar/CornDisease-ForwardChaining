<?php
require __DIR__ . "/bootstrap.php";
require __DIR__ . "/db.php";
require __DIR__ . "/lib/auth.php";
require __DIR__ . "/lib/functions.php";

// kalau sudah login, langsung ke start/admin
if (isset($_SESSION['user'])) {
  $role = $_SESSION['user']['role'] ?? 'user';
  header("Location: " . ($role === 'admin' ? "admin/index.php" : "start.php"));
  exit;
}

function is_safe_next(string $next): bool {
  if ($next === '') return false;
  if (strpos($next, '://') !== false) return false;
  if (strpos($next, '//') === 0) return false;
  if (strpos($next, "\0") !== false) return false;
  if (strpos($next, '..') !== false) return false;
  return true;
}

$next = $_GET['next'] ?? ($_POST['next'] ?? '');
$next = is_string($next) ? trim($next) : '';
if (!is_safe_next($next)) $next = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nama  = trim($_POST['nama'] ?? '');
  $email = strtolower(trim($_POST['email'] ?? ''));
  $pass  = $_POST['password'] ?? '';
  $pass2 = $_POST['password2'] ?? '';

  if ($nama === '' || $email === '' || strlen($pass) < 6) {
    $err = "Input tidak valid. Nama wajib, email wajib, password minimal 6 karakter.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $err = "Format email tidak valid.";
  } elseif ($pass !== $pass2) {
    $err = "Konfirmasi password tidak sama.";
  } else {
    $stmt = $pdo->prepare("SELECT id_user FROM tb_users WHERE email=? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
      $err = "Email sudah terdaftar. Silakan login.";
    } else {
      $hash = password_hash($pass, PASSWORD_BCRYPT);
      $stmt = $pdo->prepare("INSERT INTO tb_users (nama,email,password_hash,role) VALUES (?,?,?, 'user')");
      $stmt->execute([$nama, $email, $hash]);

      // auto-login setelah daftar
      $stmt2 = $pdo->prepare("SELECT * FROM tb_users WHERE email=? LIMIT 1");
      $stmt2->execute([$email]);
      $u = $stmt2->fetch(PDO::FETCH_ASSOC);
      if ($u) login_user($u);

      if ($next !== '') header("Location: ".$next);
      else header("Location: start.php");
      exit;
    }
  }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Daftar — Sistem Pakar Jagung</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">

  <style>
    .auth-shell{ min-height:100vh; display:grid; place-items:center; padding:24px 12px; }
    .auth-wrap{ width:100%; max-width:980px; }
    .auth-card{ overflow:hidden; border-radius:18px; }
    .auth-left{
      height:100%;
      background:
        radial-gradient(600px 260px at 20% 10%, rgba(37,99,235,.32), transparent 60%),
        radial-gradient(560px 260px at 90% 30%, rgba(34,197,94,.18), transparent 60%),
        linear-gradient(135deg, rgba(255,255,255,.08), rgba(255,255,255,.03));
      border-right: 1px solid rgba(255,255,255,.10);
    }
    .auth-bullet{
      display:flex; gap:.6rem; align-items:flex-start;
      padding:.65rem .75rem;
      border-radius:14px;
      border:1px solid rgba(255,255,255,.12);
      background: rgba(255,255,255,.05);
    }
    .auth-bullet .ic{
      width:34px; height:34px; border-radius:12px;
      display:grid; place-items:center;
      border:1px solid rgba(255,255,255,.14);
      background: rgba(255,255,255,.06);
      flex:0 0 auto;
    }
    .form-control::placeholder{ color: rgba(255,255,255,.55); }
    .input-group-text{
      background: rgba(255,255,255,.06);
      border: 1px solid rgba(255,255,255,.14);
      color: rgba(255,255,255,.85);
    }
    .btn-primary{
      background: linear-gradient(135deg, rgba(37,99,235,.95), rgba(37,99,235,.65));
      border:none;
    }
    .btn-primary:hover{ filter: brightness(1.05); }
  </style>
</head>

<body class="text-white">
  <div class="auth-shell">
    <div class="auth-wrap">
      <div class="card card-glass auth-card">
        <div class="row g-0">
          <!-- LEFT PANEL -->
          <div class="col-lg-6 d-none d-lg-block">
            <div class="auth-left p-4 p-xl-5 h-100">
              <div class="d-flex align-items-center gap-2 mb-4">
                <div class="kpill">🌽</div>
                <div>
                  <div class="fw-bold" style="color:#e0f2fe;">Sistem Pakar Jagung</div>
                  <div class="text-muted-soft small">Buat akun untuk konsultasi & riwayat</div>
                </div>
              </div>

              <h2 class="fw-bold mb-2" style="color:#e0f2fe;">Daftar dalam 1 menit</h2>
              <p class="text-soft mb-4">
                Akun user digunakan untuk menyimpan riwayat konsultasi per pengguna dan memudahkan akses kembali.
              </p>

              <div class="d-grid gap-2">
                <div class="auth-bullet">
                  <div class="ic">🧾</div>
                  <div>
                    <div class="fw-semibold">Riwayat pribadi</div>
                    <div class="text-muted-soft small">Hasil konsultasi tersimpan per akun.</div>
                  </div>
                </div>
                <div class="auth-bullet">
                  <div class="ic">⚡</div>
                  <div>
                    <div class="fw-semibold">Diagnosa bertahap</div>
                    <div class="text-muted-soft small">Gejala ditanya satu per satu sampai menyempit.</div>
                  </div>
                </div>
                <div class="auth-bullet">
                  <div class="ic">🔒</div>
                  <div>
                    <div class="fw-semibold">Aman untuk akses</div>
                    <div class="text-muted-soft small">Password disimpan dalam bentuk hash.</div>
                  </div>
                </div>
              </div>

              <div class="mt-4 small-hint">
                Tips: gunakan password minimal 6 karakter dan email aktif.
              </div>
            </div>
          </div>

          <!-- RIGHT PANEL -->
          <div class="col-lg-6">
            <div class="p-4 p-xl-5">
              <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                  <h3 class="fw-bold mb-1">Daftar User</h3>
                  <div class="text-muted-soft small">Buat akun untuk melanjutkan.</div>
                </div>
                <span class="kpill d-lg-none">🌽 Jagung Expert</span>
              </div>

              <?php if(!empty($err)): ?>
                <div class="alert alert-danger"><?= h($err) ?></div>
              <?php endif; ?>

              <form method="post" class="d-grid gap-3 mt-3">
                <input type="hidden" name="next" value="<?= h($next) ?>">

                <div>
                  <label class="form-label text-soft">Nama</label>
                  <input class="form-control" name="nama" placeholder="Contoh: Budi" required value="<?= h($_POST['nama'] ?? '') ?>">
                </div>

                <div>
                  <label class="form-label text-soft">Email</label>
                  <input class="form-control" name="email" type="email" placeholder="contoh@email.com" required value="<?= h($_POST['email'] ?? '') ?>">
                </div>

                <div>
                  <label class="form-label text-soft">Password</label>
                  <div class="input-group">
                    <input id="pw" class="form-control" name="password" type="password" placeholder="Minimal 6 karakter" required>
                    <button class="btn btn-outline-light" type="button" id="togglePw">Lihat</button>
                  </div>
                </div>

                <div>
                  <label class="form-label text-soft">Ulangi Password</label>
                  <div class="input-group">
                    <input id="pw2" class="form-control" name="password2" type="password" placeholder="Ulangi password" required>
                    <button class="btn btn-outline-light" type="button" id="togglePw2">Lihat</button>
                  </div>
                  <div class="small-hint mt-2">Pastikan password dan konfirmasi sama.</div>
                </div>

                <button class="btn btn-primary btn-lg fw-semibold">Daftar</button>

                <div class="d-flex flex-wrap gap-2">
                  <a class="btn btn-outline-light flex-fill" href="login.php<?= $next ? ('?next='.urlencode($next)) : '' ?>">Sudah punya akun? Login</a>
                  <a class="btn btn-outline-light flex-fill" href="start.php">Kembali</a>
                </div>

                <div class="text-muted-soft small mt-2">
                  Setelah daftar, kamu akan otomatis login dan diarahkan ke halaman konsultasi.
                </div>
              </form>

              <hr class="hr-soft my-4">

              <div class="small-hint">
                Jika muncul redirect berulang setelah perubahan session, hapus cookies untuk <b>localhost</b> lalu coba lagi.
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="text-center text-muted-soft small mt-3">
        © <?= date('Y') ?> Sistem Pakar Jagung • Forward Chaining
      </div>
    </div>
  </div>

  <script>
    const pw = document.getElementById('pw');
    const pw2 = document.getElementById('pw2');
    const b1 = document.getElementById('togglePw');
    const b2 = document.getElementById('togglePw2');

    b1.addEventListener('click', () => {
      const isPw = pw.type === 'password';
      pw.type = isPw ? 'text' : 'password';
      b1.textContent = isPw ? 'Sembunyi' : 'Lihat';
    });

    b2.addEventListener('click', () => {
      const isPw = pw2.type === 'password';
      pw2.type = isPw ? 'text' : 'password';
      b2.textContent = isPw ? 'Sembunyi' : 'Lihat';
    });
  </script>
</body>
</html>
