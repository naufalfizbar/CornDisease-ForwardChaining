<?php
function require_login() {
  if (isset($_SESSION['user'])) return;

  $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
  $self = basename($path);

  // penting: jangan redirect kalau sudah di login/register
  if ($self === 'login.php' || $self === 'register.php') return;

  $next = urlencode($_SERVER['REQUEST_URI'] ?? 'start.php');
  header("Location: login.php?next=".$next);
  exit;
}



function require_admin() {
  require_login();
  if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit("403 Forbidden");
  }
}

function login_user(array $u) {
  session_regenerate_id(true);
  $_SESSION['user'] = [
    'id_user' => (int)$u['id_user'],
    'nama' => $u['nama'],
    'email' => $u['email'],
    'role' => $u['role'],
  ];
}

function logout_user() {
  $_SESSION = [];
  session_destroy();
}

function csrf_token(): string {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
  return $_SESSION['csrf'];
}

function csrf_check(): void {
  $t = $_POST['csrf'] ?? '';
  if (!$t || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
    http_response_code(419);
    exit("CSRF token invalid.");
  }
}
