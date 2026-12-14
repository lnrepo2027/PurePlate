<?php
// Functions we use on many pages

// Day 8: clean text from forms (NOT for passwords)
function cleanInputs($input)
{
    $data = trim($input); // removing extra spaces, tabs, and newlines
    $data = strip_tags($data); // removing any tags
    $data = htmlspecialchars($data); // converting special characters to HTML entities
    return $data;
}

// Print text from the database safely into HTML
function e($value)
{
    return htmlspecialchars($value);
}

// Is a user or an admin logged in?
function isLoggedIn()
{
    if (isset($_SESSION["user"]) || isset($_SESSION["adm"])) {
        return true;
    }
    return false;
}

// Day 9: send people who are not logged in to the login page
function requireLogin()
{
    if (!isset($_SESSION["user"]) && !isset($_SESSION["adm"])) {
        header("Location: login.php");
        exit;
    }
}
