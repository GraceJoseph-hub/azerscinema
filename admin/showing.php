<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: admin-registration.php");
    exit();
}

include("connect.php"); 

// Handle AJAX request for getting movie data
if (isset($_GET['get_movie']) && isset($_GET['id'])) {
    $movie_id = $_GET['id'];

    // Get movie data
    $movie_sql = "SELECT * FROM showing WHERE id = ?";
    $stmt = mysqli_prepare($connection, $movie_sql);
    mysqli_stmt_bind_param($stmt, "i", $movie_id);
    mysqli_stmt_execute($stmt);
    $movie_result = mysqli_stmt_get_result($stmt);
    $movie = mysqli_fetch_assoc($movie_result);

    // Get showtimes data
    $showtimes_sql = "SELECT * FROM showtimes WHERE movie_id = ?";
    $stmt = mysqli_prepare($connection, $showtimes_sql);
    mysqli_stmt_bind_param($stmt, "i", $movie_id);
    mysqli_stmt_execute($stmt);
    $showtimes_result = mysqli_stmt_get_result($stmt);
    $showtimes = mysqli_fetch_all($showtimes_result, MYSQLI_ASSOC);

    // Return JSON response
    header('Content-Type: application/json');
    echo json_encode(['movie' => $movie, 'showtimes' => $showtimes]);
    exit();
}

// Handle movie edit/update
if (isset($_POST['edit_movie'])) {
    $movie_id = $_POST['id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $duration = $_POST['duration'];
    $genre = $_POST['genre'];
    $year = $_POST['year'];
    $price = $_POST['price'];
    $adult_price = $_POST['adult_price'];
    $children_price = $_POST['children_price'];
    $existing_image = $_POST['existing_image'];

    // Handle image upload
    $image = $existing_image; // Keep existing image by default

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $new_image = $_FILES['image']['name'];
        $target = "uploads/" . basename($new_image);

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $image = $new_image;

            // Optionally delete old image
            if ($existing_image && file_exists("uploads/" . $existing_image)) {
                unlink("uploads/" . $existing_image);
            }
        }
    }

    // Update movie with price fields
    $update_sql = "UPDATE showing SET title = ?, description = ?, image = ?, duration = ?, genre = ?, year = ?, price = ?, adult_price = ?, children_price = ? WHERE id = ?";
    $stmt = mysqli_prepare($connection, $update_sql);
    mysqli_stmt_bind_param($stmt, "sssssiiddi", $title, $description, $image, $duration, $genre, $year, $price, $adult_price, $children_price, $movie_id);
    $movie_updated = mysqli_stmt_execute($stmt);

    if ($movie_updated) {
        // Delete existing showtimes
        $delete_showtimes_sql = "DELETE FROM showtimes WHERE movie_id = ?";
        $stmt = mysqli_prepare($connection, $delete_showtimes_sql);
        mysqli_stmt_bind_param($stmt, "i", $movie_id);
        mysqli_stmt_execute($stmt);

        // Insert new showtimes
        if (isset($_POST['show_date']) && is_array($_POST['show_date'])) {
            $showtimes_sql = "INSERT INTO showtimes (movie_id, cinema_location, show_date, show_time) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($connection, $showtimes_sql);

            for ($i = 0; $i < count($_POST['show_date']); $i++) {
                if (!empty($_POST['show_date'][$i]) && !empty($_POST['show_time'][$i]) && !empty($_POST['cinema_location'][$i])) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "isss",
                        $movie_id,
                        $_POST['cinema_location'][$i],
                        $_POST['show_date'][$i],
                        $_POST['show_time'][$i]
                    );
                    mysqli_stmt_execute($stmt);
                }
            }
        }

        // Return success response for AJAX
        if (isset($_POST['ajax'])) {
            echo json_encode(['success' => true]);
            exit();
        }

        header("Location: showing.php?updated=1");
        exit();
    } else {
        // Return error response for AJAX
        if (isset($_POST['ajax'])) {
            echo json_encode(['success' => false, 'error' => 'Failed to update movie']);
            exit();
        }

        header("Location: showing.php?error=1");
        exit();
    }
}

// Handle movie creation
if (isset($_POST['submit'])) {
    // Handle movie data including prices
    $title = $_POST['title'];
    $description = $_POST['description'];
    $duration = $_POST['duration'];
    $genre = $_POST['genre'];
    $year = $_POST['year'];
    $price = $_POST['price'];
    $adult_price = $_POST['adult_price'];
    $children_price = $_POST['children_price'];

    // Handle file upload
    $image = $_FILES['image']['name'];
    $target = "uploads/" . basename($image);

    // Insert movie with price fields
    $movie_sql = "INSERT INTO showing (title, description, image, duration, genre, year, price, adult_price, children_price) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($connection, $movie_sql);
    mysqli_stmt_bind_param($stmt, "sssssiidd", $title, $description, $image, $duration, $genre, $year, $price, $adult_price, $children_price);
    mysqli_stmt_execute($stmt);
    $movie_id = mysqli_insert_id($connection);

    // Handle showtimes if movie was inserted successfully
    if ($movie_id) {
        move_uploaded_file($_FILES['image']['tmp_name'], $target);

        // Insert showtimes
        if (isset($_POST['show_date'])) {
            $showtimes_sql = "INSERT INTO showtimes 
                                (movie_id, cinema_location, show_date, show_time) 
                                VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($connection, $showtimes_sql);

            for ($i = 0; $i < count($_POST['show_date']); $i++) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "isss",
                    $movie_id,
                    $_POST['cinema_location'][$i],
                    $_POST['show_date'][$i],
                    $_POST['show_time'][$i]
                );
                mysqli_stmt_execute($stmt);
            }
        }
        header("Location: showing.php?success=1");
        exit();
    } else {
        header("Location: showing.php?error=1");
        exit();
    }
}

if (isset($_POST['delete_movie'])) {
    $id = $_POST['id'];
    $image = $_POST['existing_image'];

    try {
        // Start transaction
        mysqli_begin_transaction($connection);

        // 1. First delete all showtimes for this movie
        $delete_showtimes = "DELETE FROM showtimes WHERE movie_id = ?";
        $stmt = mysqli_prepare($connection, $delete_showtimes);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        // 2. Then delete the movie itself
        $delete_movie = "DELETE FROM showing WHERE id = ?";
        $stmt = mysqli_prepare($connection, $delete_movie);
        mysqli_stmt_bind_param($stmt, "i", $id);
        $result = mysqli_stmt_execute($stmt);

        // 3. If successful, delete the image file
        if ($result) {
            $image_path = "uploads/" . $image;
            if (file_exists($image_path)) {
                unlink($image_path);
            }

            // Commit transaction
            mysqli_commit($connection);
            header("Location: showing.php?delete_success=1");
            exit();
        } else {
            throw new Exception("Error deleting movie");
        }
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($connection);
        header("Location: showing.php?delete_error=1");
        exit();
    }
}
?>
<!DOCTYPE HTML>
<html>

<head>
    <title>Admin Dashboard - Showing</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="keywords" content="Modern Responsive web template, Bootstrap Web Templates, Flat Web Templates, Andriod Compatible web template, 
Smartphone Compatible web template, free webdesigns for Nokia, Samsung, LG, SonyErricsson, Motorola web design" />
    <script type="application/x-javascript">
        addEventListener("load", function() {
            setTimeout(hideURLbar, 0);
        }, false);

        function hideURLbar() {
            window.scrollTo(0, 1);
        }
    </script>

    <!-- Include jQuery and Bootstrap -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom CSS -->
    <link href="css/font-awesome.css" rel="stylesheet">
    <link href='http://fonts.googleapis.com/css?family=Roboto:400,100,300,500,700,900' rel='stylesheet' type='text/css'>
    <link href="css/showing.css" rel="stylesheet">

</head>

<body>
    <div class="nav-wrap">
        <!-- Sidebar -->
        <nav id="sidebar">
            <div class="sidebar-header">
                <h3>Menu</h3>
            </div>
            <ul class="list-unstyled components">
                <li class="active">
                    <a href="index.php"><i class="fa fa-home"></i> Dashboard</a>
                </li>
                <li>
                    <a href="showing.php"><i class="fa fa-film"></i> Now Showing</a>
                </li>
                <li>
                    <a href="coming.php"><i class="fa fa-calendar"></i> Coming Soon</a>
                </li>
                <li>
                    <a href="slides.php"><i class="fa fa-image"></i> Slider</a>
                </li>
                </li>
                <li>
                    <a href="confectionaries.php"><i class="fa fa-image"></i> Confectionaries </a>
                </li>
            </ul>
        </nav>

        <!-- Page Content -->
        <div class="content">
            <!-- Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light bg-light">
                <button type="button" id="sidebarCollapse" class="btn btn-info">
                    <i class="fa fa-bars"></i>
                    <i class="fa fa-times" style="display: none;"></i>
                </button>
                <a class="navbar-brand" href="#">Admin Dashboard</a>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav ml-auto">
                        <li class="nav-item">
                            <form class="form-inline my-2 my-lg-0">
                                <input class="form-control mr-sm-2" type="search" placeholder="Search">
                                <button class="btn btn-outline-success my-2 my-sm-0" type="submit">
                                    <i class="fa fa-search"></i>
                                </button>
                            </form>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#"><i class="fa fa-bell"></i></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#"><i class="fa fa-envelope"></i></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#"><i class="fa fa-cog"></i></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#"><i class="fa fa-user"></i></a>
                        </li>
                    </ul>
                </div>
            </nav>
            <div class="wrapper">
                <!-- Navigation -->
                <?php include 'navigation.php' ?>
                <div id="page-wrapper">
                    <div class="col-md-12 graphs">
                        <div class="xs">
                            <h3>Showing Now</h3>

                            <!-- Success/Error Messages -->
                            <?php if (isset($_GET['success'])): ?>
                                <div class="alert alert-success">Movie added successfully!</div>
                            <?php endif; ?>
                            <?php if (isset($_GET['updated'])): ?>
                                <div class="alert alert-success">Movie updated successfully!</div>
                            <?php endif; ?>
                            <?php if (isset($_GET['error'])): ?>
                                <div class="alert alert-danger">An error occurred. Please try again.</div>
                            <?php endif; ?>

                            <div class="bs-example4" data-example-id="contextual-table">
                                <!-- Button trigger modal -->
                                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#exampleModal">
                                    Add New
                                </button>

                                <!-- Add New Movie Modal -->
                                <div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <div class="modal-dialog modal-lg" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="exampleModalLabel">Add New Movie with Showtimes</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <form method="post" action="" enctype="multipart/form-data">
                                                    <!-- Movie Details -->
                                                    <h5>Movie Information</h5>
                                                    <input type="text" class="form-control mt-2" name="title" placeholder="Movie Title" required>
                                                    <textarea class="form-control mt-2" name="description" placeholder="Movie Description" required></textarea>
                                                    <input type="text" class="form-control mt-2" name="duration" placeholder="Duration (e.g. 2h 15m)">
                                                    <input type="text" class="form-control mt-2" name="genre" placeholder="Genre">
                                                    <input type="number" class="form-control mt-2" name="year" placeholder="Release Year">
                                                    
                                                    <!-- Price Fields -->
                                                    <h6 class="mt-3">Pricing</h6>
                                                    <div class="row">
                                                        <div class="col-md-4">
                                                            <input type="number" step="0.01" class="form-control mt-2" name="price" placeholder="General Price">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <input type="number" step="0.01" class="form-control mt-2" name="adult_price" placeholder="Adult Price">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <input type="number" step="0.01" class="form-control mt-2" name="children_price" placeholder="Children Price">
                                                        </div>
                                                    </div>
                                                    
                                                    <input type="file" class="form-control mt-2" name="image" required>

                                                    <!-- Showtime Details -->
                                                    <h5 class="mt-4">Showtimes</h5>
                                                    <div id="showtimes-container">
                                                        <div class="showtime-entry row mb-2">
                                                            <div class="col-md-4">
                                                                <input type="date" class="form-control" name="show_date[]" required>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <input type="time" class="form-control" name="show_time[]" required>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <input type="text" class="form-control" name="cinema_location[]" placeholder="Location" required>
                                                            </div>
                                                            <div class="col-md-1">
                                                                <button type="button" class="btn btn-danger btn-sm remove-time">X</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <button type="button" id="add-showtime" class="btn btn-secondary btn-sm mt-2">Add Another Showtime</button>

                                                    <input type="submit" class="btn btn-primary mt-3" name="submit" value="Save Movie">
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Movies Table -->
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>SN</th>
                                            <th>Thumbnail</th>
                                            <th>Title</th>
                                            <th>Description</th>
                                            <th>General Price</th>
                                            <th>Adult Price</th>
                                            <th>Children Price</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php include_once("connect.php");
                                        $sql = "SELECT * FROM showing ORDER BY id DESC";
                                        $result = mysqli_query($connection, $sql);

                                        while ($row = mysqli_fetch_array($result)) {
                                            // Fetch showtimes for this movie
                                            $showtimes_sql = "SELECT * FROM showtimes WHERE movie_id = " . $row['id'];
                                            $showtimes_result = mysqli_query($connection, $showtimes_sql);
                                            $showtimes = mysqli_fetch_all($showtimes_result, MYSQLI_ASSOC);
                                        ?>
                                            <tr class="active">
                                                <th scope="row"><?php echo $row["id"]; ?></th>
                                                <td><img src="uploads/<?php echo $row["image"]; ?>" width="40px"></td>
                                                <td><?php echo $row["title"]; ?></td>
                                                <td><?php echo substr($row["description"], 0, 50) . '...'; ?></td>
                                                <td>₦<?php echo number_format((float)($row["price"] ?? 0), 2); ?></td>
                                                <td>₦<?php echo number_format($row["adult_price"], 2); ?></td>
                                                <td>₦<?php echo number_format($row["children_price"], 2); ?></td>
                                                <td>
                                                    <button type="button" class="btn btn-danger delete-btn"
                                                        data-toggle="modal"
                                                        data-target="#deleteMovieModal<?php echo $row['id']; ?>"
                                                        data-id="<?php echo $row['id']; ?>">
                                                        Delete
                                                    </button>
                                                    <button type="button" class="btn btn-primary edit-btn"
                                                        data-toggle="modal"
                                                        data-target="#editMovieModal<?php echo $row['id']; ?>"
                                                        data-id="<?php echo $row['id']; ?>">
                                                        Edit
                                                    </button>

                                                    <!-- Modal for each movie (unique ID based on movie ID) -->
                                                    <div class="modal fade" id="editMovieModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog modal-lg">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Edit Movie - <?php echo htmlspecialchars($row['title']); ?></h5>
                                                                    <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                                                                </div>

                                                                <div class="modal-body">
                                                                    <form method="post" action="" enctype="multipart/form-data">
                                                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($row['image']); ?>">

                                                                        <div class="mb-3">
                                                                            <label>Title</label>
                                                                            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($row['title']); ?>" required>
                                                                        </div>

                                                                        <div class="mb-3">
                                                                            <label>Description</label>
                                                                            <textarea name="description" class="form-control" required><?php echo htmlspecialchars($row['description']); ?></textarea>
                                                                        </div>

                                                                        <div class="mb-3">
                                                                            <label>Current Image</label><br>
                                                                            <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" width="150" class="mb-2"><br>
                                                                            <label>Change Image (optional)</label>
                                                                            <input type="file" name="image" class="form-control">
                                                                        </div>

                                                                        <div class="row">
                                                                            <div class="col-md-4 mb-3">
                                                                                <label>Duration</label>
                                                                                <input type="text" name="duration" class="form-control" value="<?php echo htmlspecialchars($row['duration']); ?>">
                                                                            </div>
                                                                            <div class="col-md-4 mb-3">
                                                                                <label>Genre</label>
                                                                                <input type="text" name="genre" class="form-control" value="<?php echo htmlspecialchars($row['genre']); ?>">
                                                                            </div>
                                                                            <div class="col-md-4 mb-3">
                                                                                <label>Year</label>
                                                                                <input type="number" name="year" class="form-control" value="<?php echo htmlspecialchars($row['year']); ?>">
                                                                            </div>
                                                                        </div>

                                                                        <!-- Price Fields -->
                                                                        <h6>Pricing</h6>
                                                                        <div class="row">
                                                                            <div class="col-md-4 mb-3">
                                                                                <label>General Price</label>
                                                                                <input type="number" step="0.01" name="price" class="form-control" value="<?php echo htmlspecialchars($row['price']); ?>">
                                                                            </div>
                                                                            <div class="col-md-4 mb-3">
                                                                                <label>Adult Price</label>
                                                                                <input type="number" step="0.01" name="adult_price" class="form-control" value="<?php echo htmlspecialchars($row['adult_price']); ?>">
                                                                            </div>
                                                                            <div class="col-md-4 mb-3">
                                                                                <label>Children Price</label>
                                                                                <input type="number" step="0.01" name="children_price" class="form-control" value="<?php echo htmlspecialchars($row['children_price']); ?>">
                                                                            </div>
                                                                        </div>

                                                                        <h5 class="mt-4">Showtimes</h5>
                                                                        <div id="showtimes-container-<?php echo $row['id']; ?>">
                                                                            <?php if (!empty($showtimes)): ?>
                                                                                <?php foreach ($showtimes as $showtime): ?>
                                                                                    <div class="showtime-entry row mb-2">
                                                                                        <div class="col-md-4">
                                                                                            <input type="date" name="show_date[]" class="form-control" value="<?php echo htmlspecialchars($showtime['show_date']); ?>" required>
                                                                                        </div>
                                                                                        <div class="col-md-3">
                                                                                            <input type="time" name="show_time[]" class="form-control" value="<?php echo htmlspecialchars($showtime['show_time']); ?>" required>
                                                                                        </div>
                                                                                        <div class="col-md-4">
                                                                                            <input type="text" name="cinema_location[]" class="form-control" value="<?php echo htmlspecialchars($showtime['cinema_location']); ?>" placeholder="Location" required>
                                                                                        </div>
                                                                                        <div class="col-md-1">
                                                                                            <button type="button" class="btn btn-danger btn-sm remove-time">X</button>
                                                                                        </div>
                                                                                    </div>
                                                                                <?php endforeach; ?>
                                                                            <?php else: ?>
                                                                                <div class="showtime-entry row mb-2">
                                                                                    <div class="col-md-4">
                                                                                        <input type="date" name="show_date[]" class="form-control" required>
                                                                                    </div>
                                                                                    <div class="col-md-3">
                                                                                        <input type="time" name="show_time[]" class="form-control" required>
                                                                                    </div>
                                                                                    <div class="col-md-4">
                                                                                        <input type="text" name="cinema_location[]" class="form-control" placeholder="Location" required>
                                                                                    </div>
                                                                                    <div class="col-md-1">
                                                                                        <button type="button" class="btn btn-danger btn-sm remove-time">X</button>
                                                                                    </div>
                                                                                </div>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                        <button type="button" class="btn btn-secondary btn-sm mt-2 add-showtime" data-target="showtimes-container-<?php echo $row['id']; ?>">Add Another Showtime</button>

                                                                        <div class="mt-4">
                                                                            <button type="submit" name="edit_movie" class="btn btn-primary">Save Changes</button>
                                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <!-- Delete Confirmation Modal -->
                                                    <div class="modal fade" id="deleteMovieModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header bg-danger text-white">
                                                                    <h5 class="modal-title">Delete Movie - <?php echo htmlspecialchars($row['title']); ?></h5>
                                                                    <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                                                                </div>

                                                                <div class="modal-body">
                                                                    <div class="alert alert-warning">
                                                                        <p><strong>Warning!</strong> This action cannot be undone.</p>
                                                                        <p>Are you sure you want to delete "<?php echo htmlspecialchars($row['title']); ?>"?</p>
                                                                    </div>

                                                                    <div class="text-center mb-3">
                                                                        <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" width="200" class="img-thumbnail">
                                                                    </div>

                                                                    <form method="post" action="">
                                                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($row['image']); ?>">

                                                                        <div class="mt-4 d-flex justify-content-between">
                                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                                            <button type="submit" name="delete_movie" class="btn btn-danger">Confirm Delete</button>
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php
                                        }
                                        ?>
                                    </tbody>
                                </table>


                            </div>
                        </div>

                        <!-- Edit Movie Modal -->

                        <?php include '../footer.php' ?>
                    </div>
                </div>

            </div>

        </div>
    </div>
    <script>
        // JavaScript to handle adding new showtime fields
        document.addEventListener('DOMContentLoaded', function() {
            // Delegate event for all add-showtime buttons
            document.addEventListener('click', function(e) {
                if (e.target && e.target.classList.contains('add-showtime')) {
                    const containerId = e.target.getAttribute('data-target');
                    const container = document.getElementById(containerId);

                    const newEntry = document.createElement('div');
                    newEntry.className = 'showtime-entry row mb-2';
                    newEntry.innerHTML = `
                <div class="col-md-4">
                    <input type="date" name="show_date[]" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <input type="time" name="show_time[]" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <input type="text" name="cinema_location[]" class="form-control" placeholder="Location" required>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-sm remove-time">X</button>
                </div>
            `;

                    container.appendChild(newEntry);
                }

                // Handle remove time button
                if (e.target && e.target.classList.contains('remove-time')) {
                    e.target.closest('.showtime-entry').remove();
                }
            });
        });
    </script>
    <script>
        // Add showtime functionality for new movie modal
        document.getElementById('add-showtime').addEventListener('click', function() {
            const container = document.getElementById('showtimes-container');
            const newEntry = document.createElement('div');
            newEntry.className = 'showtime-entry row mb-2';
            newEntry.innerHTML = `
                <div class="col-md-4">
                    <input type="date" class="form-control" name="show_date[]" required>
                </div>
                <div class="col-md-3">
                    <input type="time" class="form-control" name="show_time[]" required>
                </div>
                <div class="col-md-4">
                    <input type="text" class="form-control" name="cinema_location[]" placeholder="Location" required>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-sm remove-time">X</button>
                </div>
            `;
            container.appendChild(newEntry);
        });

        // Remove showtime functionality for new movie modal
        document.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('remove-time')) {
                e.target.closest('.showtime-entry').remove();
            }
        });

        $(document).ready(function() {
            // Edit button click handler
            $(document).on('click', '.edit-movie-btn', function() {
                var movieId = $(this).data('id');

                // Fetch movie data via AJAX
                $.get('showing.php?get_movie=1&id=' + movieId, function(data) {
                    var movie = data.movie;
                    var showtimes = data.showtimes;

                    // Populate modal fields including prices
                    $('#edit_movie_id').val(movie.id);
                    $('#edit_existing_image').val(movie.image);
                    $('#edit_title').val(movie.title);
                    $('#edit_description').val(movie.description);
                    $('#edit_duration').val(movie.duration);
                    $('#edit_genre').val(movie.genre);
                    $('#edit_year').val(movie.year);
                    $('#edit_price').val(movie.price);
                    $('#edit_adult_price').val(movie.adult_price);
                    $('#edit_children_price').val(movie.children_price);
                    $('#edit_current_image').attr('src', 'uploads/' + movie.image);

                    // Clear and populate showtimes
                    $('#edit_showtimes_container').empty();

                    if (showtimes.length > 0) {
                        showtimes.forEach(function(showtime) {
                            addShowtimeField(showtime.show_date, showtime.show_time, showtime.cinema_location);
                        });
                    } else {
                        addShowtimeField();
                    }

                    // Show modal
                    $('#editMovieModal').modal('show');
                }, 'json');
            });

            // Add showtime field in edit modal
            $('#add_edit_showtime').click(function() {
                addShowtimeField();
            });

            // Remove showtime field
            $(document).on('click', '.remove-edit-showtime', function() {
                $(this).closest('.edit-showtime-entry').remove();
            });

            // Function to add showtime field
            function addShowtimeField(date = '', time = '', location = '') {
                $('#edit_showtimes_container').append(`
                    <div class="edit-showtime-entry row g-2 mb-2">
                        <div class="col-md-4">
                            <input type="date" name="show_date[]" class="form-control" value="${date}" required>
                        </div>
                        <div class="col-md-3">
                            <input type="time" name="show_time[]" class="form-control" value="${time}" required>
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="cinema_location[]" class="form-control" value="${location}" placeholder="Location" required>
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-danger btn-sm remove-edit-showtime">X</button>
                        </div>
                    </div>
                `);
            }

            // AJAX form submission
            $('#editMovieForm').submit(function(e) {
                e.preventDefault();

                var formData = new FormData(this);

                $.ajax({
                    url: 'showing.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            $('#editMovieModal').modal('hide');
                            location.reload();
                        } else {
                            alert('Error: ' + (response.error || 'Unknown error occurred'));
                        }
                    },
                    error: function() {
                        alert('An error occurred while updating the movie.');
                    }
                });
            });
        });
    </script>

</body>

</html>