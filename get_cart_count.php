<?php
session_start();
header('Content-Type: application/json');

// Initialize count
$count = 0;

if (isset($_SESSION['cart'])) {
    // Count only movies and packages (not quantities)
    $count += isset($_SESSION['cart']['movies']) ? count($_SESSION['cart']['movies']) : 0;
    $count += isset($_SESSION['cart']['packages']) ? count($_SESSION['cart']['packages']) : 0;
    
    // Debug logging
    error_log("GET_CART_COUNT - Movies: " . (isset($_SESSION['cart']['movies']) ? count($_SESSION['cart']['movies']) : 0));
    error_log("GET_CART_COUNT - Packages: " . (isset($_SESSION['cart']['packages']) ? count($_SESSION['cart']['packages']) : 0));
    error_log("GET_CART_COUNT - Total: $count");
}

echo json_encode(['count' => $count]);
?>