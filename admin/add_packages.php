<?php
session_start();

// Redirect to login page if user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: admin-registration.php");
    exit();
}

// Add this at the VERY TOP of your add_packages.php file
include("connect.php"); // Make sure this path is correct to your connection file

// Handle AJAX request for getting package data
if (isset($_GET['get_package']) && isset($_GET['id'])) {
    $package_id = $_GET['id'];

    // Get package data
    $package_sql = "SELECT * FROM packages WHERE id = ?";
    $stmt = mysqli_prepare($connection, $package_sql);
    mysqli_stmt_bind_param($stmt, "i", $package_id);
    mysqli_stmt_execute($stmt);
    $package_result = mysqli_stmt_get_result($stmt);
    $package = mysqli_fetch_assoc($package_result);

    // Return JSON response
    header('Content-Type: application/json');
    echo json_encode(['package' => $package]);
    exit();
}

// Handle package edit/update
if (isset($_POST['edit_package'])) {
    $package_id = $_POST['id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $package_type = $_POST['package_type'];
    $price = $_POST['price'];
    $inclusions = $_POST['inclusions'];
    $status = isset($_POST['status']) ? 1 : 0;
    $is_promo_active = isset($_POST['is_promo_active']) ? 1 : 0;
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

    // Update package
    $update_sql = "UPDATE packages SET title = ?, description = ?, package_type = ?, price = ?, inclusions = ?, image = ?, status = ?, is_promo_active = ? WHERE id = ?";
    $stmt = mysqli_prepare($connection, $update_sql);
    mysqli_stmt_bind_param($stmt, "sssdssiii", $title, $description, $package_type, $price, $inclusions, $image, $status, $is_promo_active, $package_id);
    $package_updated = mysqli_stmt_execute($stmt);

    if ($package_updated) {
        // Return success response for AJAX
        if (isset($_POST['ajax'])) {
            echo json_encode(['success' => true]);
            exit();
        }

        header("Location: add_packages.php?updated=1");
        exit();
    } else {
        // Return error response for AJAX
        if (isset($_POST['ajax'])) {
            echo json_encode(['success' => false, 'error' => 'Failed to update package']);
            exit();
        }

        header("Location: add_packages.php?error=1");
        exit();
    }
}

// Handle package creation
if (isset($_POST['submit'])) {
    // Handle package data
    $title = $_POST['title'];
    $description = $_POST['description'];
    $package_type = $_POST['package_type'];
    $price = $_POST['price'];
    $inclusions = $_POST['inclusions'];
    $status = isset($_POST['status']) ? 1 : 0;
    $is_promo_active = isset($_POST['is_promo_active']) ? 1 : 0;

    // Handle file upload
    $image = $_FILES['image']['name'];
    $target = "uploads/" . basename($image);

    // Insert package
    $package_sql = "INSERT INTO packages (title, description, package_type, price, inclusions, image, status, is_promo_active) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($connection, $package_sql);
    mysqli_stmt_bind_param($stmt, "sssdssii", $title, $description, $package_type, $price, $inclusions, $image, $status, $is_promo_active);
    mysqli_stmt_execute($stmt);
    $package_id = mysqli_insert_id($connection);

    // Handle file upload if package was inserted successfully
    if ($package_id) {
        move_uploaded_file($_FILES['image']['tmp_name'], $target);
        header("Location: add_packages.php?success=1");
        exit();
    } else {
        header("Location: add_packages.php?error=1");
        exit();
    }
}

// Handle package deletion
if (isset($_POST['delete_package'])) {
    $id = $_POST['id'];
    $image = $_POST['existing_image'];

    try {
        // Start transaction
        mysqli_begin_transaction($connection);

        // Delete the package
        $delete_package = "DELETE FROM packages WHERE id = ?";
        $stmt = mysqli_prepare($connection, $delete_package);
        mysqli_stmt_bind_param($stmt, "i", $id);
        $result = mysqli_stmt_execute($stmt);

        // If successful, delete the image file
        if ($result) {
            $image_path = "uploads/" . $image;
            if (file_exists($image_path)) {
                unlink($image_path);
            }

            // Commit transaction
            mysqli_commit($connection);
            header("Location: add_packages.php?delete_success=1");
            exit();
        } else {
            throw new Exception("Error deleting package");
        }
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($connection);
        header("Location: add_packages.php?delete_error=1");
        exit();
    }
}
?>
<!DOCTYPE HTML>
<html>

<head>
    <title>Admin Dashboard - Packages</title>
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
                <li>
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
                <li>
                    <a href="confectionaries.php"><i class="fa fa-shopping-cart"></i> Confectionaries</a>
                </li>
                <li class="active">
                    <a href="add_packages.php"><i class="fa fa-gift"></i> Packages</a>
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
                            <h3>Special Packages</h3>

                            <!-- Success/Error Messages -->
                            <?php if (isset($_GET['success'])): ?>
                                <div class="alert alert-success">Package added successfully!</div>
                            <?php endif; ?>
                            <?php if (isset($_GET['updated'])): ?>
                                <div class="alert alert-success">Package updated successfully!</div>
                            <?php endif; ?>
                            <?php if (isset($_GET['error'])): ?>
                                <div class="alert alert-danger">An error occurred. Please try again.</div>
                            <?php endif; ?>
                            <?php if (isset($_GET['delete_success'])): ?>
                                <div class="alert alert-success">Package deleted successfully!</div>
                            <?php endif; ?>
                            <?php if (isset($_GET['delete_error'])): ?>
                                <div class="alert alert-danger">Error deleting package. Please try again.</div>
                            <?php endif; ?>

                            <div class="bs-example4" data-example-id="contextual-table">
                                <!-- Button trigger modal -->
                                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#exampleModal">
                                    Add New Package
                                </button>

                                <!-- Add New Package Modal -->
                                <div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <div class="modal-dialog modal-lg" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="exampleModalLabel">Add New Package</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <form method="post" action="" enctype="multipart/form-data">
                                                    <!-- Package Details -->
                                                    <h5>Package Information</h5>
                                                    <input type="text" class="form-control mt-2" name="title" placeholder="Package Title" required>
                                                    <textarea class="form-control mt-2" name="description" placeholder="Package Description"></textarea>
                                                    
                                                    <div class="row mt-2">
                                                        <div class="col-md-6">
                                                            <select class="form-control" name="package_type" required>
                                                                <option value="">Select Package Type</option>
                                                                <option value="couple">Couple Package</option>
                                                                <option value="friends">Friends Package</option>
                                                                <option value="family">Family Package</option>
                                                                <option value="premium">Premium Package</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <input type="number" step="0.01" class="form-control" name="price" placeholder="Price" required>
                                                        </div>
                                                    </div>
                                                    
                                                    <textarea class="form-control mt-2" name="inclusions" placeholder="Package Inclusions (one per line)" rows="5" required></textarea>
                                                    <input type="file" class="form-control mt-2" name="image" required>
                                                    
                                                    <div class="row mt-2">
                                                        <div class="col-md-6">
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox" name="status" id="status" checked>
                                                                <label class="form-check-label" for="status">
                                                                    Active Status
                                                                </label>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox" name="is_promo_active" id="is_promo_active" checked>
                                                                <label class="form-check-label" for="is_promo_active">
                                                                    Show as Promo
                                                                </label>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <input type="submit" class="btn btn-primary mt-3" name="submit" value="Save Package">
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Packages Table -->
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>SN</th>
                                            <th>Image</th>
                                            <th>Title</th>
                                            <th>Type</th>
                                            <th>Price</th>
                                            <th>Status</th>
                                            <th>Promo</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php include_once("connect.php");
                                        $sql = "SELECT * FROM packages ORDER BY id DESC";
                                        $result = mysqli_query($connection, $sql);

                                        while ($row = mysqli_fetch_array($result)) {
                                        ?>
                                            <tr class="active">
                                                <th scope="row"><?php echo $row["id"]; ?></th>
                                                <td><img src="uploads/<?php echo $row["image"]; ?>" width="40px"></td>
                                                <td><?php echo $row["title"]; ?></td>
                                                <td><?php echo ucfirst($row["package_type"]); ?></td>
                                                <td>₦<?php echo number_format($row["price"], 2); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $row["status"] ? 'bg-success' : 'bg-danger'; ?>">
                                                        <?php echo $row["status"] ? 'Active' : 'Inactive'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo $row["is_promo_active"] ? 'bg-primary' : 'bg-secondary'; ?>">
                                                        <?php echo $row["is_promo_active"] ? 'Yes' : 'No'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-danger delete-btn"
                                                        data-toggle="modal"
                                                        data-target="#deletePackageModal<?php echo $row['id']; ?>"
                                                        data-id="<?php echo $row['id']; ?>">
                                                        Delete
                                                    </button>
                                                    <button type="button" class="btn btn-primary edit-btn"
                                                        data-toggle="modal"
                                                        data-target="#editPackageModal<?php echo $row['id']; ?>"
                                                        data-id="<?php echo $row['id']; ?>">
                                                        Edit
                                                    </button>

                                                    <!-- Edit Modal for each package -->
                                                    <div class="modal fade" id="editPackageModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog modal-lg">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Edit Package - <?php echo htmlspecialchars($row['title']); ?></h5>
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
                                                                            <textarea name="description" class="form-control"><?php echo htmlspecialchars($row['description']); ?></textarea>
                                                                        </div>

                                                                        <div class="row">
                                                                            <div class="col-md-6 mb-3">
                                                                                <label>Package Type</label>
                                                                                <select name="package_type" class="form-control" required>
                                                                                    <option value="couple" <?php echo $row['package_type'] == 'couple' ? 'selected' : ''; ?>>Couple Package</option>
                                                                                    <option value="friends" <?php echo $row['package_type'] == 'friends' ? 'selected' : ''; ?>>Friends Package</option>
                                                                                    <option value="family" <?php echo $row['package_type'] == 'family' ? 'selected' : ''; ?>>Family Package</option>
                                                                                    <option value="premium" <?php echo $row['package_type'] == 'premium' ? 'selected' : ''; ?>>Premium Package</option>
                                                                                </select>
                                                                            </div>
                                                                            <div class="col-md-6 mb-3">
                                                                                <label>Price</label>
                                                                                <input type="number" step="0.01" name="price" class="form-control" value="<?php echo htmlspecialchars($row['price']); ?>" required>
                                                                            </div>
                                                                        </div>

                                                                        <div class="mb-3">
                                                                            <label>Inclusions</label>
                                                                            <textarea name="inclusions" class="form-control" rows="5" required><?php echo htmlspecialchars($row['inclusions']); ?></textarea>
                                                                        </div>

                                                                        <div class="mb-3">
                                                                            <label>Current Image</label><br>
                                                                            <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" width="150" class="mb-2"><br>
                                                                            <label>Change Image (optional)</label>
                                                                            <input type="file" name="image" class="form-control">
                                                                        </div>

                                                                        <div class="row">
                                                                            <div class="col-md-6">
                                                                                <div class="form-check">
                                                                                    <input class="form-check-input" type="checkbox" name="status" <?php echo $row['status'] ? 'checked' : ''; ?>>
                                                                                    <label class="form-check-label">Active Status</label>
                                                                                </div>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <div class="form-check">
                                                                                    <input class="form-check-input" type="checkbox" name="is_promo_active" <?php echo $row['is_promo_active'] ? 'checked' : ''; ?>>
                                                                                    <label class="form-check-label">Show as Promo</label>
                                                                                </div>
                                                                            </div>
                                                                        </div>

                                                                        <div class="mt-4">
                                                                            <button type="submit" name="edit_package" class="btn btn-primary">Save Changes</button>
                                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Delete Confirmation Modal -->
                                                    <div class="modal fade" id="deletePackageModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header bg-danger text-white">
                                                                    <h5 class="modal-title">Delete Package - <?php echo htmlspecialchars($row['title']); ?></h5>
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
                                                                            <button type="submit" name="delete_package" class="btn btn-danger">Confirm Delete</button>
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

                        <?php include '../footer.php' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            // Sidebar toggle functionality
            $('#sidebarCollapse').on('click', function() {
                $('#sidebar').toggleClass('active');
                $(this).find('i').toggle();
            });
        });
    </script>

</body>

</html>