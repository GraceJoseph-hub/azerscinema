<?php
// Start session
session_start();

// Include database connection
include("admin/connect.php");

// Fetch cart from cookie
$cart = [];
if (isset($_COOKIE['cart'])) {
    $cart = json_decode($_COOKIE['cart'], true);
}

// Handle toggle cart action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_cart'])) {
    $item_id = $_POST['item_id'];

    // Toggle: Remove if exists, otherwise add
    if (isset($cart[$item_id])) {
        unset($cart[$item_id]);
    } else {
        $cart[$item_id] = [
            'id' => $item_id,
            'quantity' => 1,
            
        ];
    }

    // Update cookie
    setcookie('cart', json_encode($cart), time() + (86400 * 30), "/");

    // Redirect to avoid form resubmission
    header("Location: comingSoonDetails.php?id=" . $item_id);
    exit();
}

// Handle fetching movie details
$row = null;
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $sql = "SELECT * FROM coming WHERE id = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CineTix - Movie Details</title>
  <link rel="stylesheet" href="css/detail.css">
  <link rel="stylesheet" href="css/navbarr.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous" />
</head>

<body>
<?php include 'navbar.php'; ?>
<main class="movie-detail">
  <?php if ($row): ?>
  <div class="movie-info">
    <div class="movie-poster">
      <img src="admin/uploads/<?php echo htmlspecialchars($row["image"]); ?>" alt="<?php echo htmlspecialchars($row["title"]); ?>">
    </div>

    <div class="movie-description">
      <h1><?php echo htmlspecialchars($row["title"]); ?></h1>
      <div class="movie-meta">
        <span>2019</span>
        <span>3h 1min</span>
        <span>Action, Adventure, Drama</span>
      </div>
      <p class="movie-synopsis">
        <?php echo htmlspecialchars($row["description"]); ?>
      </p>

      <!-- Toggle Cart Button -->
      <!-- <form method="post" action="comingSoonDetails.php?id=<?php echo htmlspecialchars($row["id"]); ?>">
        <input type="hidden" name="item_id" value="<?php echo htmlspecialchars($row["id"]); ?>">
        <input type="submit" name="toggle_cart"
          value="<?php echo isset($cart[$row["id"]]) ? 'Remove from Cart' : 'Add to Cart'; ?>"
          style="padding: 10px 50px; border: none; border-radius: 10px; font-size:17px; color: white;
          background-color: <?php echo isset($cart[$row["id"]]) ? 'gray' : '#ff4786'; ?>;">
      </form> -->
    </div>
  </div>
  <?php else: ?>
    <p>Movie not found!</p>
  <?php endif; ?>
</main>

<?php include 'footer.php'; ?>

<script type="module" src="details.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
  integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous">
</script>
</body>
</html>

