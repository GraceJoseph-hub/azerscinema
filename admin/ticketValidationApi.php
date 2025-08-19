<?php
// validate_ticket_api.php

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
    ob_clean();
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Handle POST requests for ticket validation
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    exit();
}

$ticket_id = $input['ticket_id'] ?? '';
$validation_notes = $input['validation_notes'] ?? '';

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
    
    // Start transaction
    $connection->autocommit(false);
    
    // First, verify the ticket exists and is valid
    $check_stmt = $connection->prepare("
        SELECT t.*, u.fullname as user_name, u.email as user_email
        FROM tickets t 
        LEFT JOIN userform u ON t.user_id = u.id 
        WHERE t.ticket_id = ? AND t.is_used = 0
    ");
    
    if (!$check_stmt) {
        throw new Exception('Failed to prepare check statement: ' . $connection->error);
    }
    
    $check_stmt->bind_param("s", $ticket_id);
    
    if (!$check_stmt->execute()) {
        throw new Exception('Failed to execute check query: ' . $check_stmt->error);
    }
    
    $result = $check_stmt->get_result();
    
    if (!$ticket = $result->fetch_assoc()) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Ticket not found or already used']);
        exit();
    }
    
    // Check if ticket is expired
    if (strtotime($ticket['expiry_date']) < time()) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Ticket has expired']);
        exit();
    }
    
    // Get admin details
    $admin_stmt = $connection->prepare("SELECT fullname FROM userform WHERE id = ?");
    if (!$admin_stmt) {
        throw new Exception('Failed to prepare admin statement: ' . $connection->error);
    }
    
    $admin_stmt->bind_param("i", $_SESSION['user_id']);
    $admin_stmt->execute();
    $admin_result = $admin_stmt->get_result();
    $admin = $admin_result->fetch_assoc();
    $admin_name = $admin['fullname'] ?? 'Admin';
    
    // Update ticket as used
    $update_stmt = $connection->prepare("
        UPDATE tickets 
        SET is_used = 1, 
            used_date = NOW(), 
            used_by_admin = ?, 
            validation_notes = ?
        WHERE ticket_id = ? AND is_used = 0
    ");
    
    if (!$update_stmt) {
        throw new Exception('Failed to prepare update statement: ' . $connection->error);
    }
    
    $update_stmt->bind_param("iss", $_SESSION['user_id'], $validation_notes, $ticket_id);
    
    if (!$update_stmt->execute()) {
        throw new Exception('Failed to execute update query: ' . $update_stmt->error);
    }
    
    if ($update_stmt->affected_rows === 0) {
        throw new Exception('Ticket may have been used by another admin');
    }
    
    // Commit transaction
    $connection->commit();
    $connection->autocommit(true);
    
    // Return success response
    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Ticket validated successfully',
        'ticket' => [
            'ticket_id' => $ticket_id,
            'user_name' => $ticket['user_name'],
            'user_email' => $ticket['user_email'],
            'product_title' => $ticket['product_title'],
            'product_price' => $ticket['product_price'],
            'validated_at' => date('Y-m-d H:i:s'),
            'validated_by' => $admin_name,
            'validation_notes' => $validation_notes
        ]
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    if (isset($connection)) {
        $connection->rollback();
        $connection->autocommit(true);
    }
    
    // Log the error for debugging
    error_log("Ticket validation error: " . $e->getMessage());
    
    ob_clean();
    echo json_encode([
        'success' => false, 
        'message' => 'Validation failed. Please try again.'
    ]);
}
?>