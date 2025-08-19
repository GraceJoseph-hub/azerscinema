<?php

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// Check if user is not logged in, redirect to login page
if (!isset($_SESSION['user_id'])) {
	header("Location: admin-registration.php");
	exit();
}


require_once 'connect.php';
require_once 'functions.php';


if (isset($_POST['toggle_promo'])) {
	$newStatus = $_POST['promo_status'] == '1' ? 0 : 1;

	try {
		$stmt = $connection->prepare("UPDATE packages SET is_promo_active = ?");
		$stmt->bind_param("i", $newStatus);
		$stmt->execute();

		$_SESSION['promo_message'] = $newStatus ? "Promo packages activated successfully!" : "Promo packages deactivated successfully!";
		$_SESSION['promo_message_type'] = "success";
	} catch (Exception $e) {
		$_SESSION['promo_message'] = "Error updating promo status: " . $e->getMessage();
		$_SESSION['promo_message_type'] = "error";
	}

	header("Location: " . $_SERVER['PHP_SELF']);
	exit();
}

// Get current promo status
$promoStatus = 1; // default
try {
	$stmt = $connection->prepare("SELECT is_promo_active FROM packages LIMIT 1");
	$stmt->execute();
	$result = $stmt->get_result();
	if ($row = $result->fetch_assoc()) {
		$promoStatus = $row['is_promo_active'];
	}
} catch (Exception $e) {
	// Keep default status if query fails
}


// Initialize date range (default to current month if not specified)
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Get all the data
$visits = getTotalVisits($startDate, $endDate);
$uniqueVisitors = getUniqueVisitors($startDate, $endDate);
$tickets = getTotalTickets($startDate, $endDate);
$users = getRegisteredUsers($startDate, $endDate);
$countries = getVisitorsByCountry(10);

// If any of these return null (due to errors), initialize with default values
if (!$visits) $visits = ['total_visits' => 0, 'mobile_visits' => 0, 'web_visits' => 0];
if (!$uniqueVisitors) $uniqueVisitors = ['unique_visitors' => 0, 'mobile_unique' => 0, 'web_unique' => 0];
if (!$tickets) $tickets = ['total_tickets' => 0, 'total_revenue' => 0];
if (!$users) $users = ['total_users' => 0];
if (!$countries) $countries = [];
?>




<!DOCTYPE HTML>
<html>

<head>
	<title>Admin Dashboard - Analytics</title>
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<link href="css/font-awesome.css" rel="stylesheet">

	<link href="css/home.css" rel='stylesheet' type='text/css' />
	<link href='https://fonts.googleapis.com/css?family=Roboto:400,100,300,500,700,900' rel='stylesheet' type='text/css'>
</head>

<body>
	<?php include 'navigation.php' ?>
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
				<!-- New Promo Toggle Section -->
				<li>
					<form method="POST" action="" style="margin: 0; padding: 0;">
						<input type="hidden" name="promo_status" value="<?php echo $promoStatus; ?>">
						<button type="submit" name="toggle_promo" class="btn btn-link nav-link-button" style="width: 100%; text-align: left; color: inherit; text-decoration: none; padding: 10px 20px; border: none; background: none; display: flex; align-items: center;">
							<i class="fa fa-<?php echo $promoStatus ? 'toggle-on' : 'toggle-off'; ?>" style="margin-right: 10px; color: <?php echo $promoStatus ? '#28a745' : '#dc3545'; ?>"></i>
							Promo: <?php echo $promoStatus ? 'Active' : 'Inactive'; ?>
						</button>
					</form>
				</li>
				<li>
					<a href="add_packages.php"><i class="fa fa-image"></i> Packages </a>
				</li>
				<li>
					<a href="confectionaries.php"><i class="fa fa-image"></i> Confectionaries </a>
				</li>
				<li>
					<a href="ticketValidation.php"><i class="fa fa-image"></i> Validate Ticket </a>
				</li>
				<li>
					<a href="logout.php"><i class="fa fa-users"></i> <?php echo isset($_SESSION['user_id']) ? 'Log out' : 'Log in'; ?></a>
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

			<?php if (isset($_SESSION['promo_message'])): ?>
				<div class="alert alert-<?php echo $_SESSION['promo_message_type'] == 'success' ? 'success' : 'danger'; ?> alert-dismissible" style="margin: 10px; border-radius: 4px;">
					<button type="button" class="close" data-dismiss="alert" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
					<?php
					echo $_SESSION['promo_message'];
					unset($_SESSION['promo_message']);
					unset($_SESSION['promo_message_type']);
					?>
				</div>
			<?php endif; ?>

			<div class="wrapper">
				<div id="page-content-wrapper">
					<div class="container-fluid">
						<div class="dashboard-header">
							<h1>Dashboard Analytics</h1>
							<div class="date-filters">
								<form method="get" action="">
									<div class="filter-group">
										<label for="start_date">From:</label>
										<input type="date" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
									</div>
									<div class="filter-group">
										<label for="end_date">To:</label>
										<input type="date" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
									</div>
									<button type="submit" class="btn btn-primary">
										<i class="fa fa-filter"></i> Apply
									</button>
									<button type="button" class="btn btn-default reset-filters">
										<i class="fa fa-refresh"></i> Reset
									</button>
								</form>
							</div>
						</div>

						<div class="stats-grid row">
							<!-- Total Visits Card -->
							<div class="col-md-3 col-sm-6">
								<div class="stat-card card-visits">
									<div class="stat-icon">
										<i class="fa fa-line-chart"></i>
									</div>
									<div class="stat-content">
										<div class="stat-header">
											<h3>Total Visits</h3>
											<span class="date-range"><?php echo date('M d', strtotime($startDate)) . ' - ' . date('M d, Y', strtotime($endDate)); ?></span>
										</div>
										<div class="stat-value"><?php echo number_format($visits['total_visits']); ?></div>
										<div class="stat-breakdown">
											<div class="breakdown-item">
												<span class="label web"><i class="fa fa-desktop"></i> Web</span>
												<span class="value"><?php echo number_format($visits['web_visits']); ?></span>
											</div>
											<div class="breakdown-item">
												<span class="label mobile"><i class="fa fa-mobile"></i> Mobile</span>
												<span class="value"><?php echo number_format($visits['mobile_visits']); ?></span>
											</div>
										</div>
									</div>
								</div>
							</div>

							<!-- Unique Visitors Card -->
							<div class="col-md-3 col-sm-6">
								<div class="stat-card card-unique">
									<div class="stat-icon">
										<i class="fa fa-users"></i>
									</div>
									<div class="stat-content">
										<div class="stat-header">
											<h3>Unique Visitors</h3>
											<span class="date-range"><?php echo date('M d', strtotime($startDate)) . ' - ' . date('M d, Y', strtotime($endDate)); ?></span>
										</div>
										<div class="stat-value"><?php echo number_format($uniqueVisitors['unique_visitors']); ?></div>
										<div class="stat-breakdown">
											<div class="breakdown-item">
												<span class="label web"><i class="fa fa-desktop"></i> Web</span>
												<span class="value"><?php echo number_format($uniqueVisitors['web_unique']); ?></span>
											</div>
											<div class="breakdown-item">
												<span class="label mobile"><i class="fa fa-mobile"></i> Mobile</span>
												<span class="value"><?php echo number_format($uniqueVisitors['mobile_unique']); ?></span>
											</div>
										</div>
									</div>
								</div>
							</div>

							<!-- Tickets Sold Card -->
							<div class="col-md-3 col-sm-6">
								<div class="stat-card card-tickets">
									<div class="stat-icon">
										<i class="fa fa-ticket"></i>
									</div>
									<div class="stat-content">
										<div class="stat-header">
											<h3>Tickets Sold</h3>
											<span class="date-range"><?php echo date('M d', strtotime($startDate)) . ' - ' . date('M d, Y', strtotime($endDate)); ?></span>
										</div>
										<div class="stat-value"><?php echo number_format($tickets['total_tickets']); ?></div>
										<div class="stat-breakdown">
											<div class="breakdown-item">
												<span class="label revenue"><i class="fa fa-money"></i> Revenue</span>
												<span class="value">₹<?php echo number_format($tickets['total_revenue'], 2); ?></span>
											</div>
										</div>
									</div>
								</div>
							</div>

							<!-- Registered Users Card -->
							<div class="col-md-3 col-sm-6">
								<div class="stat-card card-users">
									<div class="stat-icon">
										<i class="fa fa-user-plus"></i>
									</div>
									<div class="stat-content">
										<div class="stat-header">
											<h3>Registered Users</h3>
											<span class="date-range"><?php echo date('M d', strtotime($startDate)) . ' - ' . date('M d, Y', strtotime($endDate)); ?></span>
										</div>
										<div class="stat-value"><?php echo number_format($users['total_users']); ?></div>
										<div class="stat-breakdown">
											<div class="breakdown-item">
												<span class="label new"><i class="fa fa-star"></i> New</span>
												<span class="value"><?php echo number_format(getRegisteredUsers($startDate, $endDate)['total_users']); ?></span>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>

						<div class="row">
							<!-- Countries Card -->
							<div class="col-md-6">
								<div class="panel panel-default">
									<div class="panel-heading">
										<h3 class="panel-title">
											<i class="fa fa-globe"></i> Visitors by Country
										</h3>
									</div>
									<div class="panel-body">
										<div class="country-chart">
											<?php foreach ($countries as $country): ?>
												<div class="country-row">
													<div class="country-info">
														<span class="country-name"><?php echo htmlspecialchars($country['country']); ?></span>
														<span class="country-percentage">
															<?php echo round(($country['visitors'] / $uniqueVisitors['unique_visitors']) * 100, 1); ?>%
														</span>
													</div>
													<div class="progress">
														<div class="progress-bar" role="progressbar"
															style="width: <?php echo ($country['visitors'] / $uniqueVisitors['unique_visitors']) * 100; ?>%">
														</div>
													</div>
													<span class="country-count"><?php echo number_format($country['visitors']); ?></span>
												</div>
											<?php endforeach; ?>
										</div>
									</div>
								</div>
							</div>

							<!-- Recent Bookings Card -->
							<div class="col-md-6">
								<div class="panel panel-default">
									<div class="panel-heading">
										<h3 class="panel-title">
											<i class="fa fa-clock-o"></i> Recent Bookings
										</h3>
									</div>
									<div class="panel-body">
										<div class="table-responsive">
											<table class="table table-hover">
												<thead>
													<tr>
														<th>Movie</th>
														<th>User</th>
														<th>Date</th>
														<th>Seats</th>
														<th>Amount</th>
													</tr>
												</thead>
												<tbody>
													<?php
													$recentBookings = getRecentBookings(5);
													if (!empty($recentBookings)): ?>
														<?php foreach ($recentBookings as $booking): ?>
															<tr>
																<td><?php echo htmlspecialchars($booking['movie_title']); ?></td>
																<td><?php echo htmlspecialchars($booking['user_name']); ?></td>
																<td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
																<td><?php echo $booking['seat_count']; ?></td>
																<td class="text-success">₹<?php echo number_format($booking['total_amount'], 2); ?></td>
															</tr>
														<?php endforeach; ?>
													<?php else: ?>
														<tr>
															<td colspan="5" class="text-center">No recent bookings found</td>
														</tr>
													<?php endif; ?>
												</tbody>
											</table>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

		</div>
	</div>



</body>

</html>