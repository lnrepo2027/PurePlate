<?php
// Shared top of every page.
// session_start() must already have been called.

$currentPage = basename($_SERVER["SCRIPT_NAME"]);
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($pageTitle ?? "PurePlate") ?> | PurePlate</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">

    <link href="css/style.css" rel="stylesheet">

    <link rel="icon" href="images/logo.svg" type="image/svg+xml">
</head>

<body class="<?= $currentPage == "index.php" ? "home-page" : "" ?>">

<nav class="navbar navbar-expand-lg pp-navbar border-bottom py-3">

    <div class="container">

        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">

            <span class="logo-mark">

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                    <path d="M12 21v-9"/>
                    <path d="M12 12c0-3.5-2.5-6-7-6 0 3.5 2.5 6 7 6z"/>
                    <path d="M12 10c0-3 2.2-5.5 6.5-5.5 0 3-2.2 5.5-6.5 5.5z"/>

                </svg>

            </span>

            PurePlate

        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav"
                aria-controls="mainNav"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="mainNav">

            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == "index.php" ? "active" : "" ?>"
                       href="index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == "recipes.php" ? "active" : "" ?>"
                       href="recipes.php">Recipes</a>
                </li>

                <?php if (isset($_SESSION["user"])) { ?>

                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage == "home.php" ? "active" : "" ?>"
                           href="home.php">Meal Planner</a>
                    </li>

                <?php } ?>

                <?php if (isset($_SESSION["adm"])) { ?>

                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage == "dashboard.php" ? "active" : "" ?>"
                           href="dashboard.php">Dashboard</a>
                    </li>

                <?php } ?>

                <?php if (isLoggedIn()) { ?>

                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage == "profile.php" ? "active" : "" ?>"
                           href="profile.php">Profile</a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-outline-success"
                           href="logout.php">Logout</a>
                    </li>

                <?php } else { ?>

                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage == "login.php" ? "active" : "" ?>"
                           href="login.php">Login</a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-outline-success"
                           href="register.php">Sign up</a>
                    </li>

                <?php } ?>

            </ul>

        </div>

    </div>

</nav>

<main>