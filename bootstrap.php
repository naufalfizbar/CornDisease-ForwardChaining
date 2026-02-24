<?php
// bootstrap.php

if (session_status() === PHP_SESSION_NONE) {
  session_name('JAGUNGSESSID');
  session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/jagung-expert',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => false,
  ]);
  session_start();
}
