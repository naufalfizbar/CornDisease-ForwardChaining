<?php

require __DIR__ . "/bootstrap.php";
require __DIR__ . "/lib/auth.php";
logout_user();
header("Location: login.php");
exit;
