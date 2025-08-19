<?php
include("admin/connect.php");

// Check if connection exists
if (!$connection) {
    echo "connection_error";
    exit();
}


// EMPTY INPUT SIGNUP
function emptyInputSignup($fullname, $email, $password, $cpassword)
{
    if (empty($fullname) || empty($email) || empty($password) || empty($cpassword)) {
        return true;
    }
    return false;
}

// INVALID FULLNAME
function invalidfullname($fullname)
{
    if (!preg_match("/^[a-zA-Z ]*$/", $fullname)) {
        return true;
    }
    return false;
}

// INVALID EMAIL
function invalidEmail($email)
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return true;
    }
    return false;
}

// PASSWORD MATCH
function pwdMatch($password, $cpassword)
{
    if ($password !== $cpassword) {
        return true;
    }
    return false;
}

// USER EXISTS
function userExists($connection, $fullname, $email)
{
    $sql = "SELECT id FROM userform WHERE fullname = ? OR email = ?;";
    $stmt = mysqli_stmt_init($connection);
    
    if (!mysqli_stmt_prepare($stmt, $sql)) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "ss", $fullname, $email);
    mysqli_stmt_execute($stmt);
    $resultData = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($resultData)) {
        mysqli_stmt_close($stmt);
        return $row;
    }
    
    mysqli_stmt_close($stmt);
    return false;
}

// Create the user
function createUser($connection, $fullname, $email, $password)
{
    $sql = "INSERT INTO userform (fullname, email, password) VALUES (?, ?, ?)";
    $stmt = mysqli_stmt_init($connection);
    
    if (!mysqli_stmt_prepare($stmt, $sql)) {
        return false;
    }

    $hashedPwd = password_hash($password, PASSWORD_DEFAULT);
    mysqli_stmt_bind_param($stmt, "sss", $fullname, $email, $hashedPwd);
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return true;
    }
    
    mysqli_stmt_close($stmt);
    return false;
}

// Process the form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = $_POST['fullname'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $cpassword = $_POST['passwordconfirm'] ?? '';

    // VALIDATIONS
    if (emptyInputSignup($fullname, $email, $password, $cpassword)) {
        echo "empty_input";
        exit();
    }

    if (invalidfullname($fullname)) {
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

    if (userExists($connection, $fullname, $email)) {
        echo "user_exists";
        exit();
    }

    // If all validations pass, create the user
    if (createUser($connection, $fullname, $email, $password)) {
        echo "success";
    } else {
        echo "error";
    }
} else {
    echo "error";
}
?>