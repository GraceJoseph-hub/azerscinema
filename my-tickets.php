<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("admin/connect.php");

if (!$connection) {
    die("Database connection failed. Please check your connection settings.");
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("<div class='alert alert-danger'>Please login to view your tickets. <a href='login.php'>Login here</a></div>");
}

$user_id = $_SESSION['user_id'];

// Debugging output (you can remove this after testing)
echo "<!-- Debug: User ID = $user_id -->";

try {
    $stmt = $connection->prepare("SELECT * FROM cartticket WHERE user_id = ? ORDER BY expiry_date DESC");
    if (!$stmt) {
        throw new Exception("Failed to prepare query: " . $connection->error);
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $tickets = $result->fetch_all(MYSQLI_ASSOC);
    
    $stmt->close();
    
    // Debugging output (you can remove this after testing)
    echo "<!-- Debug: Found " . count($tickets) . " tickets -->";
    if (count($tickets) > 0) {
        echo "<!-- Debug: First ticket: " . print_r($tickets[0], true) . " -->";
    }
} catch (Exception $e) {
    die("<div class='alert alert-danger'>Database error: " . $e->getMessage() . "</div>");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AZERS - MY TICKETS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/ticket.css">
    <link rel="stylesheet" href="css/navbarr.css">
    <style>
        .tickets-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .movie-group {
            margin-bottom: 40px;
            background: #1a1a1a;
            padding: 20px;
            border-radius: 8px;
        }
        .movie-title {
            color: #fff;
            margin-bottom: 20px;
            font-size: 1.5rem;
            border-bottom: 2px solid #e50914;
            padding-bottom: 10px;
        }
        .ticket-summary {
            background: #1a1a1a;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
            color: #fff;
        }
        .total {
            font-size: 1.2rem;
            margin-bottom: 10px;
        }
        .print-btn {
            background-color: #e50914;
            border: none;
            padding: 10px 20px;
            font-weight: bold;
        }
        .no-tickets {
            text-align: center;
            padding: 50px;
            color: #fff;
        }
        .no-tickets p {
            font-size: 1.2rem;
            margin-bottom: 20px;
        }
        .movie-poster {
            width: 80px;
            height: 120px;
            object-fit: cover;
            margin-right: 20px;
            border-radius: 4px;
        }
        .movie-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        @media print {
            .no-print {
                display: none;
            }
            body {
                background: none;
                color: #000;
            }
            .ticket3 {
                page-break-inside: avoid;
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <main class="ticket-container">
        <div>
            <h1 class="ticket-header">MY TICKETS</h1>
            
            <?php if (!empty($tickets)): ?>
                <div class="tickets-list">
                    <?php 
                    $total = 0;
                    $grouped_tickets = [];
                    
                    // Group tickets by movie title
                    foreach ($tickets as $ticket) {
                        $grouped_tickets[$ticket['product_title']][] = $ticket;
                        $total += $ticket['product_price'];
                    }
                    
                    foreach ($grouped_tickets as $movie_title => $movie_tickets): 
                        $first_ticket = $movie_tickets[0];
                        $movie_image = $first_ticket['product_img'];
                    ?>
                        <div class="movie-group">
                            <div class="movie-header">
                                <?php if ($movie_image): ?>
                                    <img src="<?= htmlspecialchars($movie_image) ?>" alt="<?= htmlspecialchars($movie_title) ?>" class="movie-poster">
                                <?php endif; ?>
                                <div>
                                    <h3 class="movie-title"><?= htmlspecialchars($movie_title) ?></h3>
                                    <p class="text-light"><?= count($movie_tickets) ?> ticket(s) for this movie</p>
                                </div>
                            </div>
                            
                            <div class="tickets-container">
                                <?php foreach ($movie_tickets as $ticket): ?>
                                    <div class="ticket3">
                                        <div class="ticket3__details">
                                            <p class="ticket-id"><strong>Ticket ID:</strong> <?= htmlspecialchars($ticket['ticket_id']) ?></p>
                                            <p class="issued-date"><strong>Issued:</strong> <?= date('M j, Y g:i A', strtotime($ticket['issued_date'])) ?></p>
                                            <p class="expiry-date"><strong>Valid Until:</strong> <?= date('M j, Y g:i A', strtotime($ticket['expiry_date'])) ?></p>
                                            <p class="price"><strong>Price:</strong> ₦<?= number_format($ticket['product_price']) ?></p>
                                        </div>
                                        <div class="ticket3__rip"></div>
                                        <div class="ticket3__price">
                                            <div class="price">₦<?= number_format($ticket['product_price']) ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="ticket-summary no-print">
                        <p class="total"><strong>Total Tickets:</strong> <?= count($tickets) ?></p>
                        <p class="total"><strong>Total Amount:</strong> ₦<?= number_format($total) ?></p>
                        <button onclick="window.print()" class="btn btn-primary print-btn">Print All Tickets</button>
                        <a href="index.php" class="btn btn-secondary" style="margin-left: 10px;">Browse More Movies</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="no-tickets">
                    <p>You haven't purchased any tickets yet.</p>
                    <div class="mt-4">
                        <a href="index.php" class="btn btn-primary">Browse Movies</a>
                        <a href="ticket.php" class="btn btn-secondary" style="margin-left: 10px;">View Cart</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>