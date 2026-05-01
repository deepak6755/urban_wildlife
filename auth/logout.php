<?php
// logout.php - Destroy session and logout
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_destroy();
header("Location: login.php");
exit();
?>