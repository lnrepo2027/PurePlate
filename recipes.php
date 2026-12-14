<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

// US03 Browse recipes + US05 Search & filter

$categories = ["All Recipes", "Breakfast", "Salads", "Soups", "Main Dishes", "Snacks", "Desserts"];
$dietaryTypes = ["Gluten-free", "High-protein", "Sugar-free"];

// Read the filters from the URL (same names as the search form on the homepage)
$search = "";
$selectedCategory = "All Recipes";
$selectedDiet = "";

if (isset($_GET["search"])) {
    $search = cleanInputs($_GET["search"]);
}
if (isset($_GET["category"]) && $_GET["category"] != "") {
    $selectedCategory = cleanInputs($_GET["category"]);
}
if (isset($_GET["dietary"])) {
    $selectedDiet = cleanInputs($_GET["dietary"]);
}

// 1. Get the recipes whose name contains the search word (prepared statement, Day 11)
$sql = "SELECT recipes.*, categories.name AS category
        FROM recipes
        JOIN categories ON recipes.category_id = categories.id
        WHERE recipes.title LIKE ?";

$searchWord = "%" . $search . "%";

$stmt = mysqli_prepare($connect, $sql);
mysqli_stmt_bind_param($stmt, "s", $searchWord);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

// 2. Build the cards and use the category and dietary filters
$cards = "";
$count = 0;

foreach ($rows as $row) {

    // Category filter
    if ($selectedCategory != "All Recipes" && $selectedCategory != $row["category"]) {
        continue;
    }

    // Get the dietary types of this recipe
    $sqlDiets = "SELECT dietary_types.name
                 FROM recipe_diets
                 JOIN dietary_types ON recipe_diets.dietary_type_id = dietary_types.id
                 WHERE recipe_diets.recipe_id = {$row['id']}";
    $resultDiets = mysqli_query($connect, $sqlDiets);
    $diets = mysqli_fetch_all($resultDiets, MYSQLI_ASSOC);

    // Dietary filter
    $hasDiet = false;
    $badges = "";
    foreach ($diets as $diet) {
        $badges .= "<span class='badge rounded-pill text-bg-light border m-1'>{$diet['name']}</span>";
        if ($diet["name"] == $selectedDiet) {
            $hasDiet = true;
        }
    }
    if ($selectedDiet != "" && $hasDiet == false) {
        continue;
    }

    $count++;

    $cards .= "
    <div class='col-12 col-sm-6 col-lg-4'>
        <a href='recipe.php?id={$row['id']}' class='card h-100 rounded-4 overflow-hidden shadow-sm border-0 text-decoration-none text-reset recipe-card'>
            <div class='ratio ratio-4x3'>
                <img src='images/recipes/{$row['image']}' class='card-img-top object-fit-cover' alt='{$row['title']}'>
            </div>
            <div class='card-body text-center'>
                <span class='badge text-bg-light border mb-2'>{$row['category']}</span>
                <h5 class='card-title fw-bold'>{$row['title']}</h5>
                <p class='text-muted mb-2'>⏱ {$row['cooking_time']} min</p>
                $badges
            </div>
        </a>
    </div>";
}

if ($count == 0) {
    $cards = "
    <div class='col-12'>
        <div class='alert alert-light border text-center py-5'>
            <p class='mb-3'>No recipes match your search. Try another word or remove a filter.</p>
            <a href='recipes.php' class='btn btn-success rounded-pill'>Show all recipes</a>
        </div>
    </div>";
}

mysqli_close($connect);

$pageTitle = "Recipes";
require "components/header.php";
?>

<section class="container py-5">

    <div class="text-center mb-4">
        <h1 class="fw-bold">Find Your Perfect Recipe</h1>
        <p class="lead text-muted">Discover vegan recipes that fit your lifestyle.</p>
    </div>

    <!-- SEARCH -->
    <form method="GET" action="recipes.php" class="mb-4">
        <input type="hidden" name="category" value="<?= $selectedCategory ?>">
        <input type="hidden" name="dietary" value="<?= $selectedDiet ?>">

        <div class="row justify-content-center g-2">
            <div class="col-md-8">
                <input type="search" name="search" class="form-control form-control-lg rounded-pill"
                       placeholder="Search vegan recipes..." value="<?= $search ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-success btn-lg rounded-pill px-4">Search</button>
            </div>
        </div>
    </form>

    <!-- CATEGORY FILTERS -->
    <div class="text-center mb-3">
        <?php foreach ($categories as $category) { ?>
            <a href="recipes.php?category=<?= $category ?>&dietary=<?= $selectedDiet ?>&search=<?= $search ?>"
               class="btn <?= $selectedCategory == $category ? "btn-success" : "btn-outline-success" ?> rounded-pill m-1">
                <?= $category ?>
            </a>
        <?php } ?>
    </div>

    <!-- DIETARY FILTERS -->
    <div class="text-center mb-5">
        <?php foreach ($dietaryTypes as $diet) { ?>
            <a href="recipes.php?category=<?= $selectedCategory ?>&dietary=<?= $diet ?>&search=<?= $search ?>"
               class="btn <?= $selectedDiet == $diet ? "btn-success" : "btn-outline-success" ?> rounded-pill m-1">
                <?= $diet ?>
            </a>
        <?php } ?>
        <a href="recipes.php" class="btn btn-outline-secondary rounded-pill m-1">Clear Filters</a>
    </div>

    <p class="text-muted mb-4"><?= $count ?> recipes found</p>

    <!-- RECIPE CARDS -->
    <div class="row g-4">
        <?= $cards ?>
    </div>

</section>

<?php require "components/footer.php"; ?>
