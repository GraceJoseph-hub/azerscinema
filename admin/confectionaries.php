<?php
session_start();

// Redirect to login page if user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: admin-registration.php");
    exit();
}

include("connect.php");

// Handle confectionary creation
if (isset($_POST['submit'])) {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Handle file upload
    $image = $_FILES['image']['name'];
    $target = "uploads/" . basename($image);

    // Insert confectionary
    $sql = "INSERT INTO confectionaries (name, description, price, image, is_active) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "ssdsi", $name, $description, $price, $image, $is_active);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        move_uploaded_file($_FILES['image']['tmp_name'], $target);
        header("Location: confectionaries.php?success=1");
        exit();
    } else {
        header("Location: confectionaries.php?error=1");
        exit();
    }
}

// Handle confectionary edit/update
if (isset($_POST['edit_confectionary'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $existing_image = $_POST['existing_image'];

    // Handle file upload
    $image = $existing_image; // Default to existing image
    if (!empty($_FILES['image']['name'])) {
        $new_image = $_FILES['image']['name'];
        $target = "uploads/" . basename($new_image);

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $image = $new_image;
            // Delete old image
            if ($existing_image && file_exists("uploads/" . $existing_image)) {
                unlink("uploads/" . $existing_image);
            }
        }
    }

    // Update confectionary
    $update_sql = "UPDATE confectionaries SET name = ?, description = ?, price = ?, image = ?, is_active = ? WHERE id = ?";
    $stmt = mysqli_prepare($connection, $update_sql);
    mysqli_stmt_bind_param($stmt, "ssdsii", $name, $description, $price, $image, $is_active, $id);
    $result = mysqli_stmt_execute($stmt);

    if ($result) {
        header("Location: confectionaries.php?updated=1");
        exit();
    } else {
        header("Location: confectionaries.php?error=1");
        exit();
    }
}

// Handle confectionary deletion
if (isset($_POST['delete_confectionary'])) {
    $id = $_POST['id'];
    $image = $_POST['existing_image'];

    try {
        // Start transaction
        mysqli_begin_transaction($connection);

        // Delete the confectionary
        $delete_sql = "DELETE FROM confectionaries WHERE id = ?";
        $stmt = mysqli_prepare($connection, $delete_sql);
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
            header("Location: confectionaries.php?delete_success=1");
            exit();
        } else {
            throw new Exception("Error deleting confectionary");
        }
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($connection);
        header("Location: confectionaries.php?delete_error=1");
        exit();
    }
}
?>
<!DOCTYPE HTML>
<html>

<head>
    <title>Admin Dashboard - Confectionaries</title>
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
    <link href="css/confectionaries.css" rel="stylesheet">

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
                <li class="active">
                    <a href="confectionaries.php"><i class="fa fa-utensils"></i> Confectionaries</a>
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
                            <h3>Confectionaries</h3>

                            <!-- Success/Error Messages -->
                            <?php if (isset($_GET['success'])): ?>
                                <div class="alert alert-success">Confectionary added successfully!</div>
                            <?php endif; ?>
                            <?php if (isset($_GET['updated'])): ?>
                                <div class="alert alert-success">Confectionary updated successfully!</div>
                            <?php endif; ?>
                            <?php if (isset($_GET['delete_success'])): ?>
                                <div class="alert alert-success">Confectionary deleted successfully!</div>
                            <?php endif; ?>
                            <?php if (isset($_GET['error'])): ?>
                                <div class="alert alert-danger">An error occurred. Please try again.</div>
                            <?php endif; ?>
                            <?php if (isset($_GET['delete_error'])): ?>
                                <div class="alert alert-danger">An error occurred while deleting. Please try again.</div>
                            <?php endif; ?>

                            <div class="bs-example4" data-example-id="contextual-table">
                                <!-- Button trigger modal -->
                                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addConfectionaryModal">
                                    Add New Confectionary
                                </button>

                                <!-- Add New Confectionary Modal -->
                                <div class="modal fade" id="addConfectionaryModal" tabindex="-1" role="dialog" aria-labelledby="addConfectionaryModalLabel" aria-hidden="true">
                                    <div class="modal-dialog modal-lg" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="addConfectionaryModalLabel">Add New Confectionary</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <form method="post" action="" enctype="multipart/form-data">
                                                    <div class="form-group">
                                                        <label for="name">Name</label>
                                                        <input type="text" class="form-control" id="name" name="name" required>
                                                    </div>
                                                    <div class="form-group">
                                                        <label for="description">Description</label>
                                                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                                                    </div>
                                                    <div class="form-group">
                                                        <label for="price">Price</label>
                                                        <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                                                    </div>
                                                    <div class="form-group">
                                                        <label for="image">Image</label>
                                                        <input type="file" class="form-control" id="image" name="image" required>
                                                    </div>
                                                    <div class="form-check">
                                                        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" checked>
                                                        <label class="form-check-label" for="is_active">Active</label>
                                                    </div>
                                                    <button type="submit" name="submit" class="btn btn-primary mt-3">Save Confectionary</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Confectionaries Table -->
                                <table class="table mt-4">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Image</th>
                                            <th>Name</th>
                                            <th>Description</th>
                                            <th>Price</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $sql = "SELECT * FROM confectionaries ORDER BY id DESC";
                                        $result = mysqli_query($connection, $sql);

                                        while ($row = mysqli_fetch_array($result)) {
                                            $status = $row['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>';
                                        ?>
                                            <tr>
                                                <td><?php echo $row['id']; ?></td>
                                                <td><img src="uploads/<?php echo $row['image']; ?>" width="50"></td>
                                                <td><?php echo $row['name']; ?></td>
                                                <td><?php echo $row['description']; ?></td>
                                                <td>₦<?php echo number_format($row['price'], 2); ?></td>
                                                <td><?php echo $status; ?></td>
                                                <td>
                                                    <button type="button" class="btn btn-primary edit-btn"
                                                        data-toggle="modal"
                                                        data-target="#editConfectionaryModal<?php echo $row['id']; ?>">
                                                        Edit
                                                    </button>
                                                    <button type="button" class="btn btn-danger delete-btn"
                                                        data-toggle="modal"
                                                        data-target="#deleteConfectionaryModal<?php echo $row['id']; ?>">
                                                        Delete
                                                    </button>

                                                    <!-- Edit Confectionary Modal -->
                                                    <div class="modal fade" id="editConfectionaryModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog modal-lg">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Edit Confectionary - <?php echo htmlspecialchars($row['name']); ?></h5>
                                                                    <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <form method="post" action="" enctype="multipart/form-data">
                                                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($row['image']); ?>">

                                                                        <div class="form-group">
                                                                            <label>Name</label>
                                                                            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($row['name']); ?>" required>
                                                                        </div>

                                                                        <div class="form-group">
                                                                            <label>Description</label>
                                                                            <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($row['description']); ?></textarea>
                                                                        </div>

                                                                        <div class="form-group">
                                                                            <label>Price</label>
                                                                            <input type="number" step="0.01" name="price" class="form-control" value="<?php echo htmlspecialchars($row['price']); ?>" required>
                                                                        </div>

                                                                        <div class="form-group">
                                                                            <label>Current Image</label><br>
                                                                            <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" width="150" class="mb-2"><br>
                                                                            <label>Change Image (optional)</label>
                                                                            <input type="file" name="image" class="form-control">
                                                                        </div>

                                                                        <div class="form-check">
                                                                            <input type="checkbox" class="form-check-input" id="is_active_<?php echo $row['id']; ?>" name="is_active" <?php echo $row['is_active'] ? 'checked' : ''; ?>>
                                                                            <label class="form-check-label" for="is_active_<?php echo $row['id']; ?>">Active</label>
                                                                        </div>

                                                                        <div class="mt-4">
                                                                            <button type="submit" name="edit_confectionary" class="btn btn-primary">Save Changes</button>
                                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Delete Confectionary Modal -->
                                                    <div class="modal fade" id="deleteConfectionaryModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header bg-danger text-white">
                                                                    <h5 class="modal-title">Delete Confectionary - <?php echo htmlspecialchars($row['name']); ?></h5>
                                                                    <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <div class="alert alert-warning">
                                                                        <p><strong>Warning!</strong> This action cannot be undone.</p>
                                                                        <p>Are you sure you want to delete "<?php echo htmlspecialchars($row['name']); ?>"?</p>
                                                                    </div>
                                                                    <div class="text-center mb-3">
                                                                        <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" width="200" class="img-thumbnail">
                                                                    </div>
                                                                    <form method="post" action="">
                                                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($row['image']); ?>">
                                                                        <div class="mt-4 d-flex justify-content-between">
                                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                                            <button type="submit" name="delete_confectionary" class="btn btn-danger">Confirm Delete</button>
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php } ?>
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
        // Toggle sidebar
        $(document).ready(function() {
            $('#sidebarCollapse').on('click', function() {
                $('#sidebar').toggleClass('active');
                $('.fa-bars').toggle();
                $('.fa-times').toggle();
            });
        });
    </script>
</body>
</html>