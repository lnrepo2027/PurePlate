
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

$userId = $_SESSION["user_id"] ?? $_SESSION["user"] ?? null;

if (is_bool($userId) || !filter_var($userId, FILTER_VALIDATE_INT)
    || $userId <= 0) {
    exit("Invalid user session.");
}

$userId = (int)$userId;

$pageTitle = "Choose Your Meal";

$date = $_GET["date"] ?? date("Y-m-d");
$meal = $_GET["meal"] ?? "Breakfast";
$week = (int)($_GET["week"] ?? 0);

$search = trim($_GET["search"] ?? "");
$selectedCategory = $_GET["category"] ?? "All Recipes";
$selectedDiet = $_GET["dietary"] ?? "";

$mealTypes = ["Breakfast", "Lunch", "Dinner", "Dessert"];

if (!in_array($meal, $mealTypes, true)) {
    exit("Invalid meal type.");
}

if (!is_string($date) || strtotime($date) === false
    || date("Y-m-d", strtotime($date)) !== $date) {
    exit("Invalid date.");
}

if ($week < -520 || $week > 520) {
    exit("Invalid week.");
}

$monday = strtotime("$week weeks", strtotime("monday this week"));
$sunday = strtotime("+6 days", $monday);

if ($date < date("Y-m-d", $monday)
    || $date > date("Y-m-d", $sunday)) {
    exit("Invalid meal date.");
}

$mealType = strtolower($meal);

$categories = [
    "All Recipes",
    "Breakfast",
    "Salads",
    "Soups",
    "Main Dishes",
    "Snacks",
    "Desserts"
];

$dietaryTypes = [
    "Gluten-free",
    "High-protein",
    "Sugar-free"
];

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";


// SAVE RECIPE

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!is_string($token)
        || !hash_equals($_SESSION["csrf_token"], $token)) {
        exit("Invalid request.");
    }

    $recipeId = filter_var(
        $_POST["recipe_id"] ?? 0,
        FILTER_VALIDATE_INT
    );

    if ($recipeId && $recipeId > 0) {

        $sql = "INSERT INTO meal_plans
                (user_id, recipe_id, meal_date, meal_type)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE recipe_id = ?";

        try {

            $stmt = mysqli_prepare($connect, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "iissi",
                $userId,
                $recipeId,
                $date,
                $mealType,
                $recipeId
            );

            if (mysqli_stmt_execute($stmt)) {

                header("Location: home.php?week=" . $week);
                exit;

            } else {

                $error = "The meal could not be saved.";

            }

        } catch (mysqli_sql_exception $exception) {

            $error = "The meal could not be saved.";

        }

    } else {

        $error = "Please select a valid recipe.";

    }

}


// GET RECIPES FROM DATABASE

$sql = "SELECT
            recipes.id,
            recipes.title,
            recipes.image,
            recipes.cooking_time,
            categories.name AS category,
            GROUP_CONCAT(
                dietary_types.name SEPARATOR '|'
            ) AS diets
        FROM recipes
        JOIN categories
            ON recipes.category_id = categories.id
        LEFT JOIN recipe_diets
            ON recipes.id = recipe_diets.recipe_id
        LEFT JOIN dietary_types
            ON recipe_diets.dietary_type_id = dietary_types.id
        GROUP BY
            recipes.id,
            recipes.title,
            recipes.image,
            recipes.cooking_time,
            categories.name
        ORDER BY categories.id, recipes.id";

$result = mysqli_query($connect, $sql);

$recipes = mysqli_fetch_all($result, MYSQLI_ASSOC);

$baseLink = "choose_meal.php?date=" . urlencode($date)
    . "&meal=" . urlencode($meal)
    . "&week=" . $week;

require "components/header.php";
?>

<section class="container py-5">

    <!-- BACK BUTTON -->

    <a href="home.php?week=<?= $week ?>"
       class="btn btn-outline-success mb-4">

        &larr; Back to Meal Planner

    </a>


    <!-- PAGE TITLE -->

    <h1 class="fw-bold">
        Choose Your Meal
    </h1>

    <p class="lead text-muted">
        Find the perfect recipe for your meal plan.
    </p>


    <!-- SELECTED DATE AND MEAL -->

    <div class="card bg-light border-0 shadow-sm rounded-4 mb-4">

        <div class="card-body text-center p-4">

            <p class="text-muted mb-2">
                You are planning a meal for
            </p>

            <div class="display-5 mb-2">📅</div>

            <h3 class="fw-bold mb-3">

                <?= date("l, F j, Y", strtotime($date)) ?>

            </h3>

            <span class="badge rounded-pill bg-success fs-6 px-4 py-2">

                🍴 <?= e($meal) ?>

            </span>

        </div>

    </div>


    <!-- ERROR MESSAGE -->

    <?php if ($error != "") { ?>

        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>

    <?php } ?>


    <!-- RECIPE SEARCH -->

    <form method="GET" class="mb-4">

        <input type="hidden" name="date"
               value="<?= e($date) ?>">

        <input type="hidden" name="meal"
               value="<?= e($meal) ?>">

        <input type="hidden" name="week"
               value="<?= $week ?>">

        <input type="hidden" name="category"
               value="<?= e($selectedCategory) ?>">

        <input type="hidden" name="dietary"
               value="<?= e($selectedDiet) ?>">

        <div class="row justify-content-center g-2">

            <div class="col-md-8">

                <input type="search"
                       name="search"
                       class="form-control form-control-lg rounded-pill"
                       placeholder="Search recipes..."
                       value="<?= e($search) ?>">

            </div>

            <div class="col-auto">

                <button type="submit"
                        class="btn btn-success btn-lg rounded-pill px-4">

                    Search

                </button>

            </div>

        </div>

    </form>


    <!-- CATEGORY FILTERS -->

    <div class="text-center mb-3">

        <?php foreach ($categories as $category) { ?>

            <a href="<?= e($baseLink
                . "&category=" . urlencode($category)
                . "&search=" . urlencode($search)
                . "&dietary=" . urlencode($selectedDiet)) ?>"

               class="btn <?= $selectedCategory == $category
                   ? "btn-success"
                   : "btn-outline-success" ?> rounded-pill m-1">

                <?= e($category) ?>

            </a>

        <?php } ?>

    </div>


    <!-- DIETARY FILTERS -->

    <div class="text-center mb-5">

        <?php foreach ($dietaryTypes as $diet) { ?>

            <?php

            $dietValue = $selectedDiet == $diet ? "" : $diet;

            ?>

            <a href="<?= e($baseLink
                . "&category=" . urlencode($selectedCategory)
                . "&search=" . urlencode($search)
                . "&dietary=" . urlencode($dietValue)) ?>"

               class="btn <?= $selectedDiet == $diet
                   ? "btn-success"
                   : "btn-outline-success" ?> rounded-pill m-1">

                <?= e($diet) ?>

            </a>

        <?php } ?>

        <a href="<?= e($baseLink) ?>"
           class="btn btn-outline-secondary rounded-pill m-1">

            Clear Filters

        </a>

    </div>


    <!-- RECIPE CARDS -->

    <div class="row g-4">

        <?php

        $recipeCount = 0;

        foreach ($recipes as $recipe) {

            $diets = explode("|", $recipe["diets"] ?? "");

            if ($selectedCategory != "All Recipes"
                && $selectedCategory != $recipe["category"]) {
                continue;
            }

            if ($search != ""
                && stripos($recipe["title"], $search) === false) {
                continue;
            }

            if ($selectedDiet != ""
                && !in_array($selectedDiet, $diets)) {
                continue;
            }

            $recipeCount++;

            // RECIPE DETAILS LINK

            $detailLink = "meal_recipe.php?" . http_build_query([
                "id" => $recipe["id"],
                "date" => $date,
                "meal" => $meal,
                "week" => $week,
                "category" => $selectedCategory,
                "search" => $search,
                "dietary" => $selectedDiet
            ]);

        ?>

            <div class="col-12 col-sm-6 col-md-4">

                <div class="card h-100 rounded-4 overflow-hidden shadow-sm border-0">

                    <!-- CLICKABLE RECIPE IMAGE -->

                    <div class="ratio ratio-4x3">

                        <a href="<?= e($detailLink) ?>"
                           aria-label="View recipe">

                            <?php if (!empty($recipe["image"])) { ?>

                                <img src="images/recipes/<?= e(basename($recipe["image"])) ?>"
                                     class="card-img-top object-fit-cover w-100 h-100"
                                     alt="<?= e($recipe["title"]) ?>">

                            <?php } else { ?>

                                <div class="bg-light d-flex align-items-center justify-content-center h-100">
                                    No image
                                </div>

                            <?php } ?>

                        </a>

                    </div>


                    <!-- RECIPE INFORMATION -->

                    <div class="card-body text-center d-flex flex-column">

                        <div>

                            <span class="badge text-bg-light border mb-2">
                                <?= e($recipe["category"]) ?>
                            </span>

                        </div>

                        <h5 class="card-title fw-bold">

                            <?= e($recipe["title"]) ?>

                        </h5>

                        <p class="text-muted">

                            ⏱ <?= (int)$recipe["cooking_time"] ?> min

                        </p>

                        <div class="mb-3">

                            <?php foreach ($diets as $diet) { ?>

                                <?php if ($diet != "") { ?>

                                    <span class="badge rounded-pill text-bg-light border m-1">

                                        <?= e($diet) ?>

                                    </span>

                                <?php } ?>

                            <?php } ?>

                        </div>


                        <!-- VIEW RECIPE BUTTON -->

                        <a href="<?= e($detailLink) ?>"
                           class="btn btn-outline-success w-100 mb-2">

                            View Recipe

                        </a>


                        <!-- ADD TO PLANNER -->

                        <form method="POST" class="mt-auto">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e($_SESSION["csrf_token"]) ?>">

                            <input type="hidden"
                                   name="recipe_id"
                                   value="<?= (int)$recipe["id"] ?>">

                            <button type="submit"
                                    class="btn btn-success w-100">

                                + Add to Planner

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        <?php } ?>

    </div>


    <!-- NO RECIPES FOUND -->

    <?php if ($recipeCount == 0) { ?>

        <div class="alert alert-light border text-center mt-4">

            No recipes found. Please try another search.

        </div>

    <?php } ?>

</section>

<?php require "components/footer.php"; ?>
