<?php
session_start();
include("connect.php"); // Make sure this defines $connection (not $connection)

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Sanitize and validate input
    $email = strtolower(trim($_POST['login_email'] ?? ''));
    $password = $_POST['login_password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Email and password are required.";
    } else {
        // 2. Check if user exists
        $stmt = $connection->prepare("SELECT id, email, password FROM adminform WHERE email = ?");
        if (!$stmt) {
            die("Prepare failed: " . $connection->error); // Debug database errors
        }
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        // 3. Verify credentials
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if ($password === $user['password']) {
                // Login success
                $_SESSION['user_id'] = $user['id']; // Store ID instead of email
                $_SESSION['user_email'] = $user['email'];
                header("Location: index.php");
                exit();
            } else {
                $error = "Invalid email or password."; // Generic error (security best practice)
            }
        } else {
            $error = "Invalid email or password."; // Same message to prevent user enumeration
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login</title>
  <link rel="stylesheet" href="css/admin-registration.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body>
  <section class="forms-section" style="padding-top: 100px">
    <h1 class="section-title">Admin Login</h1>
    <div class="forms">
      <div class="form-wrapper is-active">
        <form method="post" action="" class="form form-login">
          <fieldset>
            <legend>Please enter your email and password to login</legend>
            <div class="input-block">
              <label for="login-email">E-mail</label>
              <input id="login-email" type="email" name="login_email" required>
            </div>
            <div class="input-block">
              <label for="login-password">Password</label>
              <input id="login-password" type="password" name="login_password" required>
            </div>
            <?php if (isset($error)): ?>
              <p style="color: red;"><?php echo $error; ?></p>
            <?php endif; ?>
          </fieldset>
          <input type="submit" value="Log in" class="btn-login">
        </form>
      </div>
    </div>
  </section>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>