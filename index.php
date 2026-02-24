<?php

if (isset($_SESSION['user'])) {
  header("Location: start.php");
} else {
  header("Location: login.php");
}
exit;
