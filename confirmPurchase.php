<?php

if (isset($_POST['submit'])) {
    $order_id = trim($_POST['order_id']);
    if (!empty($order_id)) {
        echo "<script>alert('Order ID is required.'); window.history.back();</script>";
        exit();
        $link = mysqli_connect("localhost", "root", "", "azers");
        if (!$link) {
            die("Connection failed: " . mysqli_connect_error());
        }
        $sql = "INSERT INTO order (order_id) VALUES ('$order_id')";
        if (mysqli_query($link, $sql)) {
            echo "<script>alert('Order ID saved successfully.');</script>";
        } else {
            echo "<script>alert('Error saving Order ID: " . mysqli_error($link) . "');</script>";
        }
    }
}

?>