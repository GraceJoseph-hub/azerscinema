<?php
session_start();

// Only unset authentication-related session variables
unset($_SESSION['user_id']);
unset($_SESSION['user_name']);
unset($_SESSION['user_email']);

// Keep cart data intact - don't touch $_SESSION['cart']

// Redirect to login page
header("Location: login.php");
exit;
?>