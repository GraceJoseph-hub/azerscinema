<?php
session_start();

error_log("Raw cart data from session: " . print_r($_SESSION['cart'], true));
include("admin/connect.php");

// Initialize cart from session (remove cookie logic if not needed)
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = ['movies' => [], 'packages' => []];
} else {
    if (!isset($_SESSION['cart']['movies']) || !is_array($_SESSION['cart']['movies'])) {
        $_SESSION['cart']['movies'] = [];
    }
    if (!isset($_SESSION['cart']['packages']) || !is_array($_SESSION['cart']['packages'])) {
        $_SESSION['cart']['packages'] = [];
    }
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'checkout.php';
    header("Location: registration.php");
    exit();
}

function getMovieById($id, $connection) {
    $stmt = mysqli_prepare($connection, "SELECT * FROM showing WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $movie = mysqli_fetch_assoc($result);
    if ($movie) {
        $movie['price'] = floatval($movie['price']);
    }
    return $movie;
}

function getPackageById($id, $connection) {
    $stmt = mysqli_prepare($connection, "SELECT * FROM packages WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $package = mysqli_fetch_assoc($result);
    if ($package) {
        $package['price'] = floatval($package['price']);
    }
    return $package;
}

// Calculate total price and prepare order items
$totalItems = 0;
$total = 0;
$orderItems = [];
$hasMovies = false;
$hasPackages = false;

// Process movies in cart
foreach ($_SESSION['cart']['movies'] as $id => $item) {
    error_log("Processing movie ID: $id, Item: " . print_r($item, true));
    $movie = getMovieById($id, $connection);
    if ($movie) {
        $hasMovies = true;
        // Use quantity from cart, default to 1 only if not set
        $quantity = isset($item['quantity']) && is_numeric($item['quantity']) ? max(1, intval($item['quantity'])) : 1;
        $itemTotal = $movie['price'] * $quantity;
        $total += $itemTotal;
        $totalItems += $quantity;
        $orderItems[] = [
            'type' => 'movie',
            'item' => $movie,
            'quantity' => $quantity,
            'subtotal' => $itemTotal,
            'cart_item' => $item
        ];
        error_log("Movie ID: $id, Quantity: $quantity, Subtotal: $itemTotal");
    } else {
        error_log("Movie ID: $id not found, removing from cart");
        unset($_SESSION['cart']['movies'][$id]);
    }
}

// Process packages in cart
foreach ($_SESSION['cart']['packages'] as $id => $item) {
    error_log("Processing package ID: $id, Item: " . print_r($item, true));
    $package = getPackageById($id, $connection);
    if ($package) {
        $hasPackages = true;
        // Use quantity from cart, default to 1 only if not set
        $quantity = isset($item['quantity']) && is_numeric($item['quantity']) ? max(1, intval($item['quantity'])) : 1;
        $itemTotal = $package['price'] * $quantity;
        $total += $itemTotal;
        $totalItems += $quantity;
        $orderItems[] = [
            'type' => 'package',
            'item' => $package,
            'quantity' => $quantity,
            'subtotal' => $itemTotal,
            'cart_item' => $item
        ];
        error_log("Package ID: $id, Quantity: $quantity, Subtotal: $itemTotal");
    } else {
        error_log("Package ID: $id not found, removing from cart");
        unset($_SESSION['cart']['packages'][$id]);
    }
}

error_log("Final totals - Items: $totalItems, Amount: $total");

// Handle form submission for purchase
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_purchase'])) {
    $cinema_location = "Asese";
    $user_id = $_SESSION['user_id'];

    if (empty($orderItems)) {
        $error = "Your cart is empty. Cannot proceed to checkout.";
    } else {
        mysqli_begin_transaction($connection);
        try {
            $stmt_order = mysqli_prepare(
                $connection,
                "INSERT INTO orders (user_id, total_amount, cinema_location, status, created_at) 
                 VALUES (?, ?, ?, 'pending', NOW())"
            );
            mysqli_stmt_bind_param($stmt_order, "ids", $user_id, $total, $cinema_location);
            mysqli_stmt_execute($stmt_order);
            $order_id = mysqli_insert_id($connection);

            $stmt_order_item = mysqli_prepare(
                $connection,
                "INSERT INTO order_items (order_id, movie_id, package_id, quantity, price, subtotal, item_type) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($orderItems as $item) {
                $movie_id = $item['type'] == 'movie' ? $item['item']['id'] : null;
                $package_id = $item['type'] == 'package' ? $item['item']['id'] : null;
                $item_type = $item['type'];
                $quantity = $item['quantity'];
                $price = $item['item']['price'];
                $subtotal = $item['subtotal'];

                mysqli_stmt_bind_param(
                    $stmt_order_item,
                    "iiiidds",
                    $order_id,
                    $movie_id,
                    $package_id,
                    $quantity,
                    $price,
                    $subtotal,
                    $item_type
                );
                mysqli_stmt_execute($stmt_order_item);
            }

            mysqli_commit($connection);
            $_SESSION['pending_order_id'] = $order_id;
            $_SESSION['order_items_for_tickets'] = $orderItems;
            $_SESSION['cinema_location'] = $cinema_location;
            $success = "Order created successfully. Proceed with payment.";
        } catch (Exception $e) {
            mysqli_rollback($connection);
            $error = "Failed to create order: " . $e->getMessage();
            error_log("Order creation error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Azers Cinema - Checkout</title>
    <link rel="stylesheet" href="css/cart.css" />
    <link rel="stylesheet" href="css/navbarr.css" />
    <link rel="stylesheet" href="css/package_cart.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        .section-divider { margin: 2rem 0; border: none; border-top: 2px solid #e0e0e0; }
        .section-title { color: #ff4786; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 2px solid #ff4786; }
        .cart-section { margin-bottom: 2rem; }
    </style>
</head>
<body>
    <?php include 'navbar.php' ?>

    <main class="cart-container">
        <div class="cart-grid">
            <div class="order-summary">
                <h2>Order Summary</h2>
                <div class="order-items-wrap">
                    <?php if (!empty($orderItems)): ?>
                        <?php if ($hasMovies): ?>
                            <div class="cart-section">
                                <h3 class="section-title"><i class="fas fa-film"></i> Movies</h3>
                                <?php foreach ($orderItems as $item): ?>
                                    <?php if ($item['type'] == 'movie'): ?>
                                        <div class="movie-item">
                                            <div class="movie-img">
                                                <img src="admin/uploads/<?php echo htmlspecialchars($item['item']['image']); ?>" alt="<?php echo htmlspecialchars($item['item']['title']); ?>">
                                            </div>
                                            <div class="movie-details">
                                                <h1><?php echo htmlspecialchars($item['item']['title']); ?></h1>
                                                <p class="movie-details-text">Quantity: <strong><?php echo $item['quantity']; ?></strong></p>
                                                <p class="movie-details-text">Unit Price: ₦<?php echo number_format($item['item']['price'], 2); ?></p>
                                                <p class="movie-details-text">Subtotal: ₦<?php echo number_format($item['subtotal'], 2); ?></p>
                                                <small style="color: #666;">Debug: Cart Qty: <?php echo isset($item['cart_item']['quantity']) ? $item['cart_item']['quantity'] : 'N/A'; ?></small>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($hasPackages): ?>
                                <hr class="section-divider">
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($hasPackages): ?>
                            <div class="cart-section">
                                <h3 class="section-title"><i class="fas fa-gift"></i> Special Packages</h3>
                                <?php foreach ($orderItems as $item): ?>
                                    <?php if ($item['type'] == 'package'): ?>
                                        <div class="package-item">
                                            <img src="./admin/images/img11-edited.jpg" alt="package image" class="package-image">
                                            <div class="package-info">
                                                <div class="package-details">
                                                    <h4 style="color:#ff4786"><?php echo htmlspecialchars($item['item']['title']); ?></h4>
                                                    <?php if (!empty($item['cart_item']['package_type'])): ?>
                                                        <p style="color:#666">
                                                            <strong>Type:</strong>
                                                            <?php echo ucfirst(htmlspecialchars($item['cart_item']['package_type'])); ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    <p class="movie-details-text">Quantity: <strong><?php echo $item['quantity']; ?></strong></p>
                                                    <p style="color: #ff4786;">Unit Price: ₦<?php echo number_format($item['item']['price'], 2); ?></p>
                                                    <p style="color:#666">Subtotal: ₦<?php echo number_format($item['subtotal'], 2); ?></p>
                                                    <small style="color: #666;">Debug: Cart Qty: <?php echo isset($item['cart_item']['quantity']) ? $item['cart_item']['quantity'] : 'N/A'; ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="cart-total">
                            <hr>
                            <div class="total-amount">
                                <h4 style="color:#666">Total Items: <?php echo $totalItems; ?></h4>
                                <h4 style="color:#666">Total Amount:</h4>
                                <h3 style="color:#ff4786">₦<?php echo number_format($total, 2); ?></h3>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-cart-message">
                            <i class="fas fa-shopping-cart fa-4x"></i>
                            <h3>Your cart is empty</h3>
                            <a href="index.php" class="btn btn-primary">Browse Movies & Packages</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="checkout-form">
                <h2>Checkout Details</h2>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                <form id="checkoutForm" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Cinema Location</label>
                        <input type="text" class="form-control" value="Asese" readonly>
                        <input type="hidden" id="cinema_location" name="cinema_location" value="Asese">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control email123" value="<?php echo isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email']) : '' ?>" required>
                    </div>
                    <div class="payment-section">
                        <h3>Payment Summary</h3>
                        <div class="payment-details">
                            <p><strong>Total Amount: ₦<span id="displayTotal"><?php echo number_format($total, 2); ?></span></strong></p>
                            <p><small>You will be redirected to our secure payment page</small></p>
                        </div>
                        <?php if (!empty($orderItems)): ?>
                            <button type="submit" name="confirm_purchase" id="submitBtn" class="proceedtocheckout">
                                Proceed to Payment
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
                <?php if (!empty($orderItems)): ?>
                    <div class="d-flex justify-content-center gap-3 mt-3">
                        <a href="cart.php" class="continueshopping">Back to Cart</a>
                        <a href="index.php" class="continueshopping">Continue Shopping</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://js.paystack.co/v1/inline.js"></script>
    <script>
        $(document).ready(function() {
            $('#checkoutForm').on('submit', function(e) {
                e.preventDefault();
                var email = $('.email123').val();
                var amount = <?php echo $total; ?>;
                var currency = 'NGN';

                if (!email) {
                    alert('Please enter your email address');
                    return;
                }

                var formData = $(this).serialize() + '&confirm_purchase=1';
                $.post('checkout.php', formData, function(response) {
                    var str = Math.floor(Math.random() * 100) + 2 + "" + new Date().getTime() + Math.floor(Math.random() * 100) + 2 + (Math.random().toString(36).replace(/[^a-zA-Z]+/g, '').substr(0, 5));
                    var handler = PaystackPop.setup({
                        key: 'pk_test_300a531ae0fb140231e5c46bb7dbfec5918344f7',
                        email: email,
                        amount: amount * 100,
                        currency: currency,
                        ref: 'SWPI-' + currency + '_' + str,
                        callback: function(response) {
                            window.location.href = "payment-success.php?reference=" + response.reference;
                        },
                        onClose: function() {
                            alert('Transaction was not completed');
                        },
                    });
                    handler.openIframe();
                }).fail(function() {
                    alert('Failed to create order. Please try again.');
                });
            });
        });
    </script>
</body>
</html>