<?php
session_start();
include("admin/connect.php");

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [
        'movies' => [],
        'packages' => []
    ];
}

// Determine if we're viewing a movie or package
$itemType = $_GET['type'] ?? 'movie';
$itemId = $_GET['id'] ?? 0;

// Helper function to check if item is in cart
// function isItemInCart($item, $ticketType = 'adult') {
//     if (!isset($_SESSION['cart'])) return false;

//     $cartKey = $item['type'] === 'package' ? 'packages' : 'movies';
//     $cartItemKey = $item['type'] === 'movie' ? $item['id'] . '_' . $ticketType : $item['id'];

//     return isset($_SESSION['cart'][$cartKey][$cartItemKey]);
// }

// Handle AJAX add/remove from cart for both types
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false];

    try {
        $itemId = (int)$_POST['item_id'];
        $itemType = $_POST['item_type'];
        $packageType = $_POST['package_type'] ?? null;
        $ticketType = $_POST['ticket_type'] ?? 'adult';
        $action = $_POST['cart_action']; // 'add' or 'remove'

        // Verify item exists
        $table = $itemType === 'package' ? 'packages' : 'showing';
        $stmt = mysqli_prepare($connection, "SELECT id FROM $table WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $itemId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (!mysqli_fetch_assoc($result)) {
            throw new Exception('Item not found');
        }

        // Determine cart keys
        $cartKey = $itemType === 'package' ? 'packages' : 'movies';
        $cartItemKey = $itemType === 'movie' ? $itemId . '_' . $ticketType : $itemId;

        if ($action === 'add') {
            $price = (float)($_POST['price'] ?? 0);

            if (!isset($_SESSION['cart'][$cartKey][$cartItemKey])) {
                $_SESSION['cart'][$cartKey][$cartItemKey] = [
                    'id' => $itemId,
                    'type' => $itemType,
                    'package_type' => $packageType,
                    'ticket_type' => $ticketType,
                    'price' => $price,
                    'quantity' => 1,
                    'added_at' => time()
                ];
            } else {
                $_SESSION['cart'][$cartKey][$cartItemKey]['quantity']++;
            }
            $response['message'] = 'Item added to cart successfully!';
            $response['buttonState'] = 'remove';
        } elseif ($action === 'remove') {
            if (isset($_SESSION['cart'][$cartKey][$cartItemKey])) {
                unset($_SESSION['cart'][$cartKey][$cartItemKey]);
                $response['message'] = 'Item removed from cart successfully!';
            } else {
                $response['message'] = 'Item was not in cart';
            }
            $response['buttonState'] = 'add';
        }

        // Calculate cart count
        $cartCount = count($_SESSION['cart']['movies']) + count($_SESSION['cart']['packages']);

        // Sync to cookie
        setcookie('cart', json_encode($_SESSION['cart']), time() + (86400 * 30), "/");

        $response['success'] = true;
        $response['cartCount'] = $cartCount;
    } catch (Exception $e) {
        $response['error'] = $e->getMessage();
    }

    echo json_encode($response);
    exit();
}

// Fetch item details based on type
$item = null;
$showtimes = [];

if ($itemId) {
    if ($itemType === 'package') {
        // Fetch package details
        $stmt = mysqli_prepare($connection, "SELECT * FROM packages WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $itemId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) > 0) {
            $item = mysqli_fetch_assoc($result);
            $item['type'] = 'package';
        }
    } else {
        // Fetch movie details
        $stmt = mysqli_prepare($connection, "SELECT * FROM showing WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $itemId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) > 0) {
            $item = mysqli_fetch_assoc($result);
            $item['type'] = 'movie';

            // Fetch showtimes only for movies
            $showtime_stmt = mysqli_prepare(
                $connection,
                "SELECT id, cinema_location, show_date, show_time 
                 FROM showtimes 
                 WHERE movie_id = ? 
                 AND show_date >= CURDATE() 
                 ORDER BY show_date, show_time"
            );
            mysqli_stmt_bind_param($showtime_stmt, "i", $itemId);
            mysqli_stmt_execute($showtime_stmt);
            $showtime_result = mysqli_stmt_get_result($showtime_stmt);

            while ($showtime_row = mysqli_fetch_assoc($showtime_result)) {
                $showtimes[] = [
                    'id' => $showtime_row['id'],
                    'date' => $showtime_row['show_date'],
                    'time' => date('H:i', strtotime($showtime_row['show_time'])),
                    'location' => $showtime_row['cinema_location']
                ];
            }
        }
    }
}

// Helper function to check if item is in cart
function isItemInCart($item, $ticketType = 'adult')
{
    if (!isset($_SESSION['cart'])) return false;

    $cartKey = $item['type'] === 'package' ? 'packages' : 'movies';
    $cartItemKey = $item['type'] === 'movie' ? $item['id'] . '_' . $ticketType : $item['id'];

    return isset($_SESSION['cart'][$cartKey][$cartItemKey]);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Azers Cinema - Movie Details</title>
    <link rel="stylesheet" href="css/detail.css">
    <link rel="stylesheet" href="css/navbarr.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="movie-detail">
        <?php if ($item): ?>
            <div class="movie-info">
                <div class="movie-poster">
                    <img src="admin/uploads/<?php echo htmlspecialchars($item["image"]); ?>" alt="<?php echo htmlspecialchars($item["title"]); ?>">
                </div>

                <div class="movie-description">
                    <h1><?php echo htmlspecialchars($item["title"]); ?></h1>
                    <div class="movie-meta">
                        <span><?php echo htmlspecialchars($item["year"] ?? ''); ?></span>
                        <span><?php echo htmlspecialchars($item["duration"] ?? ''); ?></span>
                        <span><?php echo htmlspecialchars($item["genre"] ?? ''); ?></span>
                    </div>
                    <p class="movie-synopsis">
                        <?php echo htmlspecialchars($item["description"]); ?>
                    </p>

                    <?php if ($item['type'] === 'movie'): ?>
                        <!-- price selection -->
                        <div class="ticket-selection">
                            <label for="ticketType">Select Ticket Type:</label>
                            <select id="ticketType" name="ticket_type">
                                <option value="adult" data-price="<?php echo $item['adult_price'] ?? 2500; ?>">
                                    Adult - ₦<?php echo number_format($item['adult_price'] ?? 2500, 2); ?>
                                </option>
                                <option value="children" data-price="<?php echo $item['children_price'] ?? 1500; ?>">
                                    Children - ₦<?php echo number_format($item['children_price'] ?? 1500, 2); ?>
                                </option>
                            </select>
                            <div class="price-display">
                                Price: ₦<span id="currentPrice"><?php echo number_format($item['adult_price'] ?? 2500, 2); ?></span>
                            </div>
                        </div>

                        <!-- showtimes -->
                        <div class="showtimes-container">
                            <div class="showtimes-header">
                                <i class="fas fa-clock"></i> Available Showtimes
                            </div>

                            <?php if (!empty($showtimes)): ?>
                                <select class="form-select" id="showtimeSelect">
                                    <option value="" selected disabled>Select a showtime</option>
                                    <?php
                                    $showtimesByDate = [];
                                    foreach ($showtimes as $showtime) {
                                        $date = $showtime['date'];
                                        if (!isset($showtimesByDate[$date])) {
                                            $showtimesByDate[$date] = [];
                                        }
                                        $showtimesByDate[$date][] = $showtime;
                                    }

                                    foreach ($showtimesByDate as $date => $dayShowtimes):
                                        $dateFormatted = date('l, F j, Y', strtotime($date));
                                        foreach ($dayShowtimes as $showtime):
                                            $showtimeValue = htmlspecialchars("{$showtime['date']}|{$showtime['time']}|{$showtime['location']}");
                                            $showtimeLabel = "{$dateFormatted} at {$showtime['time']} - {$showtime['location']}";
                                    ?>
                                            <option value="<?php echo $showtimeValue; ?>">
                                                <?php echo htmlspecialchars($showtimeLabel); ?>
                                            </option>
                                    <?php
                                        endforeach;
                                    endforeach;
                                    ?>
                                </select>
                            <?php else: ?>
                                <div class="no-showtimes">
                                    <i class="fas fa-exclamation-triangle"></i><br>
                                    No showtimes available for this movie.
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($item['type'] === 'package'): ?>
                        <div class="package-price">
                            ₦<?php echo number_format($item['price'], 2); ?>
                        </div>
                        <ul class="package-inclusions">
                            <?php
                            $inclusions = explode("\n", $item['inclusions']);
                            foreach ($inclusions as $inclusion):
                                if (!empty(trim($inclusion))):
                            ?>
                                    <li><?php echo htmlspecialchars(trim($inclusion)); ?></li>
                            <?php
                                endif;
                            endforeach;
                            ?>
                        </ul>
                    <?php endif; ?>


                    <div class="action-buttons">
                        <button id="addToCartBtn"
                            data-item-id="<?php echo htmlspecialchars($item["id"]); ?>"
                            data-item-type="<?php echo $item['type']; ?>"
                            data-package-type="<?php echo $item['package_type'] ?? ''; ?>"
                            class="btn <?php echo isItemInCart($item) ? 'btn-danger in-cart' : 'btn-primary'; ?>">
                            <?php if (isItemInCart($item)): ?>
                                <i class="fas fa-trash"></i> Remove from Cart
                            <?php else: ?>
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            <?php endif; ?>
                        </button>

                        <a href="index.php" class="btn btn-light">
                            <i class="fas fa-arrow-left"></i> Continue Browsing
                        </a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-danger">Item not found!</div>
        <?php endif; ?>
    </main>

    <?php include 'footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Update price and button state when ticket type changes
            $('#ticketType').change(function() {
                const selectedOption = $(this).find('option:selected');
                const price = parseFloat(selectedOption.data('price'));
                const formattedPrice = price.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
                $('#currentPrice').text(formattedPrice);

                // Update button state for new ticket type
                updateButtonState();
            });

            // Handle add to cart button click
            $('#addToCartBtn').click(function() {
                const button = $(this);
                const itemId = button.data('item-id');
                const itemType = button.data('item-type');
                const packageType = button.data('package-type') || null;
                const isInCart = button.hasClass('in-cart');
                const ticketType = itemType === 'movie' ? $('#ticketType').val() : null;
                const price = itemType === 'movie' ?
                    parseFloat($('#ticketType option:selected').data('price')) :
                    parseFloat($('.package-price').text().replace(/[^\d.]/g, ''));

                // Show loading state
                const originalHtml = button.html();
                button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');

                // Prepare form data
                const formData = new FormData();
                formData.append('cart_action', isInCart ? 'remove' : 'add');
                // formData.append('cart_action', 'add');
                formData.append('item_id', itemId);
                formData.append('item_type', itemType);
                formData.append('price', price);

                if (packageType) {
                    formData.append('package_type', packageType);
                }
                if (ticketType) {
                    formData.append('ticket_type', ticketType);
                }

                // Make the request
                fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            // Update button state based on server response
                            if (data.buttonState === 'add') {
                                button.removeClass('in-cart btn-danger').addClass('btn-primary')
                                    .html('<i class="fas fa-shopping-cart"></i> Add to Cart');
                            } else {
                                button.addClass('in-cart btn-danger').removeClass('btn-primary')
                                    .html('<i class="fas fa-trash"></i> Remove from Cart');
                            }

                            // Update cart count in navigation
                            $('.cart-count, .cart-badge').text(data.cartCount);

                            // Show success message
                            showToast(data.message || 'Operation successful');
                        } else {
                            throw new Error(data.error || 'Operation failed');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast(error.message, 'error');
                        // Restore original button state on error
                        button.html(originalHtml);
                    })
                    .finally(() => {
                        button.prop('disabled', false);
                    });
            });

            function updateButtonState() {
                // This function can be called to update button state
                // when ticket type changes (for future enhancement)
                // For now, we'll keep the current state as it requires server check
            }

            function showToast(message, type = 'success') {
                const toast = $(`<div class="toast alert alert-${type === 'error' ? 'danger' : 'success'}"></div>`)
                    .text(message)
                    .css({
                        'position': 'fixed',
                        'top': '20px',
                        'right': '20px',
                        'z-index': '9999',
                        'opacity': '0',
                        'transition': 'opacity 0.5s',
                        'max-width': '300px',
                        'padding': '15px',
                        'border-radius': '5px',
                        'box-shadow': '0 4px 6px rgba(0,0,0,0.1)'
                    })
                    .appendTo('body');

                setTimeout(() => {
                    toast.css('opacity', '1');
                    setTimeout(() => {
                        toast.css('opacity', '0');
                        setTimeout(() => toast.remove(), 500);
                    }, 3000);
                }, 100);
            }
        });
    </script>
</body>

</html>