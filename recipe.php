<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

// US04 Recipe details

$row = null;
$diets = [];

if (isset($_GET["id"])) {

    $id = $_GET["id"];

    // Prepared statement (Day 11) - "i" means the id must be a number
    $sql = "SELECT recipes.*, categories.name AS category, users.name AS author
            FROM recipes
            JOIN categories ON recipes.category_id = categories.id
            JOIN users ON recipes.user_id = users.id
            WHERE recipes.id = ?";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);

        // Dietary types of this recipe
        $sqlDiets = "SELECT dietary_types.name
                     FROM recipe_diets
                     JOIN dietary_types ON recipe_diets.dietary_type_id = dietary_types.id
                     WHERE recipe_diets.recipe_id = {$row['id']}";
        $resultDiets = mysqli_query($connect, $sqlDiets);
        $diets = mysqli_fetch_all($resultDiets, MYSQLI_ASSOC);
    }
}

mysqli_close($connect);

if ($row) {
    $pageTitle = $row["title"];
} else {
    $pageTitle = "Recipe not found";
}

require "components/header.php";
?>

<section class="container py-5">

    <a href="recipes.php" class="btn btn-outline-success mb-4">&larr; Back to Recipes</a>

    <?php if (!$row) { ?>

        <div class="alert alert-light border text-center py-5">
            <p class="mb-0">This recipe doesn't exist.</p>
        </div>

    <?php } else { ?>

        <div class="row g-4 g-lg-5">

            <!-- IMAGE -->
            <div class="col-lg-6">
                <div class="ratio ratio-4x3 rounded-4 overflow-hidden shadow-sm">
                    <img src="images/recipes/<?= $row["image"] ?>" class="object-fit-cover" alt="<?= e($row["title"]) ?>">
                </div>
            </div>

            <!-- TITLE AND FACTS -->
            <div class="col-lg-6">
                <span class="badge text-bg-light border mb-2"><?= e($row["category"]) ?></span>
                <h1 class="fw-bold"><?= e($row["title"]) ?></h1>
                <p class="text-muted">by <?= e($row["author"]) ?></p>
                <p class="fs-5 mb-3">⏱ <?= $row["cooking_time"] ?> min</p>

                <div class="mb-4">
                    <span class="badge rounded-pill bg-success m-1">🌱 Vegan</span>
                    <?php foreach ($diets as $diet) { ?>
                        <span class="badge rounded-pill text-bg-light border m-1"><?= $diet["name"] ?></span>
                    <?php } ?>
                </div>

                <?php if (isset($_SESSION["user"])) { ?>
                    <a href="home.php" class="btn btn-success rounded-pill px-4">Plan this meal</a>
                <?php } elseif (!isset($_SESSION["adm"])) { ?>
                    <a href="login.php" class="btn btn-success rounded-pill px-4">Log in to plan this meal</a>
                <?php } ?>
            </div>

            <!-- INGREDIENTS (saved one per line) -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 fw-bold mb-3">Ingredients</h2>
                        <p class="recipe-text mb-0"><?= e($row["ingredients"]) ?></p>
                    </div>
                </div>
            </div>

            <!-- INSTRUCTIONS (saved one step per line) -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 fw-bold mb-3">Instructions</h2>
                        <p class="recipe-text mb-0"><?= e($row["instructions"]) ?></p>
                    </div>
                </div>
            </div>

        </div>

    <?php } ?>

</section>

<?php require "components/footer.php"; ?>
