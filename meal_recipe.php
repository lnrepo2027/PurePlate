<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

requireLogin();

if (isset($_SESSION["adm"])) {
    header("Location: dashboard.php");
    exit;
}

$connect = $connect ?? $conn ?? null;

$pageTitle = "Recipe Details";

$recipeId = filter_var(
    $_GET["id"] ?? 0,
    FILTER_VALIDATE_INT
);

// Back link
$backParams = $_GET;
unset($backParams["id"]);

$backLink = "choose_meal.php?" .
    http_build_query($backParams);

// Get recipe from database
$recipe = null;

if ($recipeId && $recipeId > 0) {

    $sql = "SELECT recipes.*,
            categories.name AS category
            FROM recipes
            JOIN categories
            ON recipes.category_id = categories.id
            WHERE recipes.id = ?";

    $stmt = mysqli_prepare($connect, $sql);

    mysqli_stmt_bind_param($stmt, "i", $recipeId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $recipe = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);
}

if (!$recipe) {
    http_response_code(404);
}

require "components/header.php";
?>

<section class="container py-5">

    <a href="<?= e($backLink) ?>"
       class="btn btn-outline-success mb-4">
        &larr; Back to Choose Your Meal
    </a>

    <?php if ($recipe) { ?>

        <h1 class="fw-bold mb-3">
            <?= e($recipe["title"]) ?>
        </h1>

        <p class="text-muted mb-4">
            ⏱ <?= (int)$recipe["cooking_time"] ?> minutes
            · <?= e($recipe["category"]) ?>
        </p>

        <div class="row g-4 mb-5">

            <div class="col-md-6">

                <?php if (!empty($recipe["image"])) { ?>

                    <img
                        src="images/recipes/<?= e(basename($recipe["image"])) ?>"
                        class="img-fluid rounded-4 shadow-sm w-100"
                        alt="<?= e($recipe["title"]) ?>">

                <?php } ?>

            </div>

            <div class="col-md-6">

                <h3 class="fw-bold mb-3">
                    Ingredients
                </h3>

                <p class="lh-lg">
                    <?= nl2br(e($recipe["ingredients"])) ?>
                </p>

            </div>

        </div>

        <div class="card border-0 shadow-sm rounded-4">

            <div class="card-body p-4">

                <h3 class="fw-bold mb-3">
                    Instructions
                </h3>

                <p class="lh-lg">
                    <?= nl2br(e($recipe["instructions"])) ?>
                </p>

            </div>

        </div>

    <?php } else { ?>

        <div class="alert alert-warning">
            Recipe not found.
        </div>

    <?php } ?>

</section>

<?php require "components/footer.php"; ?>