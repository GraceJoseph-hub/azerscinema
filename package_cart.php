<?php
session_start();
include("admin/connect.php");

if (!$connection) {
    die("Database connection failed. Please check your connection settings.");
}

// Initialize cart with proper structure for movies and packages
$cartCookie = isset($_COOKIE['cart']) ? $_COOKIE['cart'] : '{"packages":[]}';
$cart = json_decode($cartCookie, true);

$totalItems = 0;


// Ensure the cart has the expected structure
if (!is_array($cart)) {
    $cart = ['packages' => []];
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
        setcookie('cart', json_encode($cart), time() + (86400 * 30), "/");
        header("Location:package_cart.php");
        exit();
    }
}

// Handle increment/decrement quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['item_id']) && isset($_POST['item_type'])) {
        $item_id = $_POST['item_id'];
        $item_type = $_POST['item_type'];

        if (isset($cart[$item_type][$item_id])) {
            $cart[$item_type][$item_id]['quantity'] = max(1, intval($cart[$item_type][$item_id]['quantity']));

            if (isset($_POST['increment'])) {
                $cart[$item_type][$item_id]['quantity']++;
            } elseif (isset($_POST['decrement'])) {
                $cart[$item_type][$item_id]['quantity'] = max(1, $cart[$item_type][$item_id]['quantity'] - 1);
            }
            setcookie('cart', json_encode($cart), time() + (86400 * 30), "/");
            header("Location:package_cart.php");
            exit();
        }
    }
}



// Function to fetch package details
function getPackageById($id, $connection)
{
    $stmt = mysqli_prepare($connection, "SELECT * FROM packages WHERE id = ?");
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

$totalItems = count($cart['packages']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>CineTix - Cart</title>
    <link rel="stylesheet" href="css/cart.css" />
    <link rel="stylesheet" href="css/navbarr.css" />
    <link rel="stylesheet" href="css/package_cart.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
</head>

<body>

    <?php include 'navbar.php' ?>

    <main class="cart-container">

        <div class="cart-grid">

            <div class="order-summary">
                <h2>Order Summary</h2>
                <div class="order-items-wrap">
                    <?php if (!empty($cart['packages'])): ?>
                        <?php
                        $total = 0;


                        // Display Packages
                        if (!empty($cart['packages'])): ?>
                            <div class="packages-section">
                                <h2 class="section-title"><i class="fas fa-gift"></i> Special Packages</h2>

                                <?php foreach ($cart['packages'] as $id => $item):
                                    $package = getPackageById($id, $connection);
                                    if ($package):
                                        $price = floatval($package['price']);
                                        $quantity = intval($item['quantity']);
                                        $itemTotal = $price * $quantity;
                                        $total += $itemTotal;
                                ?>
                                        <div class="package-item">
                                            <img src="./admin/images/img11-edited.jpg" alt="package image" class="package-image">
                                            <div class="package-info">
                                                <div class="package-details">
                                                    <h4 style="color:#ff4786"><?php echo htmlspecialchars($package['title']); ?></h4>
                                                    <?php if (!empty($package['package_type'])): ?>
                                                        <p style="color:#666">
                                                            <strong>Type:</strong>
                                                            <?php echo ucfirst(htmlspecialchars($package['package_type'])); ?>
                                                        </p>
                                                    <?php endif; ?>


                                                    <div class="package-controls">
                                                        <form method="post" action="package_cart.php" class="quantity-form">
                                                            <input type="hidden" name="item_id" value="<?php echo $id; ?>">
                                                            <input type="hidden" name="item_type" value="packages">

                                                            <div class="input-group">
                                                                <button type="submit" name="decrement" class="btn btn-outline-secondary">
                                                                    <i class="fas fa-minus"></i>
                                                                </button>
                                                                <span class="quantity-display"><?php echo $quantity; ?></span>
                                                                <button type="submit" name="increment" class="btn btn-outline-secondary">
                                                                    <i class="fas fa-plus"></i>
                                                                </button>
                                                            </div>
                                                        </form>

                                                        <div class="price-info">
                                                            <p style="color: #ff4786;">Unit price: ₦<?php echo number_format($price, 2); ?></p>
                                                            <p style="color:#666">Subtotal: ₦<?php echo number_format($itemTotal, 2); ?></p>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="package-remove">
                                                    <form method="post" action="package_cart.php">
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
                                        <!-- Package not found in database -->
                                        <div class="alert alert-warning">
                                            Package #<?php echo $id; ?> not found in database
                                            <form method="post" action="package_cart.php">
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
        </div>

        <?php if ($totalItems > 0): ?>
            <div class="d-flex justify-content-center gap-3">
                <a href="index.php" class=" continueshopping">Continue Shopping</a>
                <a href="registration.php" class=" proceedtocheckout">Login to Checkout</a>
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

                        // Optionally redirect to cart page
                        // window.location.href = 'cart.php';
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