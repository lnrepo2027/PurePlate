<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

// US04 Recipe details

$id = filter_var($_GET["id"] ?? 0, FILTER_VALIDATE_INT);
$recipe = null;

if ($id && $id > 0) {

    $sql = "SELECT
                recipes.*,
                categories.name AS category,
                users.name AS author,
                GROUP_CONCAT(dietary_types.name ORDER BY dietary_types.id SEPARATOR '|') AS diets
            FROM recipes
            JOIN categories ON recipes.category_id = categories.id
            JOIN users ON recipes.user_id = users.id
            LEFT JOIN recipe_diets ON recipes.id = recipe_diets.recipe_id
            LEFT JOIN dietary_types ON recipe_diets.dietary_type_id = dietary_types.id
            WHERE recipes.id = ?
            GROUP BY recipes.id";

    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $recipe = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (!$recipe) {
    http_response_code(404);
}

$pageTitle = $recipe ? $recipe["title"] : "Recipe not found";

require "components/header.php";
?>

<section class="container py-5">

    <a href="recipes.php" class="btn btn-outline-success mb-4">&larr; Back to Recipes</a>

    <?php if (!$recipe) { ?>

        <div class="alert alert-light border text-center py-5">
            <div class="display-6 mb-2">🥕</div>
            <p class="mb-0">This recipe doesn't exist (anymore).</p>
        </div>

    <?php } else {

        // Stored one per line in the database
        $ingredients = array_filter(array_map("trim", explode("\n", $recipe["ingredients"])));
        $steps = array_filter(array_map("trim", explode("\n", $recipe["instructions"])));
        $diets = array_filter(explode("|", $recipe["diets"] ?? ""));
    ?>

        <div class="row g-4 g-lg-5">

            <!-- IMAGE -->

            <div class="col-lg-6">
                <div class="ratio ratio-4x3 rounded-4 overflow-hidden shadow-sm">
                    <?php if (!empty($recipe["image"])) { ?>
                        <img src="images/recipes/<?= e(basename($recipe["image"])) ?>"
                             class="object-fit-cover" alt="<?= e($recipe["title"]) ?>">
                    <?php } else { ?>
                        <div class="bg-light d-flex align-items-center justify-content-center">No image</div>
                    <?php } ?>
                </div>
            </div>


            <!-- TITLE AND FACTS -->

            <div class="col-lg-6">

                <span class="badge text-bg-light border mb-2"><?= e($recipe["category"]) ?></span>

                <h1 class="fw-bold"><?= e($recipe["title"]) ?></h1>

                <p class="text-muted">by <?= e($recipe["author"]) ?></p>

                <p class="fs-5 mb-3">⏱ <?= (int)$recipe["cooking_time"] ?> min</p>

                <div class="mb-4">
                    <span class="badge rounded-pill bg-success m-1">🌱 Vegan</span>
                    <?php foreach ($diets as $diet) { ?>
                        <span class="badge rounded-pill text-bg-light border m-1"><?= e($diet) ?></span>
                    <?php } ?>
                </div>

                <?php if (isset($_SESSION["user"])) { ?>
                    <a href="home.php" class="btn btn-success rounded-pill px-4">Plan this meal</a>
                <?php } elseif (!isLoggedIn()) { ?>
                    <a href="login.php" class="btn btn-success rounded-pill px-4">Log in to plan this meal</a>
                <?php } ?>

            </div>


            <!-- INGREDIENTS -->

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 fw-bold mb-3">Ingredients</h2>
                        <ul class="mb-0">
                            <?php foreach ($ingredients as $ingredient) { ?>
                                <li class="mb-1"><?= e($ingredient) ?></li>
                            <?php } ?>
                        </ul>
                    </div>
                </div>
            </div>


            <!-- INSTRUCTIONS -->

            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 fw-bold mb-3">Instructions</h2>
                        <ol class="mb-0">
                            <?php foreach ($steps as $step) { ?>
                                <li class="mb-2"><?= e($step) ?></li>
                            <?php } ?>
                        </ol>
                    </div>
                </div>
            </div>

        </div>

    <?php } ?>

</section>

<?php require "components/footer.php"; ?>
