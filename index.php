<?php
// Start session and include database connection
session_start();
include_once("admin/connect.php");

// Check if there are any active promo packages
$promoCheckQuery = "SELECT COUNT(*) as promo_count FROM packages WHERE status = 1 AND is_promo_active = 1";
$promoCheckResult = mysqli_query($connection, $promoCheckQuery);
$promoData = mysqli_fetch_assoc($promoCheckResult);
$hasActivePromos = ($promoData['promo_count'] > 0);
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
  <style>


  </style>
</head>

<body>
  <!-- slider -->
  <main>
    <?php include 'navbar.php'; ?>
    <section class="featured-movie">
      <div class="swiper mySwiper mySwiperOne">
        <div class="swiper-wrapper">
          <?php
          include_once("admin/connect.php");
          $query = "SELECT * FROM slide ORDER BY id ";
          $result = mysqli_query($connection, $query);
          while ($row = mysqli_fetch_array($result)) {
            $id = $row['id'];
            $title = $row['title'];
            $description = $row['description'];
            $image = $row['image'];
            $imageUrl = "admin/uploads/" . $image;
            echo "
                <div class='swiper-slide swpslideone' style='background: url($imageUrl); background-repeat: no-repeat; background-size: cover; background-position: center;'>
                  <div class='overlay'>
                    <div class='overlayText'>
                      <h2 class='overlayHeading'>$title</h2>
                      <p class='overlayTextChild'>
                        $description
                      </p>
                    </div>
                  </div>
                </div>";
          }
          ?>
        </div>

        <div class="swipercustomcontainer p-0">
          <div class="swiper mySwiper mySwiperTwo">
            <div class="swiper-wrapper">
              <?php
              include_once("admin/connect.php");
              $query = "SELECT * FROM slide ORDER BY id ";
              $result = mysqli_query($connection, $query);
              while ($row = mysqli_fetch_array($result)) {
                $id = $row['id'];
                $image = $row['image'];
                $imageUrl = "admin/uploads/" . $image;
                echo "
                <div class='swiper-slide swpslidetwo' style='background: url($imageUrl); background-repeat: no-repeat; background-size: cover; border-radius: 12px;'>
                  <img src='$imageUrl' />
                </div>";
              }
              ?>
            </div>
          </div>
        </div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
      </div>
    </section>

    <!-- Special Packages Section -->

    <?php
    if ($hasActivePromos) {
    ?>
      <section class="movie-list">
        <h2>Special Packages</h2>
        <div class="row">
          <?php
          // Get all active promo packages
          $packagesQuery = "SELECT * FROM packages WHERE status = 1 AND is_promo_active = 1 ORDER BY price ASC";
          $packagesResult = mysqli_query($connection, $packagesQuery);

          if (mysqli_num_rows($packagesResult) > 0) {
            while ($package = mysqli_fetch_assoc($packagesResult)) {
              // Split inclusions by newline and get first two
              $inclusions = explode("\n", $package['inclusions']);
              $inclusions = array_filter($inclusions); // Remove empty lines
              $firstTwoInclusions = array_slice($inclusions, 0, 2);
              $remainingCount = count($inclusions) - 2;

              // Determine package icon based on type
              $packageIcon = '';
              switch ($package['package_type']) {
                case 'couple':
                  $packageIcon = '<i class="fa fa-heart"></i> Couple';
                  break;
                case 'friends':
                  $packageIcon = '<i class="fa fa-users"></i> Friends';
                  break;
                case 'family':
                  $packageIcon = '<i class="fa fa-home"></i> Family';
                  break;
                case 'premium':
                  $packageIcon = '<i class="fa fa-star"></i> Premium';
                  break;
                default:
                  $packageIcon = '<i class="fa fa-gift"></i> Special';
              }

              echo '
                  <div class="col ">
                      <div class="package-card">
                      <div class="package-type-badge">
                          ' . $packageIcon . '
                      </div>
                      <img src="admin/uploads/' . htmlspecialchars($package['image']) . '" alt="' . htmlspecialchars($package['title']) . '">
                      <div class="package-card-content">
                          <h3>' . htmlspecialchars($package['title']) . '</h3>
                          <div class="price">₦' . number_format($package['price'], 2) . '</div>
                          <div class="inclusions">
                              ' . implode('<br>', array_map('htmlspecialchars', $firstTwoInclusions)) . '
                              ' . ($remainingCount > 0 ? '<br><span class="more-items">+ ' . $remainingCount . ' more items</span>' : '') . '
                          </div>
                          <a href="detail.php?id=' . $package['id'] . '&type=package" class="book-btn">Buy Ticket</a>
                      </div></div>
                  </div>';
            }
          } else {
            echo '<div class="no-packages">
                  <i class="fa fa-info-circle"></i>
                  <h4>No Packages Available</h4>
                  <p>Special combo packages are currently unavailable. Please check back later!</p>
              </div>';
          }
          ?>
        </div>
      </section>
    <?php
    }
    ?>

    <?php


    echo '<section class="movie-list">
  <h2>Now Showing</h2>
  <div class="movie-grid">';

    include_once("admin/connect.php");
    $query = "SELECT * FROM showing ORDER BY id";
    $result = mysqli_query($connection, $query);

    while ($row = mysqli_fetch_array($result)) {
      $id = $row['id'];
      $title = $row['title'];
      $description = $row['description'];
      $image = $row['image'];
      $imageUrl = "admin/uploads/" . $image;

      // Get the next available showtime for this movie
      $showtime_query = "SELECT show_date, show_time, cinema_location 
                      FROM showtimes 
                      WHERE movie_id = ? 
                      AND show_date >= CURDATE() 
                      -- AND (is_active = 1 OR is_active IS NULL)
                      ORDER BY show_date, show_time 
                      LIMIT 1";

      $showtime_stmt = mysqli_prepare($connection, $showtime_query);
      mysqli_stmt_bind_param($showtime_stmt, "i", $id);
      mysqli_stmt_execute($showtime_stmt);
      $showtime_result = mysqli_stmt_get_result($showtime_stmt);

      $next_showtime = null;
      if ($showtime_result && mysqli_num_rows($showtime_result) > 0) {
        $next_showtime = mysqli_fetch_assoc($showtime_result);
      }

      echo "
    <div class='movie-card'>
        <img src='$imageUrl' alt='$title'>
        <div class='movie-card-content'>
            <h3>$title</h3>
            <div class='movie-card-desc'>";
      if ($next_showtime) {
        $showtime_display = date('g:ia', strtotime($next_showtime['show_date'] . ' ' . $next_showtime['show_time']));
        echo "<small class='text-muted'> $showtime_display</small><br>";
      } else {
        echo "<small class='text-muted text-danger'>No showtimes available</small><br>";
      }

      echo "      <a class='book-btn book-btn-showing' data-id='$id' href='detail.php?id=$id&type=movie' style='text-decoration:none'>Buy Ticket</a>
            </div> 
        </div>
    </div>";
    }

    echo '</div>
</section>';
    ?>


    <section class="movie-list">
      <h2>Coming Soon</h2>
      <div class="movie-grid">
        <?php
        include_once("admin/connect.php");
        $query = "SELECT * FROM coming ORDER BY id ";
        $result = mysqli_query($connection, $query);
        while ($row = mysqli_fetch_array($result)) {
          $id = $row['id'];
          $title = $row['title'];
          $description = $row['description'];
          $image = $row['image'];
          $imageUrl = "admin/uploads/" . $image;
          echo "
            <div class='movie-card'>
              <img src='$imageUrl' alt='{movie.title}'>
              <div class='movie-card-content'>
                <h3>$title</h3>
                <a href='comingSoonDetails.php?id=$id' class='book-btn'>View More</a>
              </div>
            </div>";
        }
        ?>
      </div>
    </section>
  </main>
  <?php include 'footer.php'; ?>

  <script type="module" src="js/azers.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous">
  </script>

  <script>
    // Function to handle adding/removing items to/from cart via AJAX
    function toggleCart(itemId, itemType, packageType = null, buttonElement) {
      const isInCart = buttonElement.classList.contains('in-cart');
      const action = isInCart ? 'remove' : 'add';

      const formData = new FormData();
      formData.append('item_id', itemId);
      formData.append('item_type', itemType);
      formData.append('action', action);
      if (packageType) {
        formData.append('package_type', packageType);
      }

      // Update button to loading state
      const originalContent = buttonElement.innerHTML;
      buttonElement.disabled = true;
      buttonElement.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Processing...';

      const endpoint = action === 'add' ? 'add_to_cart.php' : 'remove_from_cart.php';

      fetch(endpoint, {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            // Update ALL cart count elements on the page
            updateCartCount(data.cartCount);

            // Toggle button state
            if (action === 'add') {
              buttonElement.classList.add('in-cart');
              buttonElement.classList.remove('btn-primary');
              buttonElement.classList.add('btn-danger');
              buttonElement.innerHTML = '<i class="fa fa-trash"></i> Remove from Cart';
            } else {
              buttonElement.classList.remove('in-cart');
              buttonElement.classList.remove('btn-danger');
              buttonElement.classList.add('btn-primary');
              buttonElement.innerHTML = '<i class="fa fa-shopping-cart"></i> Add to Cart';
            }

            buttonElement.disabled = false;

            // Optional: Show a brief success message
            showCartMessage(action === 'add' ? 'Item added to cart!' : 'Item removed from cart!');
          } else {
            // Restore original content on error
            buttonElement.innerHTML = originalContent;
            buttonElement.disabled = false;
            alert('Error: ' + data.message);
          }
        })
        .catch(error => {
          console.error('Error:', error);
          buttonElement.innerHTML = originalContent;
          buttonElement.disabled = false;
          alert('An error occurred while processing your request');
        });
    }

    // Function to update all cart count elements on the page
    function updateCartCount(count) {
      // Update all elements with cart count classes
      const cartCountElements = document.querySelectorAll('.cart-count, [data-cart-count]');
      cartCountElements.forEach(element => {
        element.textContent = count;
      });

      // If you have a cart badge, show/hide based on count
      const cartBadges = document.querySelectorAll('.cart-badge');
      cartBadges.forEach(badge => {
        if (count > 0) {
          badge.style.display = 'inline';
          badge.textContent = count;
        } else {
          badge.style.display = 'none';
        }
      });
    }

    // Function to show brief success messages (optional)
    function showCartMessage(message) {
      // Create a temporary message element
      const messageElement = document.createElement('div');
      messageElement.className = 'cart-success-message';
      messageElement.textContent = message;
      messageElement.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #7134c7ff;
        color: white;
        padding: 10px 20px;
        border-radius: 5px;
        z-index: 9999;
        font-size: 14px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        animation: slideIn 0.3s ease-out;
      `;

      document.body.appendChild(messageElement);

      // Remove after 3 seconds
      setTimeout(() => {
        messageElement.style.animation = 'slideIn 0.3s ease-out reverse';
        setTimeout(() => {
          if (messageElement.parentNode) {
            messageElement.parentNode.removeChild(messageElement);
          }
        }, 300);
      }, 3000);
    }

    // Optional: Load cart count on page load
    document.addEventListener('DOMContentLoaded', function() {
      fetch('get_cart_count.php')
        .then(response => response.json())
        .then(data => {
          updateCartCount(data.count);
        })
        .catch(error => {
          console.error('Error loading cart count:', error);
        });
    });
  </script>
</body>

</html>