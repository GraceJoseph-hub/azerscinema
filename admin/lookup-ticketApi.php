<?php
// lookup_ticket_api.php

// Prevent any output before JSON headers
ob_start();

// Set JSON header immediately
header('Content-Type: application/json');

// Disable error display to prevent HTML in JSON response
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if (!isset($_SESSION['user_id'])) {
    ob_clean(); // Clear any output buffer
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Handle GET requests for ticket lookup
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$ticket_id = $_GET['ticket_id'] ?? '';

if (empty($ticket_id)) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Ticket ID is required']);
    exit();
}

try {
    // Include database connection
    require_once 'connect.php';
    
    if (!$connection) {
        throw new Exception('Database connection failed');
    }
    
    // Get ticket details with user and validation info
    $stmt = $connection->prepare("
        SELECT t.*, 
               u.fullname as user_name, 
               u.email as user_email, 
               u.phone as user_phone,
               a.fullname as validated_by_admin
        FROM tickets t 
        LEFT JOIN userform u ON t.user_id = u.id 
        LEFT JOIN userform a ON t.used_by_admin = a.id
        WHERE t.ticket_id = ?
    ");
    
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . $connection->error);
    }
    
    $stmt->bind_param("s", $ticket_id);
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to execute query: ' . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    if (!$ticket = $result->fetch_assoc()) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Ticket not found']);
        exit();
    }
    
    // Determine ticket status
    $current_time = time();
    $expiry_time = strtotime($ticket['expiry_date']);
    $is_expired = $expiry_time < $current_time;
    $is_used = $ticket['is_used'] == 1;
    
    if ($is_used) {
        $status = 'used';
        $status_message = 'Ticket has already been used on ' . date('M j, Y g:i A', strtotime($ticket['used_date']));
    } elseif ($is_expired) {
        $status = 'expired';
        $status_message = 'Ticket expired on ' . date('M j, Y', $expiry_time);
    } else {
        // Check if ticket has a status column and if it's not active
        if (isset($ticket['status']) && $ticket['status'] !== 'active') {
            $status = $ticket['status'];
            $status_message = 'Ticket status is ' . ucfirst($ticket['status']);
        } else {
            $status = 'valid';
            $status_message = 'Ticket is valid and ready to use';
        }
    }
    
    // Clear output buffer and send JSON response
    ob_clean();
    echo json_encode([
        'success' => true,
        'status' => $status,
        'message' => $status_message,
        'ticket' => [
            'id' => $ticket['id'],
            'ticket_id' => $ticket['ticket_id'],
            'product_title' => $ticket['product_title'],
            'product_price' => $ticket['product_price'],
            'ticket_type' => $ticket['ticket_type'] ?? 'Standard',
            'show_date' => $ticket['show_date'],
            'show_time' => $ticket['show_time'] ?? null,
            'seat_number' => $ticket['seat_number'] ?? null,
            'cinema_location' => $ticket['cinema_location'] ?? null,
            'issued_date' => $ticket['issued_date'],
            'expiry_date' => $ticket['expiry_date'],
            'is_used' => $ticket['is_used'],
            'used_date' => $ticket['used_date'],
            'validation_notes' => $ticket['validation_notes'] ?? null,
            'user' => [
                'name' => $ticket['user_name'],
                'email' => $ticket['user_email'],
                'phone' => $ticket['user_phone'] ?? null
            ],
            'validated_by' => $ticket['validated_by_admin']
        ]
    ]);
    
} catch (Exception $e) {
    // Log the error for debugging
    error_log("Ticket lookup error: " . $e->getMessage());
    
    ob_clean();
    echo json_encode([
        'success' => false, 
        'message' => 'Database error occurred. Please try again.'
    ]);
}
?>