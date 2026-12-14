<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

// US03 Browse recipes + US05 Search & filter
// Everyone can browse (also guests), like on the homepage.

$pageTitle = "Recipes";

$categories = ["All Recipes", "Breakfast", "Salads", "Soups", "Main Dishes", "Snacks", "Desserts"];
$dietaryTypes = ["Gluten-free", "High-protein", "Sugar-free"];

// Read filters from the URL (same names as the homepage search form)
$search = trim($_GET["search"] ?? "");
$selectedCategory = $_GET["category"] ?? "All Recipes";
$selectedDiet = $_GET["dietary"] ?? "";

// Only allow known values
if (!in_array($selectedCategory, $categories, true)) {
    $selectedCategory = "All Recipes";
}
if (!in_array($selectedDiet, $dietaryTypes, true)) {
    $selectedDiet = "";
}
if (mb_strlen($search) > 100) {
    $search = mb_substr($search, 0, 100);
}


// BUILD THE QUERY (prepared statement, filters only added when used)

$sql = "SELECT
            recipes.id,
            recipes.title,
            recipes.image,
            recipes.cooking_time,
            categories.name AS category,
            GROUP_CONCAT(dietary_types.name ORDER BY dietary_types.id SEPARATOR '|') AS diets
        FROM recipes
        JOIN categories ON recipes.category_id = categories.id
        LEFT JOIN recipe_diets ON recipes.id = recipe_diets.recipe_id
        LEFT JOIN dietary_types ON recipe_diets.dietary_type_id = dietary_types.id
        WHERE 1 = 1";

$types = "";
$params = [];

if ($search !== "") {
    $sql .= " AND recipes.title LIKE ?";
    $types .= "s";
    $params[] = "%" . $search . "%";
}

if ($selectedCategory !== "All Recipes") {
    $sql .= " AND categories.name = ?";
    $types .= "s";
    $params[] = $selectedCategory;
}

if ($selectedDiet !== "") {
    $sql .= " AND EXISTS (
                SELECT 1 FROM recipe_diets rd
                JOIN dietary_types dt ON rd.dietary_type_id = dt.id
                WHERE rd.recipe_id = recipes.id AND dt.name = ?
              )";
    $types .= "s";
    $params[] = $selectedDiet;
}

$sql .= " GROUP BY recipes.id, recipes.title, recipes.image, recipes.cooking_time, categories.name, categories.id
          ORDER BY categories.id, recipes.title";

$stmt = mysqli_prepare($connect, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$recipes = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);


// Helper: link that keeps the other filters
function recipesLink($search, $category, $diet)
{
    return "recipes.php?" . http_build_query([
        "search" => $search,
        "category" => $category,
        "dietary" => $diet
    ]);
}

require "components/header.php";
?>

<section class="container py-5">

    <!-- PAGE TITLE -->

    <div class="text-center mb-4">
        <h1 class="fw-bold">Find Your Perfect Recipe</h1>
        <p class="lead text-muted">Discover vegan recipes that fit your lifestyle.</p>
    </div>


    <!-- SEARCH -->

    <form method="GET" action="recipes.php" class="mb-4">

        <input type="hidden" name="category" value="<?= e($selectedCategory) ?>">
        <input type="hidden" name="dietary" value="<?= e($selectedDiet) ?>">

        <div class="row justify-content-center g-2">
            <div class="col-md-8">
                <input type="search" name="search" maxlength="100"
                       class="form-control form-control-lg rounded-pill"
                       placeholder="Search vegan recipes..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-success btn-lg rounded-pill px-4">Search</button>
            </div>
        </div>

    </form>


    <!-- CATEGORY FILTERS -->

    <div class="text-center mb-3">
        <?php foreach ($categories as $category) { ?>
            <a href="<?= e(recipesLink($search, $category, $selectedDiet)) ?>"
               class="btn <?= $selectedCategory === $category ? "btn-success" : "btn-outline-success" ?> rounded-pill m-1">
                <?= e($category) ?>
            </a>
        <?php } ?>
    </div>


    <!-- DIETARY FILTERS (click again to turn off) -->

    <div class="text-center mb-5">
        <?php foreach ($dietaryTypes as $diet) { ?>
            <a href="<?= e(recipesLink($search, $selectedCategory, $selectedDiet === $diet ? "" : $diet)) ?>"
               class="btn <?= $selectedDiet === $diet ? "btn-success" : "btn-outline-success" ?> rounded-pill m-1">
                <?= e($diet) ?>
            </a>
        <?php } ?>

        <a href="recipes.php" class="btn btn-outline-secondary rounded-pill m-1">Clear Filters</a>
    </div>


    <!-- RESULT COUNT -->

    <p class="text-muted mb-4">
        <?= count($recipes) ?> <?= count($recipes) === 1 ? "recipe" : "recipes" ?> found
    </p>


    <!-- RECIPE CARDS -->

    <?php if (count($recipes) === 0) { ?>

        <div class="alert alert-light border text-center py-5">
            <div class="display-6 mb-2">🥕</div>
            <p class="mb-3">No recipes match your search. Try another word or remove a filter.</p>
            <a href="recipes.php" class="btn btn-success rounded-pill">Show all recipes</a>
        </div>

    <?php } else { ?>

        <div class="row g-4">

            <?php foreach ($recipes as $recipe) {
                $diets = array_filter(explode("|", $recipe["diets"] ?? ""));
            ?>

                <div class="col-12 col-sm-6 col-lg-4">

                    <a href="recipe.php?id=<?= (int)$recipe["id"] ?>"
                       class="card h-100 rounded-4 overflow-hidden shadow-sm border-0 text-decoration-none text-reset recipe-card">

                        <div class="ratio ratio-4x3">
                            <?php if (!empty($recipe["image"])) { ?>
                                <img src="images/recipes/<?= e(basename($recipe["image"])) ?>"
                                     class="card-img-top object-fit-cover"
                                     alt="<?= e($recipe["title"]) ?>" loading="lazy">
                            <?php } else { ?>
                                <div class="bg-light d-flex align-items-center justify-content-center">No image</div>
                            <?php } ?>
                        </div>

                        <div class="card-body text-center">

                            <span class="badge text-bg-light border mb-2"><?= e($recipe["category"]) ?></span>

                            <h5 class="card-title fw-bold"><?= e($recipe["title"]) ?></h5>

                            <p class="text-muted mb-2">⏱ <?= (int)$recipe["cooking_time"] ?> min</p>

                            <?php foreach ($diets as $diet) { ?>
                                <span class="badge rounded-pill text-bg-light border m-1"><?= e($diet) ?></span>
                            <?php } ?>

                        </div>

                    </a>

                </div>

            <?php } ?>

        </div>

    <?php } ?>

</section>

<?php require "components/footer.php"; ?>
