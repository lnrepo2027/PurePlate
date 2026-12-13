
<?php
// Database connection - MAMP
$localhost = "127.0.0.1";
$username  = "root";
$password  = "root";
$dbname    = "pureplate";
$port      = 8889;

try {
    $connect = mysqli_connect($localhost, $username, $password, $dbname, $port);
    mysqli_set_charset($connect, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Connection failed: " . $e->getMessage());
}
