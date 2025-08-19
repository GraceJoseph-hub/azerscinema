<?php
include("admin/connect.php");

if (isset($_POST['cinema_location'])) {
    $location = $_POST['cinema_location'];
    
    $query = "SELECT id, cinema_location, show_date, show_time, available_seats 
              FROM showtimes 
              WHERE is_active = 1 AND cinema_location = ? AND show_date >= CURDATE() 
              ORDER BY show_date, show_time";
    
    $stmt = mysqli_prepare($connection, $query);
    mysqli_stmt_bind_param($stmt, "s", $location);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $showtimes = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $date = date('l, F jS', strtotime($row['show_date']));
        $time = date('H:i', strtotime($row['show_time']));
        
        if (!isset($showtimes[$date])) {
            $showtimes[$date] = [];
        }
        
        $showtimes[$date][] = [
            'id' => $row['id'],
            'time' => $time,
            'available_seats' => $row['available_seats']
        ];
    }
    
    if (!empty($showtimes)) {
        echo '<input type="hidden" id="selectedShowtime" name="showtime_id">';
        foreach ($showtimes as $date => $times) {
            echo '<div class="date-section">';
            echo '<div class="date-title">'.htmlspecialchars($date).'</div>';
            echo '<div class="time-buttons">';
            foreach ($times as $timeSlot) {
                $isAvailable = $timeSlot['available_seats'] > 0;
                $btnClass = $isAvailable ? 'time-btn' : 'time-btn unavailable';
                echo '<button type="button" id="timeBtn'.$timeSlot['id'].'" class="'.$btnClass.'" ';
                echo $isAvailable ? 'onclick="selectShowtime('.$timeSlot['id'].')"' : 'disabled';
                echo '>';
                echo htmlspecialchars($timeSlot['time']);
                echo '<span class="seats-info">('.$timeSlot['available_seats'].' seats)</span>';
                echo '</button>';
            }
            echo '</div></div>';
        }
    } else {
        echo '<p>No showtimes available for this location.</p>';
    }
}
?>