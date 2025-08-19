<?php
session_start();
include("admin/connect.php");

if (!$connection) {
    die("Database connection failed. Please check your connection settings.");
}

$cart = isset($_COOKIE['cart']) ? json_decode($_COOKIE['cart'], true) : ['movies' => [], 'events' => []];

// Handle cart toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_cart'])) {
    $item_id = $_POST['item_id'];
    $quantity = isset($_POST['quantity']) ? max(1, intval($_POST['quantity'])) : 1;
    $item_type = 'events'; // Explicitly set type to events

    if (isset($cart[$item_type][$item_id])) {
        unset($cart[$item_type][$item_id]);
    } else {
        $cart[$item_type][$item_id] = [
            'id' => $item_id,
            'quantity' => $quantity
        ];
    }

    setcookie('cart', json_encode($cart), time() + (86400 * 30), "/");
    header("Location: event_detail.php?id=" . $item_id);
    exit();
}

// Get event details
$event = null;
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = mysqli_prepare($connection, "SELECT * FROM promotions WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $event = mysqli_fetch_assoc($result);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Package - <?php echo htmlspecialchars($event['title'] ?? 'Not Found'); ?></title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/navbarr.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="event_details.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <main class="event-details-container">
        <?php if ($event): ?>
            <div class="event-poster">
                <img src="admin/uploads/<?php echo htmlspecialchars($event['image']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>">
            </div>

            <div class="event-info">
                <h1><?php echo htmlspecialchars($event['title']); ?></h1>

                <div class="event-meta">
                    <span><?php echo date('F j, Y', strtotime($event['event_date'])); ?></span>
                    <span><?php echo htmlspecialchars($event['package_type']); ?> Package</span>
                    <span>₦<?php echo number_format($event['price']); ?></span>
                </div>

                <form method="post" class="cart-form">
                    <div class="quantity-selector">
                        <label for="quantity">Quantity:</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1">
                    </div>

                    <input type="hidden" name="item_id" value="<?php echo $event['id']; ?>">
                    <input type="hidden" name="type" value="events">
                    <button type="submit" name="toggle_cart" class="add-to-cart-btn">
                        <?php echo isset($cart['events'][$event['id']]) ? 'Remove from Cart' : 'Add to Cart'; ?>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="not-found">
                <h2>Event Package Not Found</h2>
                <p>The package you're looking for doesn't exist or may have been removed.</p>
                <a href="index.php" class="btn btn-primary">Browse Events</a>
            </div>
        <?php endif; ?>
    </main>

    <?php include 'footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
    $(".cart-form").submit(function(e) {
        e.preventDefault();
        var form = $(this);
        var button = form.find('button[type="submit"]');
        var originalText = button.text();

        button.text('Processing...');
        button.prop('disabled', true);

        $.ajax({
            url: 'cart_handler.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json', // Expect JSON response
            success: function(response) {
                if (response.status === "added") {
                    button.text('Remove from Cart');
                    updateCartCount(response.count);
                } else if (response.status === "removed") {
                    button.text('Add to Cart');
                    updateCartCount(response.count);
                } else if (response.status === "error") {
                    alert('Error: ' + response.message);
                    button.text(originalText);
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX Error:', error);
                console.log('Response:', xhr.responseText);
                button.text(originalText);
                alert('Error updating cart. Please try again.');
            },
            complete: function() {
                button.prop('disabled', false);
            }
        });
    });

    function updateCartCount(totalCount) {
        var $cartCount = $('.cart-count');
        if ($cartCount.length) {
            $cartCount.text(totalCount);
        }
    }
});
    </script>
</body>
</html>