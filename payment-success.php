<?php
session_start();
include("admin/connect.php");

// Add email functionality at the top
require_once __DIR__ . '/vendor/autoload.php';

$tickets_created = false;
$error_message = '';
$email_sent = false;

// Function to generate unique ticket ID
function generateTicketId() {
    return 'TKT-' . strtoupper(uniqid()) . '-' . rand(1000, 9999);
}

// Function to send payment confirmation email
function sendPaymentConfirmationEmail($user_email, $user_name, $order_id, $tickets_info, $total_amount) {
    try {
         $transport = (new Swift_SmtpTransport('azerscinema.org', 25))
            ->setUsername('noreply@azerscinema.org')
            ->setPassword('OTrQxk3b9Z(^');

        $mailer = new Swift_Mailer($transport);

        // Build ticket details for email
        $ticket_details = "<div style='max-width:600px; margin:0px auto; font-family: Arial, sans-serif;'>
                            <h2 style='color: #28a745;'>Payment Successful!</h2>
                            <p>Dear <b>$user_name</b>,</p>
                            <p>Thank you for your purchase! Your payment has been processed successfully.</p>
                            
                            <h3>Order Details:</h3>
                            <p><b>Order ID:</b> $order_id</p>
                            <p><b>Total Amount:</b> ₦" . number_format($total_amount, 2) . "</p>
                            
                            <h3>Your Tickets:</h3>
                            <div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
        
        foreach ($tickets_info as $ticket) {
            $ticket_details .= "<div style='margin-bottom: 15px; padding: 10px; border: 1px solid #dee2e6; border-radius: 3px;'>
                                <p><b>Ticket ID:</b> {$ticket['ticket_id']}</p>
                                <p><b>Product:</b> {$ticket['title']}</p>
                                <p><b>Type:</b> " . ucfirst($ticket['type']) . "</p>
                                <p><b>Price:</b> ₦" . number_format($ticket['price'], 2) . "</p>
                                <p><b>Cinema Location:</b> {$ticket['location']}</p>
                                <p><b>Valid Until:</b> {$ticket['expiry_date']}</p>
                                </div>";
        }
        
        $ticket_details .= "</div>
                            <p style='margin-top: 20px;'>You can view and download your tickets anytime from your account.</p>
                            <p>If you have any questions, please don't hesitate to contact our support team.</p>
                            <p>Thank you for choosing our cinema!</p>
                            </div>";

        $message = (new Swift_Message("Payment Confirmation - Order #$order_id"))
            ->setFrom(['noreply@azerscinema.org' => 'Cinema Booking System'])
            ->addTo($user_email, $user_name)
            ->setBody($ticket_details, 'text/html');

        $result = $mailer->send($message);
        return $result > 0;
    } catch (Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
        return false;
    }
}

// Check if there's a pending order in the session
if (isset($_SESSION['pending_order_id']) && isset($_SESSION['order_items_for_tickets'])) {
    $order_id = $_SESSION['pending_order_id'];
    $user_id = $_SESSION['user_id'] ?? 0;
    $order_items = $_SESSION['order_items_for_tickets'];
    $cinema_location = $_SESSION['cinema_location'] ?? 'Asese';
    
    echo "<!-- Debug: Order ID: $order_id, User ID: $user_id -->"; // Debug line
    
    // Get user details for email
    $user_email = '';
    $user_name = '';
    $total_amount = 0;
    $tickets_info = [];
    
    if ($user_id > 0) {
        $user_stmt = mysqli_prepare($connection, "SELECT email, fullname FROM userform WHERE id = ?");

        if (!$user_stmt) {
        die("Prepare failed: " . mysqli_error($connection));  // Debug output
    }
        mysqli_stmt_bind_param($user_stmt, "i", $user_id);
        mysqli_stmt_execute($user_stmt);
        $user_result = mysqli_stmt_get_result($user_stmt);
        if ($user_row = mysqli_fetch_assoc($user_result)) {
            $user_email = $user_row['email'];
            $user_name = $user_row['fullname'];
        }
        mysqli_stmt_close($user_stmt);
    }
    
   
    mysqli_begin_transaction($connection);
    
    try {
        // 1. Update the order status to 'paid' in the database
        $update_stmt = mysqli_prepare($connection, "UPDATE orders SET status = 'paid' WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($update_stmt, "ii", $order_id, $user_id);
        if (!mysqli_stmt_execute($update_stmt)) {
            throw new Exception("Failed to update order status: " . mysqli_error($connection));
        }
        mysqli_stmt_close($update_stmt);
        
        // 2. Create tickets for each item in the order (both movies and packages)
        $ticket_stmt = mysqli_prepare($connection, 
            "INSERT INTO tickets (ticket_id, order_id, movie_id, package_id, user_id, price, cinema_location, 
             product_price, status, product_title, product_img, product_qty, ticket_type, expiry_date, issued_date) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY), NOW())"
        );
        
        if (!$ticket_stmt) {
            throw new Exception("Failed to prepare ticket statement: " . mysqli_error($connection));
        }
        
        foreach ($order_items as $item) {
            $ticket_type = $item['type']; // 'movie' or 'package'
            $product = $item['item'];
            $quantity = $item['quantity'];
            $total_amount += ($product['price'] * $quantity);
            
            // Create a ticket for each quantity
            for ($i = 0; $i < $quantity; $i++) {
                $ticket_id = generateTicketId();
                $movie_id = ($ticket_type == 'movie') ? $product['id'] : null;
                $package_id = ($ticket_type == 'package') ? $product['id'] : null;
                $product_title = $product['title'];
                $price = $product['price'];
                $product_img = $product['image'] ?? '';
                $product_qty = 1;
                
                // Store ticket info for email
                $tickets_info[] = [
                    'ticket_id' => $ticket_id,
                    'title' => $product_title,
                    'type' => $ticket_type,
                    'price' => $price,
                    'location' => $cinema_location,
                    'expiry_date' => date('Y-m-d', strtotime('+30 days'))
                ];
                
                mysqli_stmt_bind_param($ticket_stmt, "siiiddsssssi", 
                    $ticket_id,
                    $order_id,
                    $movie_id,
                    $package_id,
                    $user_id,
                    $price,
                    $cinema_location,
                    $price,
                    $product_title,
                    $product_img,
                    $product_qty,
                    $ticket_type
                );
                
                if (!mysqli_stmt_execute($ticket_stmt)) {
                    throw new Exception("Failed to create ticket: " . mysqli_stmt_error($ticket_stmt));
                }
            }
        }
        
        mysqli_stmt_close($ticket_stmt);
        
        // Commit transaction
        mysqli_commit($connection);
        $tickets_created = true;
        
        // Send email confirmation if user email is available
        if (!empty($user_email) && !empty($user_name)) {
            $email_sent = sendPaymentConfirmationEmail($user_email, $user_name, $order_id, $tickets_info, $total_amount);
        }
        
        echo "<!-- Debug: Tickets created successfully -->"; // Debug line
        
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($connection);
        $error_message = $e->getMessage();
        echo "<!-- Debug: Error creating tickets: " . $error_message . " -->"; // Debug line
    }
    
    // Clear the cart after processing
    unset($_SESSION['cart']);
    unset($_SESSION['checkout_cart']);
    
    // Clear the cookie cart
    $empty_cart = json_encode(['movies' => [], 'packages' => []]);
    setcookie('cart', $empty_cart, time() + 3600, '/');
    setcookie('cart', '', time() - 3600, '/');
    
    // Set flags to indicate success
    $_SESSION['payment_successful'] = true;
    $_SESSION['tickets_available'] = $tickets_created;
    
    // Clean up session variables
    unset($_SESSION['pending_order_id']);
    unset($_SESSION['order_items_for_tickets']);
    unset($_SESSION['cinema_location']);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful</title>
    <link rel="stylesheet" href="css/navbarr.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    
    <style>
    .alert-custom {
      background: #00ff23ad;
      padding: 20px 40px;
      min-width: 420px;
      position: fixed;
      right: 10px;
      top: 40px;
      border-radius: 4px;
      border-left: 8px solid #00cc00;
      overflow: hidden;
      opacity: 0;
      pointer-events: none;
      z-index: 9999;
    }

    .alert-custom.showAlert {
      opacity: 1;
      pointer-events: auto;
    }

    .alert-custom.show {
      animation: show_slide 1s ease forwards;
    }

    @keyframes show_slide {
      0% {
        transform: translateX(100%);
      }
      40% {
        transform: translateX(-10%);
      }
      80% {
        transform: translateX(0%);
      }
      100% {
        transform: translateX(-10px);
      }
    }

    .alert-custom.hide {
      animation: hide_slide 1s ease forwards;
    }

    @keyframes hide_slide {
      0% {
        transform: translateX(-10px);
      }
      40% {
        transform: translateX(0%);
      }
      80% {
        transform: translateX(-10%);
      }
      100% {
        transform: translateX(500%);
      }
    }

    .alert-custom .fa-exclamation-circle {
      position: absolute;
      left: 20px;
      top: 50%;
      transform: translateY(-50%);
      color: #006600;
      font-size: 30px;
    }

    .alert-custom .msg {
      padding: 0 20px;
      font-size: 18px;
      color: #000;
    }

    .alert-custom .close-btn {
      position: absolute;
      right: 0px;
      top: 50%;
      transform: translateY(-50%);
      background: #00ee00;
      padding: 20px 18px;
      cursor: pointer;
    }

    .alert-custom .close-btn:hover {
      background: #00aa00;
    }

    .alert-custom .close-btn .fas {
      color: #000;
      font-size: 22px;
      line-height: 40px;
    }
    </style>
</head>
<body>
    <?php include 'navbar.php' ?>
    
    <!-- Email notification alert -->
    <?php if ($email_sent): ?>
        <div class="alert-custom showAlert show">
            <span class="fas fa-exclamation-circle"></span>
            <span class="msg">Success: Confirmation email sent!</span>
            <div class="close-btn">
                <span class="fas fa-times"></span>
            </div>
        </div>
    <?php endif; ?>
    
    <main class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <div class="alert alert-success">
                    <i class="fas fa-check-circle fa-4x mb-3"></i>
                    <h2>Payment Successful!</h2>
                    <p class="lead">Thank you for your purchase.</p>
                    
                    <?php if ($tickets_created): ?>
                        <p class="text-success">Your tickets have been created successfully!</p>
                        <?php if ($email_sent): ?>
                            <p class="text-info">
                                <i class="fas fa-envelope me-2"></i>
                                A confirmation email has been sent to your registered email address.
                            </p>
                        <?php elseif (!empty($user_email)): ?>
                            <p class="text-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Tickets created but email notification could not be sent.
                            </p>
                        <?php endif; ?>
                    <?php elseif (!empty($error_message)): ?>
                        <p class="text-danger">Payment received, but there was an issue creating your tickets. Please contact support.</p>
                        <small class="text-muted">Error: <?php echo htmlspecialchars($error_message); ?></small>
                    <?php else: ?>
                        <p class="text-warning">Payment received. Your tickets are being processed.</p>
                    <?php endif; ?>
                    
                    <div class="mt-4">
                        <?php if ($tickets_created): ?>
                            <a href="ticket.php" class="btn btn-primary me-2">View Your Tickets</a>
                        <?php endif; ?>
                        <a href="index.php" class="btn btn-secondary">Back to Home</a>
                    </div>
                </div>
                
                <?php if (isset($_GET['reference'])): ?>
                    <div class="alert alert-info">
                        <small>Payment Reference: <?php echo htmlspecialchars($_GET['reference']); ?></small>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-warning">
                        <small>If you continue to experience issues, please contact our support team with your payment reference.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Clear cart count in navbar
            const cartCountElement = document.querySelector('.cart-count');
            if (cartCountElement) {
                cartCountElement.textContent = '0';
            }
            
            // Clear cart cookie
            document.cookie = 'cart=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
        });
        
        // Handle custom alert close button
        $('.close-btn').click(function() {
            $('.alert-custom').removeClass("show");
            $('.alert-custom').addClass("hide");
        });
        
        // Auto-hide email notification after 5 seconds
        setTimeout(function() {
            $('.alert-custom').removeClass("show");
            $('.alert-custom').addClass("hide");
        }, 5000);
    </script>
</body>
</html>