<?php
session_start();
include("admin/connect.php");

if (!$connection) {
    die("Database connection failed. Please check your connection settings.");
}

// Initialize cart from session if available
if (isset($_SESSION['cart'])) {
    $cart = $_SESSION['cart'];
} else {
    $cart = ['movies' => [], 'packages' => []];
}

// Ensure the cart has the expected structure
if (!isset($cart['movies']) || !is_array($cart['movies'])) {
    $cart['movies'] = [];
}
if (!isset($cart['packages']) || !is_array($cart['packages'])) {
    $cart['packages'] = [];
}

// Handle removing from cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_from_cart'])) {
    $item_id = $_POST['item_id'];
    $item_type = $_POST['item_type'];

    if (isset($cart[$item_type][$item_id])) {
        unset($cart[$item_type][$item_id]);
        $_SESSION['cart'] = $cart;
        header("Location: cart.php");
        exit();
    }
}





if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // echo "POST request received";

    if (isset($_POST['item_id']) && isset($_POST['item_type'])) {
        $item_id = $_POST['item_id'];
        $item_type = $_POST['item_type'];

        // echo("Item ID: $item_id | Item Type: $item_type");

        if (isset($cart[$item_type][$item_id])) {
            // echo("Item found in cart: " . print_r($cart[$item_type][$item_id], true));

            if (isset($_POST['increment'])) {
                // echo("Increment action triggered");
                // echo("Before increment - Cart: " . print_r($cart, true));

                $cart[$item_type][$item_id]['quantity']++;

                // echo("After increment - Cart: " . print_r($cart, true));
                $_SESSION['cart'] = $cart;
            } elseif (isset($_POST['decrement'])) {
                // echo("Decrement action triggered");
                // echo("Before decrement - Cart: " . print_r($cart, true));

                $cart[$item_type][$item_id]['quantity'] = max(1, $cart[$item_type][$item_id]['quantity'] - 1);

                // echo("After decrement - Cart: " . print_r($cart, true));
                $_SESSION['cart'] = $cart;
            }

            echo("Final cart state: " . print_r($_SESSION['cart'], true));

            // Redirect to cart page
            header("Location: cart.php");
            exit();
        } else {
            echo("Item not found in cart for ID $item_id and type $item_type");
        }
    } else {
        echo("item_id or item_type not set in POST request");
    }
}





// Function to fetch movie details
function getMovieById($id, $connection)
{
    $stmt = mysqli_prepare($connection, "SELECT * FROM showing WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result) {
        $movie = mysqli_fetch_assoc($result);
        $movie['price'] = is_numeric($movie['price']) ? floatval($movie['price']) : 0;
        return $movie;
    }
    return null;
}

// Function to fetch package details
function getPackageById($id, $connection)
{
    $stmt = mysqli_prepare($connection, "SELECT * FROM packages WHERE id = ? AND status = 1 AND is_promo_active = 1");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result) {
        $package = mysqli_fetch_assoc($result);
        $package['price'] = is_numeric($package['price']) ? floatval($package['price']) : 0;
        return $package;
    }
    return null;
}

// Calculate total items and total amount
$totalItems = 0;
$totalAmount = 0;

foreach ($cart['movies'] as $id => $item) {
    $movie = getMovieById($id, $connection);
    if ($movie) {
        $totalItems += $item['quantity']; // Count as 1 item
        $totalAmount += $movie['price'] * $item['quantity'];
    } else {
        // Remove invalid movie from cart
        unset($_SESSION['cart']['movies'][$id]);
    }
}

foreach ($cart['packages'] as $id => $item) {
    $package = getPackageById($id, $connection);
    if ($package) {
        $totalItems += $item['quantity']; // Count as 1 item
        $totalAmount += $package['price'] * $item['quantity'];
    } else {
        // Remove invalid package from cart
        unset($_SESSION['cart']['packages'][$id]);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Azers Cinema - Shopping Cart</title>
    <link rel="stylesheet" href="css/cart.css" />
    <link rel="stylesheet" href="css/navbarr.css" />
    <link rel="stylesheet" href="css/package_cart.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
</head>

<body >
    
<?php include 'navbar.php' ?>
    <main class="cart-container ">
        <div class="cart-grid">
            <div class="order-summary">
                <h2><i class="fas fa-shopping-cart"></i> Your Shopping Cart</h2>
                <div class="order-items-wrap">
                    <?php if ($totalItems > 0): ?>
                        <?php if (!empty($cart['movies'])): ?>
                            <div class="cart-section">
                                <h3 class="section-title"><i class="fas fa-film"></i> Movies</h3>
                                <?php foreach ($cart['movies'] as $id => $item):
                                    $movie = getMovieById($id, $connection);
                                    if ($movie):
                                        $price = $movie['price'];
                                        $quantity = $item['quantity'];
                                        $itemTotal = $price * $quantity;
                                ?>
                                        <div class="movie-item">
                                            <div class="movie-img">
                                                <img src="admin/uploads/<?php echo htmlspecialchars($movie["image"]); ?>" alt="<?php echo htmlspecialchars($movie["title"]); ?>">
                                            </div>
                                            <div class="movie-details-container">
                                                <div class="movie-details">
                                                    <h4><?php echo htmlspecialchars($movie['title']); ?></h4>
                                                    <div class="quantity-controls">
                                                        <form method="post" >
                                                            <input type="hidden" name="item_id" value="<?php echo $id; ?>" />
                                                            <input type="hidden" name="item_type" value="movies" />
                                                            <div class="quantity-controls-inner">
                                                                <button type="submit" name="decrement" class="decrement-btn">-</button>
                                                                <span><?php echo $quantity; ?></span>
                                                                <button type="submit" name="increment" class="increment-btn">+</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                    <p class="movie-details-text">Unit Price: ₦<?php echo number_format($price, 2); ?></p>
                                                    <p class="movie-details-text">Subtotal: ₦<?php echo number_format($itemTotal, 2); ?></p>
                                                </div>
                                                <form method="post" action="cart.php">
                                                    <input type="hidden" name="item_id" value="<?php echo $id; ?>" />
                                                    <input type="hidden" name="item_type" value="movies" />
                                                    <button type="submit" name="remove_from_cart" class="rmv-btn">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                <?php endif;
                                endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($cart['packages'])): ?>
                            <?php if (!empty($cart['movies'])): ?>
                                <hr class="section-divider">
                            <?php endif; ?>
                            <div class="cart-section">
                                <h3 class="section-title"><i class="fas fa-gift"></i> Special Packages</h3>
                                <?php foreach ($cart['packages'] as $id => $item):
                                    $package = getPackageById($id, $connection);
                                    if ($package):
                                        $price = floatval($package['price']);
                                        $quantity = intval($item['quantity']);
                                        $itemTotal = $price * $quantity;
                                ?>
                                        <div class="package-item">
                                            <img src="./admin/images/img11-edited.jpg" alt="package image" class="package-image">
                                            <div class="package-info">
                                                <div class="package-details">
                                                    <h4 style="color:#ff4786"><?php echo htmlspecialchars($package['title']); ?></h4>
                                                    <?php if (!empty($item['package_type'])): ?>
                                                        <p style="color:#666">
                                                            <strong>Type:</strong>
                                                            <?php echo ucfirst(htmlspecialchars($item['package_type'])); ?>
                                                        </p>
                                                    <?php endif; ?>

                                                    <div class="package-controls">
                                                        <form method="POST" action="cart.php" class="quantity-form">
                                                            <input type="hidden" name="item_id" value="<?php echo $id; ?>">
                                                            <input type="hidden" name="item_type" value="packages">

                                                            <div class="quantity-controls">
                                                                <div class="quantity-controls-inner">
                                                                    <button type="submit" name="decrement" class="decrement-btn">-</button>
                                                                    <span><?php echo $quantity; ?></span>
                                                                    <button type="submit" name="increment" class="increment-btn">+</button>
                                                                </div>
                                                            </div>
                                                        </form>

                                                        <div class="price-info">
                                                            <p style="color: #ff4786;">Unit price: ₦<?php echo number_format($price, 2); ?></p>
                                                            <p style="color:#666">Subtotal: ₦<?php echo number_format($itemTotal, 2); ?></p>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="package-remove">
                                                    <form method="post" action="cart.php">
                                                        <input type="hidden" name="item_id" value="<?php echo $id; ?>">
                                                        <input type="hidden" name="item_type" value="packages">
                                                        <button type="submit" name="remove_from_cart" class="btn" style="background-color: #ff4786; color: white;">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-warning">
                                            Package #<?php echo $id; ?> not found in database
                                            <form method="post" action="cart.php" class="d-inline">
                                                <input type="hidden" name="item_id" value="<?php echo $id; ?>">
                                                <input type="hidden" name="item_type" value="packages">
                                                <button type="submit" name="remove_from_cart" class="btn btn-sm btn-outline-danger">
                                                    Remove
                                                </button>
                                            </form>
                                        </div>
                                <?php endif;
                                endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="cart-total">
                            <hr>
                            <div class="total-amount">
                                <h4 style="color:#666">Total Items: <?php echo $totalItems; ?></h4>
                                <h4 style="color:#666">Total Amount:</h4>
                                <h3 style="color:#ff4786">₦<?php echo number_format($totalAmount, 2); ?></h3>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-cart-message">
                            <i class="fas fa-shopping-cart fa-4x"></i>
                            <h3>Your cart is empty</h3>
                            <p>Browse our movies and packages to get started!</p>
                            <a href="index.php" class="btn btn-primary">Browse Movies & Packages</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($totalItems > 0): ?>
            <div class="d-flex justify-content-center gap-3">
                <a href="index.php" class="continueshopping">Continue Shopping</a>
                <a href="<?php echo isset($_SESSION['user_id']) ? 'checkout.php' : 'registration.php'; ?>" class="proceedtocheckout">
                    <?php echo isset($_SESSION['user_id']) ? 'Proceed to Checkout' : 'Login to Checkout'; ?>
                </a>
            </div>
        <?php endif; ?>
    </main>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script>
        // Function to handle adding items to cart via AJAX
        function addToCart(itemId, itemType, packageType = null) {
            const formData = new FormData();
            formData.append('item_id', itemId);
            formData.append('item_type', itemType);
            if (packageType) {
                formData.append('package_type', packageType);
            }

            fetch('add_to_cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update cart count
                        document.querySelector('.cart-count').textContent = data.cartCount;
                        // Show success message
                        alert('Item added to cart!');
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while adding to cart');
                });
        }
    </script>
</body>

</html>