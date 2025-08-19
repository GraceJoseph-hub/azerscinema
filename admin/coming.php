<?php
// Add this at the VERY TOP of your coming.php file
include("connect.php"); // Make sure this path is correct to your connection file

// Handle AJAX request for getting movie data
if (isset($_GET['get_movie']) && isset($_GET['id'])) {
  $movie_id = $_GET['id'];

  // Get movie data
  $movie_sql = "SELECT * FROM coming WHERE id = ?";
  $stmt = mysqli_prepare($connection, $movie_sql);
  mysqli_stmt_bind_param($stmt, "i", $movie_id);
  mysqli_stmt_execute($stmt);
  $movie_result = mysqli_stmt_get_result($stmt);
  $movie = mysqli_fetch_assoc($movie_result);

  // Return JSON response
  header('Content-Type: application/json');
  echo json_encode(['movie' => $movie]);
  exit();
}

// Handle movie edit/update
if (isset($_POST['edit_movie'])) {
  $movie_id = $_POST['id'];
  $title = $_POST['title'];
  $description = $_POST['description'];
  $genre = $_POST['genre'];
  $release_date = $_POST['release_date'];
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

  // Update movie
  $update_sql = "UPDATE coming SET title = ?, description = ?, image = ?, genre = ?, release_date = ? WHERE id = ?";
  $stmt = mysqli_prepare($connection, $update_sql);
  mysqli_stmt_bind_param($stmt, "sssssi", $title, $description, $image, $genre, $release_date, $movie_id);
  $movie_updated = mysqli_stmt_execute($stmt);

  if ($movie_updated) {
    // Return success response for AJAX
    if (isset($_POST['ajax'])) {
      echo json_encode(['success' => true]);
      exit();
    }

    header("Location: coming.php?updated=1");
    exit();
  } else {
    // Return error response for AJAX
    if (isset($_POST['ajax'])) {
      echo json_encode(['success' => false, 'error' => 'Failed to update movie']);
      exit();
    }

    header("Location: coming.php?error=1");
    exit();
  }
}

// Handle movie creation 
if (isset($_POST['submit'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $genre = $_POST['genre'];
    $release_date = $_POST['release_date'];

    // Handle file upload
    $image = $_FILES['image']['name'];
    $target = "uploads/" . basename($image);

    // Insert movie
    $movie_sql = "INSERT INTO coming (title, description, image, genre, release_date) 
                 VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($connection, $movie_sql);
    
    // Check if prepare succeeded
    if ($stmt === false) {
        die("Prepare failed: " . mysqli_error($connection));
    }
    
    // Now safely bind parameters
    mysqli_stmt_bind_param($stmt, "sssss", $title, $description, $image, $genre, $release_date);
    $executed = mysqli_stmt_execute($stmt);
    
    if ($executed) {
        move_uploaded_file($_FILES['image']['tmp_name'], $target);
        header("Location: coming.php?success=1");
        exit();
    } else {
        header("Location: coming.php?error=1");
        exit();
    }
}

if (isset($_POST['edit_movie'])) {
  // Get movie ID
  $id = $_POST['id'];

  // Handle movie data
  $title = $_POST['title'];
  $description = $_POST['description'];
  $genre = $_POST['genre'];
  $release_date = $_POST['release_date'];
  $existing_image = $_POST['existing_image'];

  // Handle file upload
  $image = $existing_image;
  if (!empty($_FILES['image']['name'])) {
    $image = $_FILES['image']['name'];
    $target = "uploads/" . basename($image);

    // Delete old image if new one is uploaded
    if (file_exists("uploads/$existing_image")) {
      unlink("uploads/$existing_image");
    }

    move_uploaded_file($_FILES['image']['tmp_name'], $target);
  }

  // Update movie
  $movie_sql = "UPDATE coming SET title = ?, description = ?, image = ?, genre = ?, release_date = ? WHERE id = ?";
  $stmt = mysqli_prepare($connection, $movie_sql);
  mysqli_stmt_bind_param($stmt, "sssssi", $title, $description, $image, $genre, $release_date, $id);
  $result = mysqli_stmt_execute($stmt);

  if ($result) {
    header("Location: coming.php?success=1");
    exit();
  } else {
    header("Location: coming.php?error=1");
    exit();
  }
}

if (isset($_POST['delete_movie'])) {
  $id = $_POST['id'];
  $image = $_POST['existing_image'];

  try {
    // Start transaction
    mysqli_begin_transaction($connection);

    // Delete the movie
    $delete_movie = "DELETE FROM coming WHERE id = ?";
    $stmt = mysqli_prepare($connection, $delete_movie);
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
      header("Location: coming.php?delete_success=1");
      exit();
    } else {
      throw new Exception("Error deleting movie");
    }
  } catch (Exception $e) {
    // Rollback transaction on error
    mysqli_rollback($connection);
    header("Location: coming.php?delete_error=1");
    exit();
  }
}
?>
<!DOCTYPE HTML>
<html>

<head>
  <title>Admin Dashboard</title>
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
  <link href="css/coming.css" rel="stylesheet">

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
          <a href="coming.php"><i class="fa fa-film"></i> Now Showing</a>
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
              <h3>Coming Soon</h3>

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
                        <h5 class="modal-title" id="exampleModalLabel">Add New Movie</h5>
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
                          <input type="text" class="form-control mt-2" name="genre" placeholder="Genre">
                          <input type="date" class="form-control mt-2" name="release_date" placeholder="Release Date">
                          <input type="file" class="form-control mt-2" name="image" required>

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
                      <th>Release date</th>
                      <th>Description</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php include_once("connect.php");
                    $sql = "SELECT * FROM coming ORDER BY id DESC";
                    $result = mysqli_query($connection, $sql);

                    while ($row = mysqli_fetch_array($result)) {
                    ?>
                      <tr class="active">
                        <th scope="row"><?php echo $row["id"]; ?></th>
                        <td><img src="uploads/<?php echo $row["image"]; ?>" width="40px"></td>
                        <td><?php echo $row["title"]; ?></td>
                         <td><?php echo $row["release_date"]; ?></td>
                        <td><?php echo $row["description"]; ?></td>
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
                                      <div class="col-md-6 mb-3">
                                        <label>Genre</label>
                                        <input type="text" name="genre" class="form-control" value="<?php echo htmlspecialchars($row['genre']); ?>">
                                      </div>
                                      <div class="col-md-6 mb-3">
                                        <label>Release Date</label>
                                        <input type="date" name="release_date" class="form-control" value="<?php echo htmlspecialchars($row['release_date']); ?>">
                                      </div>
                                    </div>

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
    $(document).ready(function() {
      // Edit button click handler
      $(document).on('click', '.edit-movie-btn', function() {
        var movieId = $(this).data('id');

        // Fetch movie data via AJAX
        $.get('coming.php?get_movie=1&id=' + movieId, function(data) {
          var movie = data.movie;

          // Populate modal fields
          $('#edit_movie_id').val(movie.id);
          $('#edit_existing_image').val(movie.image);
          $('#edit_title').val(movie.title);
          $('#edit_description').val(movie.description);
          $('#edit_genre').val(movie.genre);
          $('#edit_release_date').val(movie.release_date);
          $('#edit_current_image').attr('src', 'uploads/' + movie.image);

          // Show modal
          $('#editMovieModal').modal('show');
        }, 'json');
      });

      // AJAX form submission
      $('#editMovieForm').submit(function(e) {
        e.preventDefault();

        var formData = new FormData(this);

        $.ajax({
          url: 'coming.php',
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