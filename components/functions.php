<?php
// Small helpers used on every page

// Safely print user data into HTML (prevents XSS)
function e($value)
{
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

// Clean text input (NOT for passwords - passwords are never changed)
function cleanInput($value)
{
    return trim(strip_tags($value ?? ""));
}

// Is anyone logged in?
function isLoggedIn()
{
    return isset($_SESSION["user"]) || isset($_SESSION["adm"]);
}

// Put at the top of pages that need a login
function requireLogin()
{
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}

// Put at the top of admin-only pages
function requireAdmin()
{
    if (!isset($_SESSION["adm"])) {
        header("Location: login.php");
        exit;
    }
}
