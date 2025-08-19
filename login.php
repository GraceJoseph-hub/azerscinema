<?php
// Start session at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("admin/connect.php");

// Check connection
if (!$connection) {
    die("Database connection failed. Please check your connection settings.");
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: cart.php");
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_email']) && isset($_POST['login_password'])) {
    $email = trim($_POST['login_email']);
    $password = $_POST['login_password'];
    $loginError = '';

    if (empty($email) || empty($password)) {
        $loginError = "Please fill in all fields.";
    } else {
        // Check if user exists
        $stmt = mysqli_prepare($connection, "SELECT id, fullname, email, password FROM userform WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $user['password'])) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_email'] = $user['email'];
                header("Location: cart.php");
                exit();
            } else {
                $loginError = "Invalid email or password.";
            }
        } else {
            $loginError = "Invalid email or password.";
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Movie Tickets</title>
    <link rel="stylesheet" href="css/login.css">
    <link rel="stylesheet" href="css/navbarr.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <?php include 'navbar.php' ?>
    
    <section class="login-section">
        <div class="login-container">
            <h1>Login to Your Account</h1>
            
            <?php if (isset($loginError)): ?>
                <div class="alert alert-danger"><?php echo $loginError; ?></div>
            <?php endif; ?>
            
            <form method="post" class="login-form">
                <div class="form-group">
                    <label for="login-email">Email Address</label>
                    <input type="email" id="login-email" name="login_email" required>
                </div>
                
                <div class="form-group">
                    <label for="login-password">Password</label>
                    <input type="password" id="login-password" name="login_password" required>
                </div>
                
                <button type="submit" class="btn-login">Login</button>
                
                <div class="form-footer">
                    <p>Don't have an account? <a href="registration.php">Sign up here</a></p>
                    <!-- <p><a href="forgot_password.php">Forgot your password?</a></p> -->
                </div>
            </form>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>