<?php 

$dbHost = "localhost";
$dbUser = "root";
$dbPass = "";
$dbName = "azers_db";
$connection = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);
if (!$connection) {die("Database connection failed: " . mysqli_connect_error())
    ;
} else {
   
}

// Set timezone
date_default_timezone_set('UTC');

?>