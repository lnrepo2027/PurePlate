<?php
// Database connection (Day 8)
// First we try Laleh's WAMP settings (Windows).
// If that fails, we try Barbara's MAMP settings (Mac).

$localhost = "localhost";
$username = "root";
$password = "";
$dbname = "pureplate";

try {
    $connect = mysqli_connect($localhost, $username, $password, $dbname);
} catch (mysqli_sql_exception $e) {
    try {
        // MAMP: password "root" and port 8889
        $connect = mysqli_connect("127.0.0.1", "root", "root", $dbname, 8889);
    } catch (mysqli_sql_exception $e) {
        die("Connection failed: " . $e->getMessage());
    }
}
