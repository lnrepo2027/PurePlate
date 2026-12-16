<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

// Only admins (Day 9 / Day 10)
if (!isset($_SESSION["user"]) && !isset($_SESSION["adm"])) {
    header("Location: login.php");
    exit;
}
if (isset($_SESSION["user"])) {
    header("Location: home.php");
    exit;
}

// Numbers for the overview cards
$result = mysqli_query($connect, "SELECT * FROM users");
$userCount = mysqli_num_rows($result);

$result = mysqli_query($connect, "SELECT * FROM users WHERE is_blocked = 1");
$blockedCount = mysqli_num_rows($result);

$result = mysqli_query($connect, "SELECT * FROM recipes");
$recipeCount = mysqli_num_rows($result);

$result = mysqli_query($connect, "SELECT * FROM meal_plans");
$planCount = mysqli_num_rows($result);

mysqli_close($connect);

$pageTitle = "Admin Dashboard";
$activeTab = "dashboard";
require "components/header.php";
?>

<section class="container py-5">

    <h1 class="fw-bold">Admin Dashboard</h1>
    <p class="text-muted mb-4">Welcome, <?= e($_SESSION["name"]) ?>. Manage users, recipes and meal plans.</p>

    <?php require "components/admin_nav.php"; ?>

    <div class="row g-4">

        <div class="col-sm-6 col-lg-3">
            <a href="admin_users.php" class="card border-0 shadow-sm rounded-4 h-100 text-decoration-none text-reset stat-card">
                <div class="card-body p-4">
                    <p class="text-muted mb-1">Users</p>
                    <p class="display-6 fw-bold mb-0"><?= $userCount ?></p>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-lg-3">
            <a href="admin_users.php" class="card border-0 shadow-sm rounded-4 h-100 text-decoration-none text-reset stat-card">
                <div class="card-body p-4">
                    <p class="text-muted mb-1">Blocked users</p>
                    <p class="display-6 fw-bold mb-0"><?= $blockedCount ?></p>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-lg-3">
            <a href="admin_recipes.php" class="card border-0 shadow-sm rounded-4 h-100 text-decoration-none text-reset stat-card">
                <div class="card-body p-4">
                    <p class="text-muted mb-1">Recipes</p>
                    <p class="display-6 fw-bold mb-0"><?= $recipeCount ?></p>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-lg-3">
            <a href="admin_meal_plans.php" class="card border-0 shadow-sm rounded-4 h-100 text-decoration-none text-reset stat-card">
                <div class="card-body p-4">
                    <p class="text-muted mb-1">Planned meals</p>
                    <p class="display-6 fw-bold mb-0"><?= $planCount ?></p>
                </div>
            </a>
        </div>

    </div>

</section>

<?php require "components/footer.php"; ?>
