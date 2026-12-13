<?php
session_start();
require_once "components/functions.php";

$pageTitle = "Plan fresh. Eat green.";
require "components/header.php";
?>
<section class="container py-5">
    <div class="row align-items-center g-4">
        <div class="col-lg-6">
            <span class="badge rounded-pill text-bg-light border mb-3">100% Plant Based</span>
            <h1 class="display-5 fw-bold">Plan fresh.<br>Eat green.</h1>
            <p class="lead text-muted">Discover delicious vegan recipes and plan your meals with ease.</p>
            <a href="#" class="btn btn-success me-2">Explore Recipes</a>
            <a href="<?= isLoggedIn() ? "home.php" : "register.php" ?>" class="btn btn-outline-success">Plan Your Week</a>
        </div>
        <div class="col-lg-6">
            <div class="hero-placeholder rounded-4">vegan food image</div>
        </div>
    </div>
</section>
<?php require "components/footer.php"; ?>
