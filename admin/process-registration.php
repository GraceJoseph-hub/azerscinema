<?php
include("connect.php");

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if connection exists
if (!$connection) {
    echo "connection_error";
    exit();
}

// FUNCTIONS HANDLERS

// EMPTY INPUT SIGNUP
function emptyInputSignup($name, $email, $password, $cpassword) {
    if (empty($name) || empty($email) || empty($password) || empty($cpassword)) {
        return true;
    }
    return false;
}

// INVALID NAME
function invalidName($name) {
    if (!preg_match("/^[a-zA-Z ]*$/", $name)) {
        return true;
    }
    return false;
}

// INVALID EMAIL
function invalidEmail($email) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return true;
    }
    return false;
}

// PASSWORD MATCH
function pwdMatch($password, $cpassword) {
    if ($password !== $cpassword) {
        return true;
    }
    return false;
}

// USER EXISTS
function userExists($connection, $name, $email) {
    $sql = "SELECT id FROM adminform WHERE name = ? OR email = ?;";
    $stmt = mysqli_stmt_init($connection);
    
    if (!mysqli_stmt_prepare($stmt, $sql)) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "ss", $name, $email);
    mysqli_stmt_execute($stmt);
    $resultData = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($resultData)) {
        mysqli_stmt_close($stmt);
        return $row;
    }
    
    mysqli_stmt_close($stmt);
    return false;
}

// CREATE USER
function createUser($connection, $name, $email, $password) {
    $sql = "INSERT INTO adminform (name, email, password) VALUES (?, ?, ?)";
    $stmt = mysqli_stmt_init($connection);
    
    if (!mysqli_stmt_prepare($stmt, $sql)) {
        error_log("Failed to prepare statement: " . mysqli_error($connection));
        return false;
    }

    $hashedPwd = password_hash($password, PASSWORD_DEFAULT);
    mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hashedPwd);
    
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return true;
    } else {
        error_log("Failed to execute statement: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return false;
    }
}

// Process the form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['fullname'] ?? '';  // Note: Form uses 'fullname' but we'll store as 'name'
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $cpassword = $_POST['passwordconfirm'] ?? '';

    // Debug: Log received data
    error_log("Received data - Name: $name, Email: $email");

    // VALIDATIONS
    if (emptyInputSignup($name, $email, $password, $cpassword)) {
        echo "empty_input";
        exit();
    }

    if (invalidName($name)) {
        echo "invalid_fullname";
        exit();
    }

    if (invalidEmail($email)) {
        echo "invalid_email";
        exit();
    }

    if (pwdMatch($password, $cpassword)) {
        echo "passwords_dont_match";
        exit();
    }

    if (userExists($connection, $name, $email)) {
        echo "user_exists";
        exit();
    }

    // If all validations pass, create the user
    if (createUser($connection, $name, $email, $password)) {
        echo "success";
    } else {
        echo "database_error";
    }
} else {
    echo "invalid_request";
}
?>