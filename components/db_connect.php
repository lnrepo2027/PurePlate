<?php
// Database connection (same style as the course, Day 8)
$localhost = "localhost";
$username  = "root";
$password  = "";          // XAMPP default is an empty password
$dbname    = "pureplate";

try {
    $connect = mysqli_connect($localhost, $username, $password, $dbname);
    mysqli_set_charset($connect, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Connection failed: " . $e->getMessage());
}
