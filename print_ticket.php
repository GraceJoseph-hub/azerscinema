<?php
// Start session at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include("admin/connect.php");
if (!$connection) {
    die("Database connection failed. Please check your connection settings.");
}

// Get ticket ID from URL
$ticket_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Get ticket details with proper error handling
$ticket_stmt = mysqli_prepare($connection, 
    "SELECT t.*
     FROM tickets t
     WHERE t.id = ? AND t.user_id = ?");

// Check if prepare failed
if (!$ticket_stmt) {
    die("Database prepare failed: " . mysqli_error($connection));
}

mysqli_stmt_bind_param($ticket_stmt, "ii", $ticket_id, $user_id);

if (!mysqli_stmt_execute($ticket_stmt)) {
    die("Database execute failed: " . mysqli_stmt_error($ticket_stmt));
}

$ticket_result = mysqli_stmt_get_result($ticket_stmt);
$ticket = mysqli_fetch_assoc($ticket_result);

if (!$ticket) {
    die("Ticket not found or you don't have permission to view it.");
}

// Close the statement
mysqli_stmt_close($ticket_stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Ticket - <?php echo htmlspecialchars($ticket['product_title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: white;
            padding: 20px;
        }
        .ticket-print {
            max-width: 600px;
            margin: 0 auto;
            border: 2px dashed #ccc;
            padding: 20px;
            position: relative;
        }
        .ticket-header {
            text-align: center;
            margin-bottom: 20px;
        }
        .ticket-logo {
            max-width: 150px;
            margin-bottom: 10px;
        }
        .ticket-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .ticket-movie {
            display: flex;
            margin-bottom: 20px;
        }
        .movie-poster {
            width: 120px;
            height: 180px;
            object-fit: cover;
            margin-right: 20px;
        }
        .movie-details {
            flex: 1;
        }
        .ticket-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        .info-item {
            margin-bottom: 10px;
        }
        .info-label {
            font-weight: bold;
            color: #666;
        }
        .barcode {
            text-align: center;
            margin: 20px 0;
            padding: 10px;
            background: #f8f8f8;
        }
        .terms {
            font-size: 12px;
            color: #666;
            margin-top: 20px;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
        @media print {
            .no-print {
                display: none;
            }
            body {
                padding: 0;
            }
            .ticket-print {
                border: none;
                padding: 0;
            }
        }
    </style>
</head>

<body>
    <div class="ticket-print">
        <div class="ticket-header">
            <img src="images/logo.png" alt="Cinema Logo" class="ticket-logo">
            <div class="ticket-title">MOVIE TICKET</div>
            <div>Admit One</div>
        </div>
        
        <div class="ticket-movie">
            <?php 
            // Since poster_image column doesn't exist, we'll use a placeholder or skip the image
            // You can uncomment and modify this if you add the poster_image column later
            /*
            if (!empty($ticket['poster_image'])): ?>
                <img src="admin/upload/<?php echo htmlspecialchars($ticket['poster_image']); ?>" alt="<?php echo htmlspecialchars($ticket['product_title']); ?>" class="movie-poster">
            <?php endif;
            */
            ?>
            <div class="movie-details">
                <h3><?php echo htmlspecialchars($ticket['product_title']); ?></h3>
                <p><strong>Type:</strong> <?php echo ucfirst(htmlspecialchars($ticket['ticket_type'])); ?></p>
                <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($ticket['issued_date'])); ?></p>
                <p><strong>Valid Until:</strong> <?php echo date('F j, Y', strtotime($ticket['expiry_date'])); ?></p>
            </div>
        </div>
        
        <div class="ticket-info">
            <div class="info-item">
                <div class="info-label">Ticket ID</div>
                <div><?php echo htmlspecialchars($ticket['ticket_id']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Customer</div>
                <div><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Price</div>
                <div>₦<?php echo number_format($ticket['product_price']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Seat</div>
                <div>General Admission</div>
            </div>
        </div>
        
        <div class="barcode">
            <div>Scan this code at the entrance</div>
            <img src="https://barcode.tec-it.com/barcode.ashx?data=<?php echo urlencode($ticket['ticket_id']); ?>&code=Code128&dpi=96" alt="Barcode">
        </div>
        
        <div class="terms">
            <p><strong>Terms & Conditions:</strong></p>
            <ul>
                <li>This ticket is non-refundable and non-transferable</li>
                <li>Please arrive at least 30 minutes before the showtime</li>
                <li>Theater management reserves the right to refuse admission</li>
                <li>Children under 3 are not permitted</li>
            </ul>
        </div>
    </div>
    
    <div class="text-center mt-3 no-print">
        <button onclick="window.print()" class="btn btn-primary">Print Ticket</button>
        <button onclick="window.close()" class="btn btn-secondary">Close</button>
    </div>
    
    <script>
        // Auto-print when page loads
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>

</html>