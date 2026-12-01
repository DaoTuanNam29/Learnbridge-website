<?php
// Database settings (local server: no password)
$host   = "localhost";
$user   = "root";
$pwd    = "";
$sql_db = "learnbridge";

// PHP 8.1+ makes mysqli throw exceptions by default, which would show a fatal error
// instead of reaching our "if (!$conn)" checks. Turn that off for the whole site.
mysqli_report(MYSQLI_REPORT_OFF);