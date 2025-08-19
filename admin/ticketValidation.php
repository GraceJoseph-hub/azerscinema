<?php
// enhanced_ticket_validation.php
// Start session at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is not logged in, redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: admin-registration.php");
    exit();
}

require_once 'connect.php';

// Get recent validations for display
$recent_validations = [];
try {
    $recent_stmt = $connection->prepare("
        SELECT t.*, u.fullname as user_name, a.fullname as admin_name
        FROM tickets t 
        LEFT JOIN userform u ON t.user_id = u.id 
        LEFT JOIN userform a ON t.used_by_admin = a.id
        WHERE t.is_used = 1 
        ORDER BY t.used_date DESC 
        LIMIT 10
    ");
    $recent_stmt->execute();
    $recent_result = $recent_stmt->get_result();
    
    while ($row = $recent_result->fetch_assoc()) {
        $recent_validations[] = $row;
    }
} catch (Exception $e) {
    // Handle error silently
}
?>

<!DOCTYPE HTML>
<html>
<head>
    <title>Ticket Validation - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link href="css/font-awesome.css" rel="stylesheet">
    <link href="css/home.css" rel='stylesheet' type='text/css' />
    <link href='https://fonts.googleapis.com/css?family=Roboto:400,100,300,500,700,900' rel='stylesheet' type='text/css'>
    <style>
        .validation-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
        }
        
        .validation-form {
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-primary:hover {
            background: #0056b3;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
        }
        
        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
        
        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        
        .alert-warning {
            color: #856404;
            background-color: #fff3cd;
            border-color: #ffeaa7;
        }
        
        .ticket-preview {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            display: none;
        }
        
        .ticket-preview.show {
            display: block;
            animation: fadeIn 0.3s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .ticket-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        
        .info-label {
            font-weight: 500;
            color: #666;
        }
        
        .info-value {
            color: #333;
        }
        
        .scanner-input {
            font-size: 18px;
            padding: 15px;
            text-align: center;
            letter-spacing: 2px;
        }
        
        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }
        
        .loading.show {
            display: block;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .status-valid {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-used {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .status-expired {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .validation-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .recent-validations {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .validation-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .validation-item:last-child {
            border-bottom: none;
        }
    </style>
</head>

<body>
    <?php include 'navigation.php' ?>
    <div class="nav-wrap">
        <!-- Sidebar -->
        <nav id="sidebar">
            <div class="sidebar-header">
                <h3>Menu</h3>
            </div>
            <ul class="list-unstyled components">
                <li>
                    <a href="index.php"><i class="fa fa-home"></i> Dashboard</a>
                </li>
                <li>
                    <a href="showing.php"><i class="fa fa-film"></i> Now Showing</a>
                </li>
                <li>
                    <a href="coming.php"><i class="fa fa-calendar"></i> Coming Soon</a>
                </li>
                <li class="active">
                    <a href="ticketValidation.php"><i class="fa fa-check-circle"></i> Validate Tickets</a>
                </li>
                <li>
                    <a href="slides.php"><i class="fa fa-image"></i> Slider</a>
                </li>
                <li>
                    <a href="confectionaries.php"><i class="fa fa-shopping-cart"></i> Confectionaries</a>
                </li>
                <li>
                    <a href="logout.php"><i class="fa fa-sign-out"></i> Log out</a>
                </li>
            </ul>
        </nav>

        <!-- Page Content -->
        <div class="content">
            <!-- Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light bg-light">
                <button type="button" id="sidebarCollapse" class="btn btn-info">
                    <i class="fa fa-bars"></i>
                </button>
                <a class="navbar-brand" href="#">Ticket Validation</a>
            </nav>

            <div class="validation-container">
                <h1><i class="fa fa-check-circle"></i> Ticket Validation System</h1>
                
                <div id="alert-container"></div>

                <div class="validation-form">
                    <h3> Enter Ticket ID</h3>
                    <form id="validation-form">
                        <div class="form-group">
                            <label for="ticket_id">Ticket ID:</label>
                            <input type="text" 
                                   id="ticket_id" 
                                   name="ticket_id" 
                                   class="form-control scanner-input" 
                                   placeholder="Enter ticket ID" 
                                   required 
                                   autocomplete="off"
                                   autofocus>
                        </div>
                        
                        <button type="button" id="lookup-btn" class="btn btn-primary">
                            <i class="fa fa-search"></i> Search...
                        </button>
                    </form>
                    
                    <div class="loading" id="loading">
                        <i class="fa fa-spinner fa-spin"></i> Checking ticket...
                    </div>
                    
                    <div class="ticket-preview" id="ticket-preview">
                        <h4><i class="fa fa-ticket"></i> Ticket Details</h4>
                        <div class="ticket-info" id="ticket-info">
                            <!-- Ticket details will be populated here -->
                        </div>
                        
                        <div class="form-group">
                            <label for="validation_notes">Validation Notes (Optional):</label>
                            <textarea id="validation_notes" 
                                      class="form-control" 
                                      rows="3" 
                                      placeholder="Any additional notes about this validation..."></textarea>
                        </div>
                        
                        <div class="validation-actions">
                            <button type="button" id="validate-btn" class="btn btn-success" style="display: none;">
                                <i class="fa fa-check"></i> Validate Ticket
                            </button>
                            <button type="button" id="clear-btn" class="btn btn-secondary">
                                <i class="fa fa-times"></i> Clear
                            </button>
                        </div>
                    </div>
                </div>

                <div class="recent-validations">
                    <h3><i class="fa fa-history"></i> Recent Validations</h3>
                    
                    <div id="recent-validations-list">
                        <?php if (empty($recent_validations)): ?>
                            <p>No recent validations found.</p>
                        <?php else: ?>
                            <?php foreach ($recent_validations as $validation): ?>
                                <div class="validation-item">
                                    <div class="ticket-info">
                                        <h4><?php echo htmlspecialchars($validation['product_title']); ?></h4>
                                        <div class="ticket-details">
                                            <span><i class="fa fa-user"></i> <?php echo htmlspecialchars($validation['user_name']); ?></span> | 
                                            <span><i class="fa fa-ticket"></i> <?php echo htmlspecialchars($validation['ticket_id']); ?></span> | 
                                            <span><i class="fa fa-money"></i> ₦<?php echo number_format($validation['product_price']); ?></span>
                                            <?php if (!empty($validation['validation_notes'])): ?>
                                                <br><small><i class="fa fa-comment"></i> <?php echo htmlspecialchars($validation['validation_notes']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="validation-time">
                                        <i class="fa fa-check-circle"></i>
                                        <?php echo date('M j, Y g:i A', strtotime($validation['used_date'])); ?>
                                        <br><small>by <?php echo htmlspecialchars($validation['admin_name'] ?? 'Admin'); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentTicket = null;
        
        document.addEventListener('DOMContentLoaded', function() {
            const ticketInput = document.getElementById('ticket_id');
            const lookupBtn = document.getElementById('lookup-btn');
            const validateBtn = document.getElementById('validate-btn');
            const clearBtn = document.getElementById('clear-btn');
            const loading = document.getElementById('loading');
            const ticketPreview = document.getElementById('ticket-preview');
            const alertContainer = document.getElementById('alert-container');
            
            // Focus on input
            ticketInput.focus();
            
            // Lookup ticket on button click or Enter key
            lookupBtn.addEventListener('click', lookupTicket);
            ticketInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    lookupTicket();
                }
            });
            
            // Validate ticket
            validateBtn.addEventListener('click', validateTicket);
            
            // Clear form
            clearBtn.addEventListener('click', clearForm);
            
            // Auto-lookup when ticket ID is scanned (detect rapid input)
            let inputTimeout;
            ticketInput.addEventListener('input', function() {
                clearTimeout(inputTimeout);
                inputTimeout = setTimeout(() => {
                    if (this.value.length >= 6) { // Assuming ticket IDs are at least 6 characters
                        lookupTicket();
                    }
                }, 500);
            });
        });
        
        function showAlert(message, type = 'success') {
            const alertContainer = document.getElementById('alert-container');
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.innerHTML = `
                <i class="fa fa-${type === 'success' ? 'check' : type === 'danger' ? 'exclamation-triangle' : 'info'}"></i>
                ${message}
            `;
            
            alertContainer.innerHTML = '';
            alertContainer.appendChild(alertDiv);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }
        
        function lookupTicket() {
            const ticketId = document.getElementById('ticket_id').value.trim();
            if (!ticketId) {
                showAlert('Please enter a ticket ID', 'danger');
                return;
            }
            
            const loading = document.getElementById('loading');
            const ticketPreview = document.getElementById('ticket-preview');
            
            loading.classList.add('show');
            ticketPreview.classList.remove('show');
            
            fetch(`lookup-ticketApi.php?ticket_id=${encodeURIComponent(ticketId)}`)
                .then(response => response.json())
                .then(data => {
                    loading.classList.remove('show');
                    
                    if (data.success) {
                        currentTicket = data.ticket;
                        displayTicketDetails(data.ticket, data.status);
                        ticketPreview.classList.add('show');
                        
                        const validateBtn = document.getElementById('validate-btn');
                        if (data.status === 'valid') {
                            validateBtn.style.display = 'inline-block';
                            showAlert('Ticket is valid and ready for validation', 'success');
                        } else {
                            validateBtn.style.display = 'none';
                            showAlert(data.message, data.status === 'used' ? 'danger' : 'warning');
                        }
                    } else {
                        showAlert(data.message, 'danger');
                    }
                })
                .catch(error => {
                    loading.classList.remove('show');
                    showAlert('Error looking up ticket: ' + error.message, 'danger');
                });
        }
        
        function displayTicketDetails(ticket, status) {
            const ticketInfo = document.getElementById('ticket-info');
            const statusClass = status === 'valid' ? 'status-valid' : 
                               status === 'used' ? 'status-used' : 'status-expired';
            
            ticketInfo.innerHTML = `
                <div class="info-item">
                    <span class="info-label">Status:</span>
                    <span class="status-badge ${statusClass}">${status.toUpperCase()}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Movie:</span>
                    <span class="info-value">${ticket.product_title}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Customer:</span>
                    <span class="info-value">${ticket.user.name}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span class="info-value">${ticket.user.email}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Ticket Type:</span>
                    <span class="info-value">${ticket.ticket_type}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Price:</span>
                    <span class="info-value">₦${parseFloat(ticket.product_price).toLocaleString()}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Show Date:</span>
                    <span class="info-value">${new Date(ticket.show_date).toLocaleDateString()}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Expires:</span>
                    <span class="info-value">${new Date(ticket.expiry_date).toLocaleDateString()}</span>
                </div>
                ${ticket.seat_number ? `
                <div class="info-item">
                    <span class="info-label">Seat:</span>
                    <span class="info-value">${ticket.seat_number}</span>
                </div>` : ''}
                ${ticket.cinema_location ? `
                <div class="info-item">
                    <span class="info-label">Cinema:</span>
                    <span class="info-value">${ticket.cinema_location}</span>
                </div>` : ''}
                ${ticket.is_used == 1 && ticket.used_date ? `
                <div class="info-item">
                    <span class="info-label">Used On:</span>
                    <span class="info-value">${new Date(ticket.used_date).toLocaleString()}</span>
                </div>` : ''}
                ${ticket.validated_by ? `
                <div class="info-item">
                    <span class="info-label">Validated By:</span>
                    <span class="info-value">${ticket.validated_by}</span>
                </div>` : ''}
            `;
        }
        
        function validateTicket() {
            if (!currentTicket) {
                showAlert('No ticket selected for validation', 'danger');
                return;
            }
            
            const validationNotes = document.getElementById('validation_notes').value.trim();
            const validateBtn = document.getElementById('validate-btn');
            
            validateBtn.disabled = true;
            validateBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Validating...';
            
            fetch('ticketValidationApi.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    ticket_id: currentTicket.ticket_id,
                    validation_notes: validationNotes
                })
            })
                .then(response => response.json())
                .then(data => {
                    validateBtn.disabled = false;
                    validateBtn.innerHTML = '<i class="fa fa-check"></i> Validate Ticket';
                    
                    if (data.success) {
                        showAlert(`Ticket validated successfully for ${data.ticket.user_name}`, 'success');
                        
                        // Update ticket display to show as used
                        currentTicket.is_used = 1;
                        currentTicket.used_date = data.ticket.validated_at;
                        currentTicket.validated_by = data.ticket.validated_by;
                        currentTicket.validation_notes = data.ticket.validation_notes;
                        
                        displayTicketDetails(currentTicket, 'used');
                        validateBtn.style.display = 'none';
                        
                        // Add to recent validations
                        addToRecentValidations(data.ticket);
                        
                        // Clear form after 3 seconds
                        setTimeout(() => {
                            clearForm();
                        }, 3000);
                    } else {
                        showAlert(data.message, 'danger');
                    }
                })
                .catch(error => {
                    validateBtn.disabled = false;
                    validateBtn.innerHTML = '<i class="fa fa-check"></i> Validate Ticket';
                    showAlert('Error validating ticket: ' + error.message, 'danger');
                });
        }
        
        function addToRecentValidations(ticket) {
            const recentList = document.getElementById('recent-validations-list');
            const newValidation = document.createElement('div');
            newValidation.className = 'validation-item';
            newValidation.style.background = '#f0f8f0';
            
            newValidation.innerHTML = `
                <div class="ticket-info">
                    <h4>${ticket.product_title}</h4>
                    <div class="ticket-details">
                        <span><i class="fa fa-user"></i> ${ticket.user_name}</span> | 
                        <span><i class="fa fa-ticket"></i> ${ticket.ticket_id}</span> | 
                        <span><i class="fa fa-money"></i> ₦${parseFloat(ticket.product_price).toLocaleString()}</span>
                        ${ticket.validation_notes ? `<br><small><i class="fa fa-comment"></i> ${ticket.validation_notes}</small>` : ''}
                    </div>
                </div>
                <div class="validation-time">
                    <i class="fa fa-check-circle"></i>
                    ${new Date(ticket.validated_at).toLocaleString()}
                    <br><small>by ${ticket.validated_by}</small>
                </div>
            `;
            
            // Insert at the beginning
            recentList.insertBefore(newValidation, recentList.firstChild);
            
            // Remove the background highlight after 5 seconds
            setTimeout(() => {
                newValidation.style.background = '';
            }, 5000);
        }
        
        function clearForm() {
            document.getElementById('ticket_id').value = '';
            document.getElementById('validation_notes').value = '';
            document.getElementById('ticket-preview').classList.remove('show');
            document.getElementById('validate-btn').style.display = 'none';
            document.getElementById('alert-container').innerHTML = '';
            currentTicket = null;
            
            // Focus back on input
            document.getElementById('ticket_id').focus();
        }
        
        // Sidebar toggle functionality
        document.getElementById('sidebarCollapse').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Escape to clear form
            if (e.key === 'Escape') {
                clearForm();
            }
            
            // Ctrl+V to validate (when ticket is ready)
            if (e.ctrlKey && e.key === 'v') {
                const validateBtn = document.getElementById('validate-btn');
                if (validateBtn.style.display !== 'none' && !validateBtn.disabled) {
                    e.preventDefault();
                    validateTicket();
                }
            }
        });
    </script>
</body>
</html>