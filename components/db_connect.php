<?php
// Database connection that works for both of us:
// - Barbara: MAMP on a Mac  (port 8889, password "root")
// - Laleh:   WAMP on Windows (port 3306, empty password)
// PHP_OS_FAMILY tells us which computer the code is running on.

$localhost = "127.0.0.1";
$username  = "root";
$dbname    = "pureplate";

if (PHP_OS_FAMILY === "Darwin") {      // macOS -> MAMP
    $password = "root";
    $port     = 8889;
} else {                               // Windows -> WAMP
    $password = "";
    $port     = 3306;
}

try {
    $connect = mysqli_connect($localhost, $username, $password, $dbname, $port);
    mysqli_set_charset($connect, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Connection failed: " . $e->getMessage());
}
