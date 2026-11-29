<?php
/*
 * logout.php - ends the session (simple version)
 */
session_start();
session_unset();                 // remove all session variables
session_destroy();               // destroy the old session

session_start();                 // start a fresh, empty session just to carry one message
session_regenerate_id(true);
$_SESSION['logged_out'] = true;  // login.php shows "You have been logged out" once, then deletes this

header('Location: login.php');
exit;