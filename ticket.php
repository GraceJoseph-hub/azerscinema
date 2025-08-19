<?php
// Start session only once at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? 0;

// Connect to DB
include("admin/connect.php");
if (!$connection) {
    die("Database connection failed. Please check your connection settings.");
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>AZERS - TICKET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="css/ticket.css" />
    <link rel="stylesheet" href="css/navbarr.css" />
</head>

<body>
    <?php include 'navbar.php'; ?>

    <main class="ticket-container">
        <div>
            <h1 class="ticket-header">YOUR TICKETS</h1>
            <div class="">
                <?php
                $total = 0;
                $hasTickets = false;

                if ($user_id > 0) {
                    // Get tickets from database for this user
                    $ticket_stmt = mysqli_prepare($connection, 
                        "SELECT * FROM tickets WHERE user_id = ? ORDER BY issued_date DESC"
                    );
                    
                    if ($ticket_stmt) {
                        mysqli_stmt_bind_param($ticket_stmt, "i", $user_id);
                        mysqli_stmt_execute($ticket_stmt);
                        $ticket_result = mysqli_stmt_get_result($ticket_stmt);
                        
                        if (mysqli_num_rows($ticket_result) > 0) {
                            $hasTickets = true;
                            
                            // Group tickets by product title and type
                            $grouped_tickets = [];
                            while ($ticket = mysqli_fetch_assoc($ticket_result)) {
                                $key = $ticket['ticket_type'] . '_' . $ticket['product_title'];
                                if (!isset($grouped_tickets[$key])) {
                                    $grouped_tickets[$key] = [];
                                }
                                $grouped_tickets[$key][] = $ticket;
                            }
                            
                            // Display tickets grouped by product
                            foreach ($grouped_tickets as $group => $tickets) {
                                list($ticket_type, $product_title) = explode('_', $group, 2);
                                $first_ticket = $tickets[0];
                                $ticket_count = count($tickets);
                                $product_total = $first_ticket['product_price'] * $ticket_count;
                                $total += $product_total;
                                
                                echo '<div class="ticket3">';
                                echo '<div class="ticket3__details">';
                                echo "<p class='movie-title'>" . ucfirst($ticket_type) . " - " . htmlspecialchars($product_title) . "</p>";
                                
                                // Display all tickets for this product
                                foreach ($tickets as $ticket) {
                                    echo "<p class='tickets'>";
                                    echo "<span class='ticket-id'>Ticket ID - " . htmlspecialchars($ticket['ticket_id']) . "</span><br>";
                                    echo "<span class='expiry-date'>Expiry Date - " . htmlspecialchars($ticket['expiry_date']) . "</span><br>";
                                    echo "<span class='amount'>Amount - ₦" . number_format($ticket['product_price']) . "</span>";
                                    echo "</p>";
                                }
                                
                                echo '</div>';
                                echo '<div class="ticket3__rip"></div>';
                                echo '<div class="ticket3__price">';
                                echo '<div class="heading">' . ($ticket_count > 1 ? 'Total' : 'Price') . '</div>';
                                echo '<div class="price">₦' . number_format($product_total) . '</div>';
                                echo '</div>';
                                echo '</div>';
                            }
                        }
                        mysqli_stmt_close($ticket_stmt);
                    }
                }

                if ($hasTickets) {
                    $tt1 = number_format($total);
                    echo "<p class='total'><strong>Grand Total: ₦$tt1</strong></p>";
                    echo '<button onclick="printTicket()" class="btn btn-primary print-btn">Print Tickets</button>';
                } else {
                    echo '<div class="alert alert-info text-center">';
                    echo '<h4>No Tickets Found</h4>';
                    echo '<p>You don\'t have any tickets yet. <a href="index.php">Browse movies and packages</a> to purchase tickets.</p>';
                    echo '</div>';
                }
                ?>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>

    <script type="module" src="cart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script>
        function printTicket() {
            const ticketContainer = document.querySelector('.ticket-container').cloneNode(true);
            const printWindow = window.open('', '_blank');
            printWindow.document.open();
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>AZERS - Ticket Print</title>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
                    <link rel="stylesheet" href="css/ticket.css">
                    <style>
                        .print-btn { display: none !important; }
                        .ticket3 {
                            margin-bottom: 20px;
                            break-inside: avoid;
                        }
                        @media print {
                            body { padding: 20px; }
                        }
                    </style>
                </head>
                <body>
                ${ticketContainer.innerHTML}
                <script>
                    window.onload = function() {
                        setTimeout(function() {
                            window.print();
                            window.close();
                        }, 300);
                    };
                <\/script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }
    </script>
</body>

</html>