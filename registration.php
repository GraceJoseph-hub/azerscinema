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

$registerMessage = "";
$registerSuccess = false;

// Handle Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_submit'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordconfirm = $_POST['passwordconfirm'] ?? '';

    if (empty($fullname) || empty($email) || empty($phone) || empty($password) || empty($passwordconfirm)) {
        $registerMessage = "Please fill in all fields.";
    } elseif (!preg_match("/^[a-zA-Z ]*$/", $fullname)) {
        $registerMessage = "Full name should only contain letters and spaces.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $registerMessage = "Please enter a valid email address.";
    } elseif (!preg_match("/^(\+234|234|0)?[789][01]\d{8}$/", $phone)) {
        $registerMessage = "Please enter a valid Nigerian phone number (e.g., 08012345678, +2348012345678).";
    } elseif ($password !== $passwordconfirm) {
        $registerMessage = "Passwords do not match.";
    } else {
        // Normalize phone number (remove +234 or 234 prefix and ensure it starts with 0)
        $normalizedPhone = preg_replace('/^(\+234|234)/', '0', $phone);
        
        $stmt = mysqli_prepare($connection, "SELECT id FROM userform WHERE email = ? OR fullname = ? OR phone = ?");
        mysqli_stmt_bind_param($stmt, "sss", $email, $fullname, $normalizedPhone);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $registerMessage = "User with this name, email, or phone number already exists.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($connection, "INSERT INTO userform (fullname, email, phone, password) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssss", $fullname, $email, $normalizedPhone, $hashed_password);
            if (mysqli_stmt_execute($stmt)) {
                // Set session and redirect to checkout
                $_SESSION['user_id'] = mysqli_insert_id($connection);
                $_SESSION['user_name'] = $fullname;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_phone'] = $normalizedPhone;

                header("Location: cart.php");
                exit();
            } else {
                $registerMessage = "Database error: " . mysqli_error($connection);
            }
        }
        mysqli_stmt_close($stmt);
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register</title>
  <!-- <link rel="stylesheet" href="css/cart.css" /> -->
  <link rel="stylesheet" href="css/register.css" />
  <link rel="stylesheet" href="css/navbarr.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>


<?php include 'navbar.php'; ?>

<section class="forms-section" style="padding-top: 100px">
  <h1 class="section-title">Please sign up to proceed</h1>
  <div class="forms">
    <div class="form-wrapper is-active">
      <form method="post" class="form form-signup">
        <fieldset>
          <div class="input-block">
            <label for="fullname">Full Name</label>
            <input id="signup-name" type="text" name="fullname" required>
          </div>
          <div class="input-block">
            <label for="email">E-mail</label>
            <input id="signup-email" type="email" name="email" required>
          </div>
          <div class="input-block">
            <label for="phone">Phone Number</label>
            <input id="signup-phone" type="tel" name="phone" placeholder="08012345678 or +2348012345678" required>
            <!-- <small class="form-text text-muted">Enter your Nigerian phone number</small> -->
          </div>
          <div class="input-block">
            <label for="password">Password</label>
            <input id="signup-password" type="password" name="password" required>
          </div>
          <div class="input-block">
            <label for="password-confirm">Confirm Password</label>
            <input id="signup-password-confirm" type="password" name="passwordconfirm" required>
          </div>
        </fieldset>
        <button type="submit" name="register_submit" class="btn btn-primary">Continue</button>

        <div class="mt-3 text-center">
          <a href="login.php">Already have an account? Log in</a>
        </div>


        <?php if (!empty($registerMessage)): ?>
          <div class="alert <?php echo $registerSuccess ? 'alert-success' : 'alert-danger'; ?> mt-3">
            <?php echo htmlspecialchars($registerMessage); ?>
          </div>
        <?php endif; ?>
      </form>
    </div>
  </div>
</section>

<script type="module" src="cart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
</body>
</html>