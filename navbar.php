<?php
// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize cart count
$cartCount = 0;

// Only count movies and packages from session (remove confectionaries and cookie check)
if (isset($_SESSION['cart'])) {
    // Count only movie and package items (not quantities)
    $cartCount += isset($_SESSION['cart']['movies']) ? count($_SESSION['cart']['movies']) : 0;
    $cartCount += isset($_SESSION['cart']['packages']) ? count($_SESSION['cart']['packages']) : 0;

    // Debug output
    error_log("NAVBAR - Cart Count Calculation:");
    error_log("Movies: " . (isset($_SESSION['cart']['movies']) ? count($_SESSION['cart']['movies']) : 0));
    error_log("Packages: " . (isset($_SESSION['cart']['packages']) ? count($_SESSION['cart']['packages']) : 0));
    error_log("Total Count: $cartCount");
}

// Remove cookie check entirely - we should only use session
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Azers Cinema</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

    <link rel="stylesheet" href="css/styles.css" />
    <link rel="stylesheet" href="css/navbarr.css" />
    <link rel="stylesheet" href="css/movie-ctg.css" />
    <!-- FONT -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
</head>

<body>
    <nav class="navbar navbar-expand-md m-0" style="height:auto">
        <a class="navbar-brand" href="#">
            <div class="logo">
                <img src="./img/logo.png" alt="" class="logo-el" />
            </div>
        </a>
        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="offcanvas"
            data-bs-target="#offcanvasDarkNavbar"
            aria-controls="offcanvasDarkNavbar"
            aria-label="Toggle navigation">
            <img
                src="https://i.ibb.co/Kjvs6VC/list-2.png"
                alt="list-1"
                border="0"
                style="width: 30px; height: 30px" />
        </button>
        <div
            class="offcanvas offcanvas-end text-bg-dark"
            tabindex="-1"
            id="offcanvasDarkNavbar"
            aria-labelledby="offcanvasDarkNavbarLabel">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title" id="offcanvasDarkNavbarLabel">
                    <div class="logo">
                        <img src="./img/logo.png" alt="" class="logo-el" />
                    </div>
                </h5>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="offcanvas"
                    aria-label="Close">
                    <img
                        src="https://i.ibb.co/3YwrNW6/close.png"
                        alt="close"
                        border="0"
                        style="width: 17px; height: 17px" />
                </button>
            </div>
            <div class="offcanvas-body">
                <ul class="navbar-nav justify-content-center flex-grow-1 px-3">
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="aboutus.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contactus.php">Contact</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">Profile</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>


                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="registration.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <form class="d-flex nav-form" role="search">
                    <input
                        class="form-control me-2 nav-search"
                        type="search"
                        placeholder="Search"
                        aria-label="Search" />
                    <button class="btn btn-outline-danger text-light nav-button" type="submit">
                        Search
                    </button>
                </form>
            </div>
        </div>
        <!-- <a href="registration.php" class="cart-icon"> -->
        <!-- <?php if (isset($_SESSION['user_id'])): ?>
            <a href="cart.php" class="cart-icon">
            <?php else: ?>
                <a href="registration.php" class="cart-icon">
                <?php endif; ?>
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path
                        d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                <span class="cart-count">
                    <?php echo $cartCount; ?>
                </span>
                </a> -->

        <a href="cart.php" class="cart-icon">
            <svg
                xmlns="http://www.w3.org/2000/svg"
                width="24"
                height="24"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round">
                <circle cx="9" cy="21" r="1"></circle>
                <circle cx="20" cy="21" r="1"></circle>
                <path
                    d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
            </svg>
            <span class="cart-count">
                <?php echo $cartCount; ?>
            </span>
        </a>
    </nav>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Function to update cart count consistently
            function updateCartCount() {
                fetch('get_cart_count.php')
                    .then(response => {
                        if (!response.ok) throw new Error('Network response was not ok');
                        return response.json();
                    })
                    .then(data => {
                        console.log('Cart count received:', data.count);
                        const cartCountElements = document.querySelectorAll('.cart-count');
                        cartCountElements.forEach(element => {
                            element.textContent = data.count;
                        });
                    })
                    .catch(error => {
                        console.error('Error fetching cart count:', error);
                    });
            }

            // Update cart count on page load
            updateCartCount();

            // Listen for custom cart update events
            document.addEventListener('cartUpdated', function(e) {
                console.log('Cart updated event received:', e.detail);
                const cartCountElements = document.querySelectorAll('.cart-count');
                cartCountElements.forEach(element => {
                    element.textContent = e.detail.count;
                });
            });

            // Clear cart on success pages
            if (window.location.pathname.includes('payment_success.php') ||
                window.location.pathname.includes('ticket.php')) {
                document.querySelectorAll('.cart-count').forEach(el => el.textContent = '0');
            }
        });
    </script>
</body>

</html>