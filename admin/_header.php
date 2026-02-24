<?php
if (session_status() === PHP_SESSION_NONE) 
require __DIR__ . "/../bootstrap.php";
require __DIR__ . "/../db.php";
require __DIR__ . "/../lib/auth.php";
require __DIR__ . "/../lib/functions.php";
require_admin();
?>
<!doctype html><html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="/jagung-expert/assets/style.css" rel="stylesheet">
<title>Admin</title></head>
<body class="text-white">
<nav class="navbar navbar-glass">
  <div class="container">
    <a class="navbar-brand fw-bold text-white" href="/jagung-expert/admin/index.php">🛠️ Admin Panel</a>
    <div class="d-flex gap-2">
      <a class="btn btn-sm btn-outline-light" href="/jagung-expert/start.php">Web</a>
      <a class="btn btn-sm btn-outline-light" href="/jagung-expert/logout.php">Logout</a>
    </div>
  </div>
</nav>
<main class="container py-4">
<div class="d-flex flex-wrap gap-2 mb-3">
  <!-- <a class="btn btn-outline-light btn-sm" href="users.php">Kelola Admin/User</a> -->
  <a class="btn btn-outline-light btn-sm" href="penyakit.php">Kelola Penyakit</a>
  <a class="btn btn-outline-light btn-sm" href="gejala.php">Kelola Gejala</a>
  <a class="btn btn-outline-light btn-sm" href="rules.php">Kelola Aturan</a>
</div>
