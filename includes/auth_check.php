<?php
// Check if user is logged in
// If not, redirect to login page

session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['email'])) {
    header("Location: /Task1_Puresoft/article_system/auth/login.php");
    exit();
}
?>
