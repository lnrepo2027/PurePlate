<?php
session_start();
require_once "components/db_connect.php";
require_once "components/functions.php";

requireLogin();                                   // only logged-in people
if (isset($_SESSION["adm"])) { header("Location: dashboard.php"); exit; }

$pageTitle = "My Meal Planner";
require "components/header.php";
?>
<div class="container py-5">
    <h1>Hello, <?= e($_SESSION["name"]) ?> 🌱</h1>
    <p class="text-muted">You are logged in. The weekly meal planner will live here.</p>
</div>
<?php require "components/footer.php"; ?>
