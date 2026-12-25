<?php
// logout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
unset($_SESSION['bakery_user']);
header('Location: login.php');
exit;
