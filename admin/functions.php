<?php
require_once 'connect.php';


// Function to get total visits
function getTotalVisits($startDate = null, $endDate = null) {
    global $connection;
    
    $sql = "SELECT COUNT(*) as total_visits, 
                   SUM(device_type = 'mobile') as mobile_visits,
                   SUM(device_type = 'web') as web_visits 
            FROM visits";
    
    if ($startDate && $endDate) {
        $sql .= " WHERE visit_date BETWEEN ? AND ?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $startDate, $endDate);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $result = mysqli_query($connection, $sql);
    }
    
    if (!$result) {
        error_log("getTotalVisits SQL Error: " . mysqli_error($connection));
        return ['total_visits' => 0, 'mobile_visits' => 0, 'web_visits' => 0];
    }
    
    return mysqli_fetch_assoc($result);
}

// Function to get unique visitors
function getUniqueVisitors($startDate = null, $endDate = null) {
    global $connection;
    
    $sql = "SELECT COUNT(DISTINCT user_id) as unique_visitors,
                   COUNT(DISTINCT CASE WHEN device_type = 'mobile' THEN user_id END) as mobile_unique,
                   COUNT(DISTINCT CASE WHEN device_type = 'web' THEN user_id END) as web_unique
            FROM visits WHERE user_id IS NOT NULL";
    
    if ($startDate && $endDate) {
        $sql .= " AND visit_date BETWEEN ? AND ?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $startDate, $endDate);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $result = mysqli_query($connection, $sql);
    }
    
    if (!$result) {
        error_log("getUniqueVisitors SQL Error: " . mysqli_error($connection));
        return ['unique_visitors' => 0, 'mobile_unique' => 0, 'web_unique' => 0];
    }
    
    return mysqli_fetch_assoc($result);
}

// Function to get total tickets sold - CORRECTED for your table structure
function getTotalTickets($startDate = null, $endDate = null) {
    global $connection;
    
    // Using DATE() function to extract date part from datetime column
    $sql = "SELECT COUNT(*) as total_tickets, 
                   COALESCE(SUM(price), 0) as total_revenue 
            FROM tickets 
            WHERE status = 'active'";
    
    if ($startDate && $endDate) {
        $sql .= " AND DATE(issued_date) BETWEEN ? AND ?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $startDate, $endDate);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $result = mysqli_query($connection, $sql);
    }
    
    if (!$result) {
        error_log("getTotalTickets SQL Error: " . mysqli_error($connection));
        return ['total_tickets' => 0, 'total_revenue' => 0];
    }
    
    return mysqli_fetch_assoc($result);
}

// Function to get registered users
function getRegisteredUsers($startDate = null, $endDate = null) {
    global $connection;
    
    // First check if table exists
    $tableCheck = mysqli_query($connection, "SHOW TABLES LIKE 'userform'");
    if (mysqli_num_rows($tableCheck) == 0) {
        error_log("userform table does not exist");
        return ['total_users' => 0];
    }
    
    $sql = "SELECT COUNT(*) as total_users FROM userform";
    
    if ($startDate && $endDate) {
        $sql .= " WHERE DATE(registration_date) BETWEEN ? AND ?";
        $stmt = mysqli_prepare($connection, $sql);
        if (!$stmt) {
            error_log("Prepare failed: " . mysqli_error($connection));
            return ['total_users' => 0];
        }
        mysqli_stmt_bind_param($stmt, "ss", $startDate, $endDate);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $result = mysqli_query($connection, $sql);
    }
    
    if (!$result) {
        error_log("getRegisteredUsers SQL Error: " . mysqli_error($connection));
        return ['total_users' => 0];
    }
    
    return mysqli_fetch_assoc($result);
}

// Function to get visitors by country
function getVisitorsByCountry($limit = 10) {
    global $connection;
    
    $sql = "SELECT country, COUNT(*) as visitors 
            FROM visits 
            WHERE country IS NOT NULL 
            GROUP BY country 
            ORDER BY visitors DESC 
            LIMIT ?";
    
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "i", $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result) {
        error_log("getVisitorsByCountry SQL Error: " . mysqli_error($connection));
        return [];
    }
    
    $countries = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $countries[] = $row;
    }
    return $countries;
}

// Function to get recent bookings - CORRECTED for your table structure
function getRecentBookings($limit = 5) {
    global $connection;
    
    // Verify connection
    if (!$connection) {
        error_log("Database connection is invalid");
        return [];
    }
    
    $sql = "SELECT 
                t.id as booking_id,
                t.movie_title, 
                u.name as user_name,
                u.email as user_email,
                t.issued_date as booking_date, 
                1 as seat_count, 
                t.price as total_amount,
                t.seat_number as seat_numbers
            FROM tickets t
            LEFT JOIN userform u ON t.user_id = u.id
            WHERE t.status = 'active'
            ORDER BY t.issued_date DESC
            LIMIT ?";
    
    $stmt = mysqli_prepare($connection, $sql);
    if ($stmt === false) {
        error_log("Prepare failed: " . mysqli_error($connection));
        return [];
    }
    
    if (!mysqli_stmt_bind_param($stmt, "i", $limit)) {
        error_log("Bind param failed: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return [];
    }
    
    if (!mysqli_stmt_execute($stmt)) {
        error_log("Execute failed: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return [];
    }
    
    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        error_log("Get result failed: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return [];
    }
    
    $bookings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $bookings[] = $row;
    }
    
    mysqli_stmt_close($stmt);
    return $bookings;
}

// Function to check if required tables exist
function checkRequiredTables() {
    global $connection;
    
    $requiredTables = ['visits', 'tickets', 'userform'];
    $missingTables = [];
    
    foreach ($requiredTables as $table) {
        $result = mysqli_query($connection, "SHOW TABLES LIKE '$table'");
        if (mysqli_num_rows($result) == 0) {
            $missingTables[] = $table;
        }
    }
    
    return $missingTables;
}

// Function to test database connection and queries
function testDatabaseQueries() {
    global $connection;
    
    echo "<h3>Database Connection Test</h3>";
    
    // Test connection
    if (!$connection) {
        echo "❌ Database connection failed<br>";
        return false;
    }
    echo "✅ Database connection successful<br>";
    
    // Test tickets table
    $result = mysqli_query($connection, "SELECT COUNT(*) as count FROM tickets");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✅ Tickets table accessible - Total records: " . $row['count'] . "<br>";
    } else {
        echo "❌ Tickets table error: " . mysqli_error($connection) . "<br>";
    }
    
    // Test users table
    $result = mysqli_query($connection, "SELECT COUNT(*) as count FROM userform");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✅ Users table accessible - Total records: " . $row['count'] . "<br>";
    } else {
        echo "❌ Users table error: " . mysqli_error($connection) . "<br>";
    }
    
    // Test visits table
    $result = mysqli_query($connection, "SELECT COUNT(*) as count FROM visits");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✅ Visits table accessible - Total records: " . $row['count'] . "<br>";
    } else {
        echo "❌ Visits table error: " . mysqli_error($connection) . "<br>";
    }
    
    return true;
}




function getPackagesForModal($movieId) {
    global $conn;
    
    try {
        // Only get packages where is_promo_active = 1
        $stmt = $conn->prepare("SELECT * FROM packages WHERE is_promo_active = 1 ORDER BY price ASC");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $packages = [];
        while ($row = $result->fetch_assoc()) {
            $packages[] = $row;
        }
        
        return $packages;
    } catch (Exception $e) {
        error_log("Error fetching packages: " . $e->getMessage());
        return [];
    }
}

/**
 * Check if promo packages are currently active
 */
function arePromoPackagesActive() {
    global $connection;
    
    try {
        $stmt = $connection->prepare("SELECT is_promo_active FROM packages WHERE is_promo_active = 1 LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->num_rows > 0;
    } catch (Exception $e) {
        error_log("Error checking promo status: " . $e->getMessage());
        return false;
    }
}




/**
 * Get all active showtimes for a specific movie
 * 
 * @param int $movie_id The ID of the movie
 * @return array Array of showtime data
 */
function getMovieShowtimes($movie_id) {
    global $connection;
    
    $query = "SELECT * FROM showtimes 
              WHERE movie_id = ? AND is_active = 1 
              ORDER BY show_date, show_time";
    $stmt = mysqli_prepare($connection, $query);
    mysqli_stmt_bind_param($stmt, "i", $movie_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $showtimes = [];
    while ($row = $result->fetch_assoc()) {
        $showtimes[] = $row;
    }
    
    return $showtimes;
}

/**
 * Get all upcoming showtimes (for frontend display)
 * 
 * @param int $limit Maximum number of showtimes to return
 * @return array Array of showtime data with movie information
 */
function getUpcomingShowtimes($limit = 10) {
    global $connection;
    
    $query = "SELECT s.*, m.title, m.image, m.duration 
              FROM showtimes s
              JOIN showing m ON s.movie_id = m.id
              WHERE s.show_date >= CURDATE() AND s.is_active = 1
              ORDER BY s.show_date, s.show_time
              LIMIT ?";
    $stmt = mysqli_prepare($connection, $query);
    mysqli_stmt_bind_param($stmt, "i", $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $showtimes = [];
    while ($row = $result->fetch_assoc()) {
        $showtimes[] = $row;
    }
    
    return $showtimes;
}

/**
 * Add new showtimes for a movie
 * 
 * @param int $movie_id The ID of the movie
 * @param array $showtimes Array of showtime data (date, time, location)
 * @return bool True on success, false on failure
 */
function addShowtimes($movie_id, $showtimes) {
    global $connection;
    
    try {
        $query = "INSERT INTO showtimes 
                  (movie_id, cinema_location, show_date, show_time) 
                  VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($connection, $query);
        
        foreach ($showtimes as $showtime) {
            mysqli_stmt_bind_param(
                $stmt,
                "isss",
                $movie_id,
                $showtime['cinema_location'],
                $showtime['show_date'],
                $showtime['show_time']
            );
            mysqli_stmt_execute($stmt);
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error adding showtimes: " . $e->getMessage());
        return false;
    }
}

/**
 * Update existing showtimes for a movie
 * 
 * @param int $movie_id The ID of the movie
 * @param array $showtimes Array of showtime data (id, date, time, location)
 * @return bool True on success, false on failure
 */
function updateShowtimes($movie_id, $showtimes) {
    global $connection;
    
    try {
        // First delete all existing showtimes
        $delete_query = "DELETE FROM showtimes WHERE movie_id = ?";
        $delete_stmt = mysqli_prepare($connection, $delete_query);
        mysqli_stmt_bind_param($delete_stmt, "i", $movie_id);
        mysqli_stmt_execute($delete_stmt);
        
        // Then add the updated showtimes
        return addShowtimes($movie_id, $showtimes);
    } catch (Exception $e) {
        error_log("Error updating showtimes: " . $e->getMessage());
        return false;
    }
}

/**
 * Format showtime for display
 * 
 * @param string $date Show date (YYYY-MM-DD)
 * @param string $time Show time (HH:MM:SS)
 * @return string Formatted date and time
 */
function formatShowtime($date, $time) {
    return date('D, M j g:i A', strtotime("$date $time"));
}
?>