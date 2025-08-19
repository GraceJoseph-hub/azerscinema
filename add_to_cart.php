<?php
session_start();
include("admin/connect.php");

header('Content-Type: application/json');

error_log("ADD_TO_CART.PHP - Session ID: " . session_id());
error_log("ADD_TO_CART.PHP - Current Cart: " . print_r($_SESSION['cart'] ?? 'No cart', true));

$response = [
    'success' => false,
    'message' => 'Unknown error',
    'cartCount' => 0
];

try {
    if (!$connection) {
        throw new Exception('Database connection failed');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
        $item_type = $_POST['item_type'] ?? null;
        $package_type = $_POST['package_type'] ?? null;

        // Normalize item type (accept both 'movie' and 'movies')
        $normalized_type = strtolower($item_type);
        if ($normalized_type === 'movie') {
            $normalized_type = 'movies';
        }

        error_log("ADD_TO_CART.PHP - Received request to add item. ID: $item_id, Type: $item_type (Normalized: $normalized_type)");

        // Validate input
        if (!$item_id) {
            throw new Exception('Invalid item ID');
        }

        if (!in_array($normalized_type, ['movies', 'package'])) {
            throw new Exception('Invalid item type');
        }

        // Initialize cart if not exists
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [
                'movies' => [],
                'packages' => []
            ];
            error_log("ADD_TO_CART.PHP - Initialized new cart");
        }

        // Verify item exists in database and set cart key
        if ($normalized_type === 'movies') {
            $stmt = mysqli_prepare($connection, "SELECT id FROM showing WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $item_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if (!mysqli_fetch_assoc($result)) {
                throw new Exception('Movie not found');
            }
            $cart_key = 'movies';
        } 
        elseif ($normalized_type === 'package') {
            $stmt = mysqli_prepare($connection, "SELECT id FROM packages WHERE id = ? AND status = 1 AND is_promo_active = 1");
            mysqli_stmt_bind_param($stmt, "i", $item_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if (!mysqli_fetch_assoc($result)) {
                throw new Exception('Package not found or not active');
            }
            $cart_key = 'packages';
        }

        // Add item to cart
        if (!isset($_SESSION['cart'][$cart_key][$item_id])) {
            $_SESSION['cart'][$cart_key][$item_id] = [
                'id' => $item_id,
                'type' => $normalized_type,
                'quantity' => 1,
                'added_at' => time()
            ];

            
            // Add package_type for packages
            if ($normalized_type === 'package' && $package_type) {
                $_SESSION['cart'][$cart_key][$item_id]['package_type'] = $package_type;
            }
            
            $response['success'] = true;
            $response['message'] = 'Item added to cart successfully';
            error_log("ADD_TO_CART.PHP - Added new item to cart");
        } else {
            // Item already exists, increment quantity
            $_SESSION['cart'][$cart_key][$item_id]['quantity']++;
            $response['success'] = true;
            $response['message'] = 'Item quantity updated';
            error_log("ADD_TO_CART.PHP - Incremented item quantity");
        }
        
        // Calculate total cart count (count items, not quantities)
        $cartCount = count($_SESSION['cart']['movies']) + count($_SESSION['cart']['packages']);
        
        $response['cartCount'] = $cartCount;
        error_log("ADD_TO_CART.PHP - New cart count: $cartCount");
        
    } else {
        throw new Exception('Invalid request method');
    }
} catch (Exception $e) {
    error_log("ADD_TO_CART.PHP - Error: " . $e->getMessage());
    $response['message'] = $e->getMessage();
}

error_log("ADD_TO_CART.PHP - Final Response: " . print_r($response, true));
echo json_encode($response);
?>