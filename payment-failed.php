<?php
session_start();
include("admin/connect.php");

// Check if there's a pending order in the session
if (isset($_SESSION['pending_order_id'])) {
    $order_id = $_SESSION['pending_order_id'];
    
    // Update the order status to 'failed' in the database
    $update_stmt = mysqli_prepare($connection, "UPDATE orders SET status = 'failed' WHERE id = ?");
    mysqli_stmt_bind_param($update_stmt, "i", $order_id);
    mysqli_stmt_execute($update_stmt);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed</title>
    <link rel="stylesheet" href="css/navbarr.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        .alert-danger {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php' ?>
    
    <main class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <div class="alert alert-danger">
                    <i class="fas fa-times-circle fa-4x mb-3"></i>
                    <h2>Payment Failed!</h2>
                    <p class="lead">We couldn't process your payment.</p>
                    <p>Please try again or contact your bank for assistance.</p>
                    
                    <div class="d-flex justify-content-center gap-3">
                        <a href="checkout.php" class="btn btn-primary">Try Again</a>
                        <a href="cart.php" class="btn btn-outline-primary">Review Cart</a>
                        <a href="index.php" class="btn btn-secondary">Back to Home</a>
                    </div>
                    
                    <?php if (isset($_GET['message'])): ?>
                        <div class="mt-3 text-muted">
                            <small>Error: <?php echo htmlspecialchars($_GET['message']); ?></small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>