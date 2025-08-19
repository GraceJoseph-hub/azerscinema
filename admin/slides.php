<?php
// Add this at the VERY TOP of your slides.php file
include("connect.php"); // Make sure this path is correct to your connection file

// Handle AJAX request for getting slide data
if (isset($_GET['get_slide']) && isset($_GET['id'])) {
  $slide_id = $_GET['id'];

  // Get slide data
  $slide_sql = "SELECT * FROM slide WHERE id = ?";
  $stmt = mysqli_prepare($connection, $slide_sql);
  mysqli_stmt_bind_param($stmt, "i", $slide_id);
  mysqli_stmt_execute($stmt);
  $slide_result = mysqli_stmt_get_result($stmt);
  $slide = mysqli_fetch_assoc($slide_result);

  // Return JSON response
  header('Content-Type: application/json');
  echo json_encode(['slide' => $slide]);
  exit();
}

// Handle slide edit/update
if (isset($_POST['edit_slide'])) {
  $slide_id = $_POST['id'];
  $title = $_POST['title'];
  $description = $_POST['description'];
  $existing_image = $_POST['existing_image'];

  // Handle image upload
  $image = $existing_image;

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

  // Update slide
  $update_sql = "UPDATE slide SET title = ?, description = ?, image = ? WHERE id = ?";
  $stmt = mysqli_prepare($connection, $update_sql);
  mysqli_stmt_bind_param($stmt, "sssi", $title, $description, $image, $slide_id);
  $slide_updated = mysqli_stmt_execute($stmt);

  if ($slide_updated) {
    // Return success response for AJAX
    if (isset($_POST['ajax'])) {
      echo json_encode(['success' => true]);
      exit();
    }

    header("Location: slides.php?updated=1");
    exit();
  } else {
    // Return error response for AJAX
    if (isset($_POST['ajax'])) {
      echo json_encode(['success' => false, 'error' => 'Failed to update slide']);
      exit();
    }

    header("Location: slides.php?error=1");
    exit();
  }
}

// Handle slide creation 
if (isset($_POST['submit'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];

    // Handle file upload
    $image = $_FILES['image']['name'];
    $target = "uploads/" . basename($image);

    // Insert slide
    $slide_sql = "INSERT INTO slide (title, description, image) 
                 VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($connection, $slide_sql);
    
    // Check if prepare succeeded
    if ($stmt === false) {
        die("Prepare failed: " . mysqli_error($connection));
    }
    
    // Now safely bind parameters
    mysqli_stmt_bind_param($stmt, "sss", $title, $description, $image);
    $executed = mysqli_stmt_execute($stmt);
    
    if ($executed) {
        move_uploaded_file($_FILES['image']['tmp_name'], $target);
        header("Location: slides.php?success=1");
        exit();
    } else {
        header("Location: slides.php?error=1");
        exit();
    }
}

if (isset($_POST['delete_slide'])) {
  $id = $_POST['id'];
  $image = $_POST['existing_image'];

  try {
    // Start transaction
    mysqli_begin_transaction($connection);

    // Delete the slide
    $delete_slide = "DELETE FROM slide WHERE id = ?";
    $stmt = mysqli_prepare($connection, $delete_slide);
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
      header("Location: slides.php?delete_success=1");
      exit();
    } else {
      throw new Exception("Error deleting slide");
    }
  } catch (Exception $e) {
    // Rollback transaction on error
    mysqli_rollback($connection);
    header("Location: slides.php?delete_error=1");
    exit();
  }
}
?>
<!DOCTYPE HTML>
<html>

<head>
  <title>Modern an Admin Panel Category Flat Bootstarp Resposive Website Template | Basic_tables :: w3layouts</title>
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
  <link href="css/navigation.css" rel="stylesheet">
  <link href="css/slides.css" rel="stylesheet">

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
              <h3>Slide Show</h3>
              
              <!-- Success/Error Messages -->
              <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">Slide added successfully!</div>
              <?php endif; ?>
              <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success">Slide updated successfully!</div>
              <?php endif; ?>
              <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger">An error occurred. Please try again.</div>
              <?php endif; ?>
              <?php if (isset($_GET['delete_success'])): ?>
                <div class="alert alert-success">Slide deleted successfully!</div>
              <?php endif; ?>
              <?php if (isset($_GET['delete_error'])): ?>
                <div class="alert alert-danger">Error deleting slide. Please try again.</div>
              <?php endif; ?>

              <div class="bs-example4" data-example-id="contextual-table">
                <!-- Button trigger modal -->
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addSlideModal">
                  Add New
                </button>

                <!-- Add New Slide Modal -->
                <div class="modal fade" id="addSlideModal" tabindex="-1" role="dialog" aria-labelledby="addSlideModalLabel" aria-hidden="true">
                  <div class="modal-dialog" role="document">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title" id="addSlideModalLabel">New Slide</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                          <span aria-hidden="true">&times;</span>
                        </button>
                      </div>
                      <div class="modal-body">
                        <form method="post" action="" enctype="multipart/form-data">
                          <input type="text" class="form-control mt-4" name="title" placeholder="Slide Title" aria-label="Slide Title">
                          <input type="text" class="form-control mt-4" name="description" placeholder="Slide Description" aria-label="Slide Description">
                          <input type="file" class="form-control mt-4" name="image" placeholder="Slide Image" aria-label="Slide Image" required>
                          <input type="submit" class="btn btn-primary mt-3" name="submit" value="Add Slide">
                        </form>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Exit</button>
                      </div>
                    </div>
                  </div>
                </div>

                <table class="table">
                  <thead>
                    <tr>
                      <th>SN</th>
                      <th>Thumbnail</th>
                      <th>Title</th>
                      <th>Description</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php include_once("connect.php");
                    $sql = "SELECT * FROM slide ORDER BY id DESC";
                    $result = mysqli_query($connection, $sql);

                    while ($row = mysqli_fetch_array($result)) {
                    ?>
                      <tr class="active">
                        <th scope="row"><?php echo $row["id"]; ?></th>
                        <td><img src="uploads/<?php echo $row["image"]; ?>" width="40px"></td>
                        <td><?php echo $row["title"]; ?></td>
                        <td><?php echo $row["description"]; ?></td>
                        <td>
                          <button type="button" class="btn btn-danger delete-btn"
                            data-toggle="modal"
                            data-target="#deleteSlideModal<?php echo $row['id']; ?>"
                            data-id="<?php echo $row['id']; ?>">
                            Delete
                          </button>
                          <button type="button" class="btn btn-primary edit-btn"
                            data-toggle="modal"
                            data-target="#editSlideModal<?php echo $row['id']; ?>"
                            data-id="<?php echo $row['id']; ?>">
                            Edit
                          </button>

                          <!-- Edit Slide Modal -->
                          <div class="modal fade" id="editSlideModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                              <div class="modal-content">
                                <div class="modal-header">
                                  <h5 class="modal-title">Edit Slide - <?php echo htmlspecialchars($row['title']); ?></h5>
                                  <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                                </div>

                                <div class="modal-body">
                                  <form method="post" action="" enctype="multipart/form-data">
                                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                    <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($row['image']); ?>">

                                    <div class="mb-3">
                                      <label>Title</label>
                                      <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($row['title']); ?>">
                                    </div>

                                    <div class="mb-3">
                                      <label>Description</label>
                                      <input type="text" name="description" class="form-control" value="<?php echo htmlspecialchars($row['description']); ?>">
                                    </div>

                                    <div class="mb-3">
                                      <label>Current Image</label><br>
                                      <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" width="150" class="mb-2"><br>
                                      <label>Change Image (optional)</label>
                                      <input type="file" name="image" class="form-control">
                                    </div>

                                    <div class="mt-4">
                                      <button type="submit" name="edit_slide" class="btn btn-primary">Save Changes</button>
                                      <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                    </div>
                                  </form>
                                </div>
                              </div>
                            </div>
                          </div>
                          
                          <!-- Delete Confirmation Modal -->
                          <div class="modal fade" id="deleteSlideModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                              <div class="modal-content">
                                <div class="modal-header bg-danger text-white">
                                  <h5 class="modal-title">Delete Slide - <?php echo htmlspecialchars($row['title']); ?></h5>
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
                                      <button type="submit" name="delete_slide" class="btn btn-danger">Confirm Delete</button>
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

              <?php include '../footer.php' ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    $(document).ready(function() {
      // Edit button click handler
      $(document).on('click', '.edit-slide-btn', function() {
        var slideId = $(this).data('id');

        // Fetch slide data via AJAX
        $.get('slides.php?get_slide=1&id=' + slideId, function(data) {
          var slide = data.slide;

          // Populate modal fields
          $('#edit_slide_id').val(slide.id);
          $('#edit_existing_image').val(slide.image);
          $('#edit_title').val(slide.title);
          $('#edit_description').val(slide.description);
          $('#edit_current_image').attr('src', 'uploads/' + slide.image);

          // Show modal
          $('#editSlideModal').modal('show');
        }, 'json');
      });

      // AJAX form submission
      $('#editSlideForm').submit(function(e) {
        e.preventDefault();

        var formData = new FormData(this);

        $.ajax({
          url: 'slides.php',
          type: 'POST',
          data: formData,
          processData: false,
          contentType: false,
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              $('#editSlideModal').modal('hide');
              location.reload();
            } else {
              alert('Error: ' + (response.error || 'Unknown error occurred'));
            }
          },
          error: function() {
            alert('An error occurred while updating the slide.');
          }
        });
      });
    });
  </script>

  <!-- /#wrapper -->
  <!-- Nav CSS -->

  <!-- Metis Menu Plugin JavaScript -->
  <script src="js/metisMenu.min.js"></script>
  <script src="js/custom.js"></script>
</body>

</html>