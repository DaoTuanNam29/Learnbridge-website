<?php
session_start();
session_unset();
session_destroy();

session_regenerate_id(true);
$_SESSION['logged_out'] = true;

header('Location: login.php');
exit;