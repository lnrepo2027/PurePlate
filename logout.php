<?php
session_start();

// Day 9: end the session completely
unset($_SESSION["user"]); // removing the value from the session "user"
unset($_SESSION["adm"]); // removing the value from the session "adm"
session_unset(); // free all session variables
session_destroy(); // delete all data registered in this session

header("Location: login.php");
exit;
