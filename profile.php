<?php
// Start session at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include("admin/connect.php");
if (!$connection) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Handle ticket deletion
if (isset($_POST['delete_ticket'])) {
    $ticket_id = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT);
    
    if (!$ticket_id) {
        $_SESSION['error'] = "Invalid ticket ID";
        header("Location: profile.php");
        exit();
    }

    try {
        // Start transaction
        mysqli_begin_transaction($connection);

        // First verify the ticket belongs to the user
        $verify_sql = "SELECT id, is_used, used_date FROM tickets WHERE id = ? AND user_id = ?";
        $verify_stmt = mysqli_prepare($connection, $verify_sql);
        
        if (!$verify_stmt) {
            throw new Exception("Verification prepare failed: " . mysqli_error($connection));
        }

        mysqli_stmt_bind_param($verify_stmt, "ii", $ticket_id, $_SESSION['user_id']);
        mysqli_stmt_execute($verify_stmt);
        $verify_result = mysqli_stmt_get_result($verify_stmt);
        
        if (mysqli_num_rows($verify_result) == 0) {
            throw new Exception("Ticket not found or doesn't belong to user");
        }

        $ticket_data = mysqli_fetch_assoc($verify_result);
        
        // Additional check for used tickets
        if ($ticket_data['is_used'] == 1 && !empty($ticket_data['used_date'])) {
            $used_time = strtotime($ticket_data['used_date']);
            $current_time = time();
            $hours_since_use = ($current_time - $used_time) / 3600;
            
            if ($hours_since_use < 24) {
                throw new Exception("Cannot delete recently used tickets (within 24 hours of use)");
            }
        }

        // Delete the ticket
        $delete_sql = "DELETE FROM tickets WHERE id = ? AND user_id = ?";
        $stmt = mysqli_prepare($connection, $delete_sql);
        
        if (!$stmt) {
            throw new Exception("Delete prepare failed: " . mysqli_error($connection));
        }

        mysqli_stmt_bind_param($stmt, "ii", $ticket_id, $_SESSION['user_id']);
        $result = mysqli_stmt_execute($stmt);

        if (!$result) {
            throw new Exception("Delete execution failed: " . mysqli_error($connection));
        }

        // Commit transaction
        mysqli_commit($connection);
        $_SESSION['success'] = "Ticket deleted successfully";
        header("Location: profile.php");
        exit();

    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($connection);
        $_SESSION['error'] = "Error deleting ticket: " . $e->getMessage();
        header("Location: profile.php");
        exit();
    }
}

// Get user details
$user_id = $_SESSION['user_id'];
$user_stmt = mysqli_prepare($connection, "SELECT id, fullname, email, phone FROM userform WHERE id = ?");

if (!$user_stmt) {
    die("Error preparing user query: " . mysqli_error($connection));
}

mysqli_stmt_bind_param($user_stmt, "i", $user_id);
mysqli_stmt_execute($user_stmt);
$user_result = mysqli_stmt_get_result($user_stmt);
$user = mysqli_fetch_assoc($user_result);

// Check if user exists
if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Get user's tickets with status information
$tickets = [];
$ticket_stmt = mysqli_prepare(
    $connection,
    "SELECT t.*, a.fullname as validated_by_admin 
     FROM tickets t 
     LEFT JOIN userform a ON t.used_by_admin = a.id 
     WHERE t.user_id = ? 
     ORDER BY t.issued_date DESC"
);

if (!$ticket_stmt) {
    die("Error preparing ticket query: " . mysqli_error($connection));
}

mysqli_stmt_bind_param($ticket_stmt, "i", $user_id);
mysqli_stmt_execute($ticket_stmt);
$ticket_result = mysqli_stmt_get_result($ticket_stmt);

while ($ticket = mysqli_fetch_assoc($ticket_result)) {
    $tickets[] = $ticket;
}

// Calculate stats
$total_tickets = count($tickets);
$used_tickets = count(array_filter($tickets, function ($t) {
    return $t['is_used'] == 1;
}));
$active_tickets = count(array_filter($tickets, function ($t) {
    return $t['is_used'] == 0 && strtotime($t['expiry_date']) > time();
}));
$total_spent = array_sum(array_column($tickets, 'product_price'));
$favorite_movies = array_count_values(array_column($tickets, 'product_title'));
arsort($favorite_movies);
$favorite_movie = key($favorite_movies) ?: 'None';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Movie Tickets</title>
    <link rel="stylesheet" href="css/profile.css">
    <link rel="stylesheet" href="css/navbarr.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>

<body>
    <?php include 'navbar.php' ?>

    <main class="profile-container">
        <div class="profile-header">
            <h1>Welcome, <?php echo htmlspecialchars($user['fullname']); ?></h1>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="profile-content">
            <!-- User Info Section -->
            <section class="profile-section user-info">
                <h2><i class="bi bi-person-circle"></i> Personal Information</h2>
                <div class="user-details">
                    <div class="detail">
                        <span class="label">Full Name:</span>
                        <span class="value"><?php echo htmlspecialchars($user['fullname']); ?></span>
                    </div>
                    <div class="detail">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                    <?php if (!empty($user['phone'])): ?>
                        <div class="detail">
                            <span class="label">Phone:</span>
                            <span class="value"><?php echo htmlspecialchars($user['phone']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Stats Section -->
            <section class="profile-section stats">
                <h2><i class="bi bi-bar-chart"></i> Your Movie Stats</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $total_tickets; ?></div>
                        <div class="stat-label">Total Tickets</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $used_tickets; ?></div>
                        <div class="stat-label">Used Tickets</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $active_tickets; ?></div>
                        <div class="stat-label">Active Tickets</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">₦<?php echo number_format($total_spent); ?></div>
                        <div class="stat-label">Total Spent</div>
                    </div>
                </div>
            </section>

            <!-- Tickets Section -->
            <section class="profile-section tickets">
                <h2><i class="bi bi-ticket-perforated"></i> Your Tickets</h2>

                <?php if (empty($tickets)): ?>
                    <div class="no-tickets">
                        <p>You haven't purchased any tickets yet.</p>
                        <a href="index.php" class="btn btn-primary">Browse Movies</a>
                    </div>
                <?php else: ?>
                    <div class="ticket-filters">
                        <button class="filter-btn active" data-filter="all">All Tickets</button>
                        <button class="filter-btn" data-filter="active">Active</button>
                        <button class="filter-btn" data-filter="used">Used</button>
                        <button class="filter-btn" data-filter="expired">Expired</button>
                    </div>

                    <div class="tickets-list">
                        <?php foreach ($tickets as $ticket):
                            $is_expired = strtotime($ticket['expiry_date']) < time();
                            $is_used = $ticket['is_used'] == 1;

                            if ($is_used) {
                                $ticket_class = 'used';
                                $status_class = 'status-used';
                                $status_text = 'Used';
                            } elseif ($is_expired) {
                                $ticket_class = 'expired';
                                $status_class = 'status-expired';
                                $status_text = 'Expired';
                            } else {
                                $ticket_class = 'active';
                                $status_class = 'status-active';
                                $status_text = 'Active';
                            }
                        ?>
                            <div class="ticket-card <?php echo $ticket_class; ?>" data-ticket-id="<?php echo $ticket['id']; ?>">
                                <div class="ticket-details">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h3><?php echo htmlspecialchars($ticket['product_title']); ?></h3>
                                        <span class="ticket-status <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                    </div>

                                    <div class="detail-row">
                                        <span class="label">Purchase Date:</span>
                                        <span class="value"><?php echo date('F j, Y', strtotime($ticket['issued_date'])); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Show Date:</span>
                                        <span class="value"><?php echo date('F j, Y', strtotime($ticket['show_date'])); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Expires:</span>
                                        <span class="value <?php echo !$is_expired ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo date('F j, Y', strtotime($ticket['expiry_date'])); ?>
                                        </span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Price:</span>
                                        <span class="value">₦<?php echo number_format($ticket['product_price']); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Ticket ID:</span>
                                        <span class="value"><?php echo htmlspecialchars($ticket['ticket_id']); ?></span>
                                    </div>

                                    <?php if ($is_used && !empty($ticket['used_date'])): ?>
                                        <div class="validation-info">
                                            <i class="bi bi-check-circle"></i>
                                            <strong>Used on:</strong> <?php echo date('F j, Y g:i A', strtotime($ticket['used_date'])); ?>
                                            <?php if (!empty($ticket['validated_by_admin'])): ?>
                                                <br><strong>Validated by:</strong> <?php echo htmlspecialchars($ticket['validated_by_admin']); ?>
                                            <?php endif; ?>
                                            <?php if (!empty($ticket['validation_notes'])): ?>
                                                <br><strong>Notes:</strong> <?php echo htmlspecialchars($ticket['validation_notes']); ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="ticket-actions">
                                    <button type="button" class="btn btn-danger btn-sm delete-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteTicketModal"
                                        data-ticket-id="<?php echo $ticket['id']; ?>"
                                        data-ticket-title="<?php echo htmlspecialchars($ticket['product_title']); ?>"
                                        data-ticket-status="<?php echo $ticket_class; ?>">
                                        Delete Ticket
                                    </button>
                                    <button class="btn btn-outline-secondary btn-sm print-ticket" data-ticket-id="<?php echo $ticket['id']; ?>">
                                        Print
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteTicketModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Delete Ticket</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <p><strong>Warning!</strong> This action cannot be undone.</p>
                        <p id="modal-ticket-title">Are you sure you want to delete this ticket?</p>
                        <p id="modal-ticket-warning" class="text-danger fw-bold"></p>
                    </div>
                    <form method="post" action="profile.php">
                        <input type="hidden" name="ticket_id" id="modal-ticket-id" value="">
                        <input type="hidden" name="delete_ticket" value="1">
                        <div class="mt-4 d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Confirm Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Filter tickets
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                const filter = this.dataset.filter;
                document.querySelectorAll('.ticket-card').forEach(card => {
                    if (filter === 'all') {
                        card.style.display = 'flex';
                    } else if (card.classList.contains(filter)) {
                        card.style.display = 'flex';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });

        // Print ticket
        document.querySelectorAll('.print-ticket').forEach(btn => {
            btn.addEventListener('click', function() {
                const ticketId = this.dataset.ticketId;
                window.open(`print_ticket.php?id=${ticketId}`, '_blank');
            });
        });

        // Handle delete button clicks
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const ticketId = this.dataset.ticketId;
                const ticketTitle = this.dataset.ticketTitle;
                const ticketStatus = this.dataset.ticketStatus;
                
                // Update modal content
                document.getElementById('modal-ticket-id').value = ticketId;
                document.getElementById('modal-ticket-title').innerHTML = 
                    `Are you sure you want to delete your ticket for <strong>"${ticketTitle}"</strong>?`;
                
                // Show appropriate warning based on ticket status
                const warningEl = document.getElementById('modal-ticket-warning');
                if (ticketStatus === 'used') {
                    warningEl.textContent = 'Warning: This ticket has already been used. Deleting will remove it from your history.';
                } else if (ticketStatus === 'expired') {
                    warningEl.textContent = 'Note: This ticket has expired and can be safely deleted.';
                } else if (ticketStatus === 'active') {
                    warningEl.textContent = 'Warning: This ticket is still active! Only delete if you won\'t use it.';
                } else {
                    warningEl.textContent = '';
                }
            });
        });
    </script>
</body>
</html>