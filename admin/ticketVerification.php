<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is admin
// if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
//     header("Location: login.php");
//     exit();
// }

// Connect to DB
include("connect.php");
if (!$connection) {
    die("Database connection failed. Please check your connection settings.");
}

// Handle ticket verification
$verificationMessage = '';
$ticketDetails = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ticket_id'])) {
    $ticket_id = trim($_POST['ticket_id']);

    // Get ticket details with error handling
    $stmt = mysqli_prepare($connection, "SELECT * FROM tickets WHERE ticket_id = ?");
    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($connection));
    }

    mysqli_stmt_bind_param($stmt, "s", $ticket_id);
    if (!mysqli_stmt_execute($stmt)) {
        die("Execute failed: " . mysqli_stmt_error($stmt));
    }

    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        die("Get result failed: " . mysqli_error($connection));
    }

    $ticketDetails = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($ticketDetails) {
        // Get actual column values from your database structure
        $status = isset($ticketDetails['status']) ? $ticketDetails['status'] : 'active';
        $used_at = isset($ticketDetails['used_at']) ? $ticketDetails['used_at'] : null;
        $expiry_date = isset($ticketDetails['expiry_date']) ? $ticketDetails['expiry_date'] : null;

        if ($status == 'used') {
            $verificationMessage = '<div class="alert alert-warning">This ticket has already been used' . ($used_at ? ' on ' . $used_at : '') . '</div>';
        } else if ($status == 'cancelled') {
            $verificationMessage = '<div class="alert alert-danger">This ticket has been cancelled</div>';
        } else if ($expiry_date && strtotime($expiry_date) < time()) {
            $verificationMessage = '<div class="alert alert-danger">This ticket expired on ' . $expiry_date . '</div>';
        } else {
            // Ticket is valid - handle verification
            if (isset($_POST['verify_ticket'])) {
                $updateStmt = mysqli_prepare($connection, "UPDATE tickets SET status = 'used', used_at = NOW() WHERE ticket_id = ?");
                if (!$updateStmt) {
                    die("Prepare failed: " . mysqli_error($connection));
                }

                mysqli_stmt_bind_param($updateStmt, "s", $ticket_id);
                if (mysqli_stmt_execute($updateStmt)) {
                    $verificationMessage = '<div class="alert alert-success">Ticket successfully verified and marked as used</div>';
                    $ticketDetails['status'] = 'used';
                    $ticketDetails['used_at'] = date('Y-m-d H:i:s');
                } else {
                    $verificationMessage = '<div class="alert alert-danger">Error updating ticket: ' . mysqli_stmt_error($updateStmt) . '</div>';
                }
                mysqli_stmt_close($updateStmt);
            } else {
                $verificationMessage = '<div class="alert alert-info">Ticket is valid and ready for verification</div>';
            }
        }
    } else {
        $verificationMessage = '<div class="alert alert-danger">Ticket not found in our system</div>';
    }
}

// Helper function to safely execute queries and get count
function getTicketCount($connection, $query)
{
    $result = mysqli_query($connection, $query);
    if (!$result) {
        error_log("Query failed: " . mysqli_error($connection) . " - Query: " . $query);
        return 0;
    }
    $row = mysqli_fetch_assoc($result);
    mysqli_free_result($result);
    return $row ? (int)$row['count'] : 0;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AZERS - Ticket Verification</title>
    <link rel="stylesheet" href="css/ticketVerification.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

</head>

<body>
    <!-- <?php include 'admin-navbar.php'; ?> -->

    <div class="container">
        <div class="verification-container">
            <h1 class="text-center ticket-header mb-4">
                <i class="bi bi-ticket-perforated"></i> Ticket Verification
            </h1>

            <!-- Search Form -->
            <form method="POST" class="mb-5">
                <div class="input-group">
                    <input type="text" name="ticket_id" class="form-control form-control-lg"
                        placeholder="Enter Ticket ID" required
                        value="<?= isset($_POST['ticket_id']) ? htmlspecialchars($_POST['ticket_id']) : '' ?>">
                    <button class="btn btn-primary btn-lg" type="submit">
                        <i class="bi bi-search"></i> Verify
                    </button>
                </div>
            </form>

            <?php if ($verificationMessage): ?>
                <?= $verificationMessage ?>
            <?php endif; ?>

            <?php if ($ticketDetails):
                // Get actual column values from your database structure
                $status = isset($ticketDetails['status']) ? $ticketDetails['status'] : 'active';
                $used_at = isset($ticketDetails['used_at']) ? $ticketDetails['used_at'] : null;
                $expiry_date = isset($ticketDetails['expiry_date']) ? $ticketDetails['expiry_date'] : null;

                $is_used = ($status == 'used');
                $is_cancelled = ($status == 'cancelled');
                $is_expired = $expiry_date ? (strtotime($expiry_date) < time()) : false;
                $status_class = $is_used ? 'used' : ($is_cancelled ? 'cancelled' : ($is_expired ? 'expired' : 'valid'));
            ?>
                <!-- Ticket Details Card -->
                <div class="card ticket-card <?= $status_class ?> mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <img src="<?= htmlspecialchars($ticketDetails['product_img']) ?>"
                                    alt="Movie Poster" class="ticket-image img-fluid">
                            </div>
                            <div class="col-md-8">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h3 class="card-title"><?= htmlspecialchars($ticketDetails['product_title'] ?? 'N/A') ?></h3>
                                    <span class="status-badge badge 
                                        <?= ($is_used ? 'bg-danger' : ($is_cancelled ? 'bg-warning' : ($is_expired ? 'bg-secondary' : 'bg-success'))) ?>">
                                        <?= ($is_used ? 'USED' : ($is_cancelled ? 'CANCELLED' : ($is_expired ? 'EXPIRED' : 'VALID'))) ?>
                                    </span>
                                </div>

                                <ul class="list-group list-group-flush mb-3">
                                    <li class="list-group-item">
                                        <strong><i class="bi bi-ticket-detailed"></i> Ticket ID:</strong>
                                        <?= htmlspecialchars($ticketDetails['ticket_id'] ?? 'N/A') ?>
                                    </li>
                                    <li class="list-group-item">
                                        <strong><i class="bi bi-cash-stack"></i> Price:</strong>
                                        ₦<?= number_format($ticketDetails['product_price'] ?? 0) ?>
                                    </li>
                                    <li class="list-group-item">
                                        <strong><i class="bi bi-calendar-check"></i> Issued Date:</strong>
                                        <?= isset($ticketDetails['issued_date']) ? date('M d, Y H:i', strtotime($ticketDetails['issued_date'])) : 'N/A' ?>
                                    </li>
                                    <li class="list-group-item">
                                        <strong><i class="bi bi-calendar-x"></i> Expiry Date:</strong>
                                        <?= $expiry_date ? date('M d, Y H:i', strtotime($expiry_date)) : 'N/A' ?>
                                    </li>
                                    <?php if ($is_used && $used_at): ?>
                                        <li class="list-group-item">
                                            <strong><i class="bi bi-clock-history"></i> Used Date:</strong>
                                            <?= date('M d, Y H:i', strtotime($used_at)) ?>
                                        </li>
                                    <?php endif; ?>
                                </ul>

                                <?php if ($status == 'active' && !$is_expired): ?>
                                    <form method="POST">
                                        <input type="hidden" name="ticket_id" value="<?= htmlspecialchars($ticketDetails['ticket_id'] ?? '') ?>">
                                        <button type="submit" name="verify_ticket" class="btn btn-success btn-lg w-100">
                                            <i class="bi bi-check-circle"></i> Verify & Mark as Used
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customer Information -->
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-person"></i> Customer Information</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $customerStmt = mysqli_prepare($connection, "SELECT * FROM userform WHERE id = ?");
                        if ($customerStmt) {
                            mysqli_stmt_bind_param($customerStmt, "i", $ticketDetails['user_id']);
                            if (mysqli_stmt_execute($customerStmt)) {
                                $customerResult = mysqli_stmt_get_result($customerStmt);
                                $customer = mysqli_fetch_assoc($customerResult);
                                mysqli_stmt_close($customerStmt);
                            } else {
                                $customer = null;
                                mysqli_stmt_close($customerStmt);
                            }
                        } else {
                            $customer = null;
                        }

                        if ($customer): ?>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Name:</strong> <?= htmlspecialchars($customer['fullname'] ?? 'N/A') ?></p>
                                    <p><strong>Email:</strong> <?= htmlspecialchars($customer['email'] ?? 'N/A') ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>User ID:</strong> <?= htmlspecialchars($customer['id'] ?? 'N/A') ?></p>
                                    <p><strong>Account Status:</strong>
                                        <?php
                                        if (isset($customer['isverified']) && $customer['isverified'] == 1) {
                                            echo '<span class="badge bg-success">Verified</span>';
                                        } else {
                                            echo '<span class="badge bg-warning">Not Verified</span>';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Customer information not available</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quick Stats -->
            <div class="row mt-5">
                <div class="col-md-4 mb-3">
                    <div class="card text-white bg-primary h-100">
                        <div class="card-body">
                            <h5 class="card-title">Total Tickets</h5>
                            <?php
                            $totalTickets = getTicketCount($connection, "SELECT COUNT(*) as count FROM tickets");
                            ?>
                            <h2 class="card-text"><?= number_format($totalTickets) ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card text-white bg-success h-100">
                        <div class="card-body">
                            <h5 class="card-title">Valid Tickets</h5>
                            <?php
                            $validTickets = getTicketCount($connection, "SELECT COUNT(*) as count FROM tickets WHERE status = 'active' AND expiry_date > NOW()");
                            ?>
                            <h2 class="card-text"><?= number_format($validTickets) ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card text-white bg-danger h-100">
                        <div class="card-body">
                            <h5 class="card-title">Used Tickets</h5>
                            <?php
                            $usedTickets = getTicketCount($connection, "SELECT COUNT(*) as count FROM tickets WHERE status = 'used'");
                            ?>
                            <h2 class="card-text"><?= number_format($usedTickets) ?></h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Focus the search input on page load
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelector('input[name="ticket_id"]').focus();
        });
    </script>
</body>

</html>