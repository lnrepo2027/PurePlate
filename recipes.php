<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

// US03 Browse recipes + US05 Search & filter

$categories = ["All Recipes", "Breakfast", "Salads", "Soups", "Main Dishes", "Snacks", "Desserts"];

// ---------- 1. READ THE FILTERS FROM THE URL ----------

$search = "";
$selectedCategory = "All Recipes";
$sort = "newest";
$glutenFree = $highProtein = $sugarFree = false;

if (isset($_GET["search"])) {
    $search = cleanInputs($_GET["search"]);
}
if (isset($_GET["category"]) && $_GET["category"] != "") {
    $selectedCategory = cleanInputs($_GET["category"]);
}
if (isset($_GET["sort"])) {
    $sort = $_GET["sort"];
}

// The three dietary checkboxes
if (isset($_GET["gluten_free"])) {
    $glutenFree = true;
}
if (isset($_GET["high_protein"])) {
    $highProtein = true;
}
if (isset($_GET["sugar_free"])) {
    $sugarFree = true;
}

// The homepage sends one diet as "dietary=..."
if (isset($_GET["dietary"])) {
    if ($_GET["dietary"] == "Gluten-free") {
        $glutenFree = true;
    } elseif ($_GET["dietary"] == "High-protein") {
        $highProtein = true;
    } elseif ($_GET["dietary"] == "Sugar-free") {
        $sugarFree = true;
    }
}

// Sorting: we never put user input into the SQL, we only choose one of our own texts
if ($sort == "oldest") {
    $orderBy = "recipes.id ASC";
} elseif ($sort == "fastest") {
    $orderBy = "recipes.cooking_time ASC";
} elseif ($sort == "az") {
    $orderBy = "recipes.title ASC";
} else {
    $sort = "newest";
    $orderBy = "recipes.id DESC";
}


// ---------- 2. GET THE RECIPES (prepared statement, Day 11) ----------

$sql = "SELECT recipes.*, categories.name AS category
        FROM recipes
        JOIN categories ON recipes.category_id = categories.id
        WHERE recipes.title LIKE ?
        ORDER BY $orderBy";

$searchWord = "%" . $search . "%";

$stmt = mysqli_prepare($connect, $sql);
mysqli_stmt_bind_param($stmt, "s", $searchWord);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);


// ---------- 3. BUILD THE CARDS ----------

$cards = "";
$count = 0;

foreach ($rows as $row) {

    // Category filter
    if ($selectedCategory != "All Recipes" && $selectedCategory != $row["category"]) {
        continue;
    }

    // Dietary types of this recipe
    $sqlDiets = "SELECT dietary_types.name
                 FROM recipe_diets
                 JOIN dietary_types ON recipe_diets.dietary_type_id = dietary_types.id
                 WHERE recipe_diets.recipe_id = {$row['id']}";
    $resultDiets = mysqli_query($connect, $sqlDiets);
    $diets = mysqli_fetch_all($resultDiets, MYSQLI_ASSOC);

    $isGlutenFree = $isHighProtein = $isSugarFree = false;
    $badges = "";

    foreach ($diets as $diet) {
        $badges .= "<span class='badge rounded-pill text-bg-light border m-1'>{$diet['name']}</span>";

        if ($diet["name"] == "Gluten-free") {
            $isGlutenFree = true;
        } elseif ($diet["name"] == "High-protein") {
            $isHighProtein = true;
        } elseif ($diet["name"] == "Sugar-free") {
            $isSugarFree = true;
        }
    }

    // Dietary filters: the recipe needs every ticked diet
    if ($glutenFree && !$isGlutenFree) {
        continue;
    }
    if ($highProtein && !$isHighProtein) {
        continue;
    }
    if ($sugarFree && !$isSugarFree) {
        continue;
    }

    $count++;

    // "Add to Planner" goes to the form on the recipe page (guests log in first)
    if (isset($_SESSION["user"])) {
        $plannerLink = "recipe.php?id={$row['id']}#add-to-planner";
    } else {
        $plannerLink = "login.php";
    }

    $title = e($row["title"]);
    $image = e($row["image"]);

    $cards .= "
    <div class='col-12 col-sm-6 col-lg-4'>
        <div class='card h-100 rounded-4 overflow-hidden shadow-sm border-0 recipe-card'>
            <a href='recipe.php?id={$row['id']}' class='ratio ratio-4x3 d-block'>
                <img src='images/recipes/{$image}' class='card-img-top object-fit-cover' alt='{$title}'>
            </a>
            <div class='card-body text-center d-flex flex-column'>
                <div><span class='badge text-bg-light border mb-2'>{$row['category']}</span></div>
                <h5 class='card-title fw-bold'>{$title}</h5>
                <p class='text-muted mb-2'>⏱ {$row['cooking_time']} min</p>
                <div class='mb-3'>$badges</div>
                <div class='mt-auto'>
                    <a href='recipe.php?id={$row['id']}' class='btn btn-outline-success w-100 mb-2'>View Recipe</a>
                    <a href='{$plannerLink}' class='btn btn-success w-100'>+ Add to Planner</a>
                </div>
            </div>
        </div>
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

// Where the "+ Create Recipe" button goes
if (isLoggedIn()) {
    $createLink = "create_recipe.php";
} else {
    $createLink = "login.php";
}

$pageTitle = "Recipes";
require "components/header.php";
?>

<section class="container py-5">

    <div class="text-center mb-4">
        <h1 class="fw-bold">Find Your Perfect Recipe</h1>
        <p class="lead text-muted">Discover vegan recipes that fit your lifestyle.</p>
    </div>

    <!-- One form for search, categories, dietary filters and sorting -->
    <form method="GET" action="recipes.php">

        <!-- keeps the chosen category when you press Search or Apply -->
        <input type="hidden" name="category" value="<?= $selectedCategory ?>">

        <!-- SEARCH -->
        <div class="row g-2 mb-4">
            <div class="col">
                <input type="search" name="search" class="form-control form-control-lg rounded-pill"
                       placeholder="Search recipes..." value="<?= $search ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-success btn-lg rounded-pill px-4">Search</button>
            </div>
        </div>

        <!-- CATEGORIES (each button sends its category) -->
        <div class="d-flex flex-wrap gap-2 mb-4">
            <?php foreach ($categories as $category) { ?>
                <button type="submit" name="category" value="<?= $category ?>"
                        class="btn <?= $selectedCategory == $category ? "btn-success" : "btn-outline-success" ?> rounded-pill px-3">
                    <?= $category ?>
                </button>
            <?php } ?>
        </div>

        <!-- DIETARY FILTERS + CREATE BUTTON -->
        <div class="row align-items-end g-3 mb-3">
            <div class="col-md">
                <p class="fw-bold mb-2">Dietary Filters</p>

                <div class="form-check form-check-inline me-4">
                    <input class="form-check-input" type="checkbox" name="gluten_free" id="gluten_free" <?= $glutenFree ? "checked" : "" ?>>
                    <label class="form-check-label" for="gluten_free">Gluten-free</label>
                </div>
                <div class="form-check form-check-inline me-4">
                    <input class="form-check-input" type="checkbox" name="high_protein" id="high_protein" <?= $highProtein ? "checked" : "" ?>>
                    <label class="form-check-label" for="high_protein">High-protein</label>
                </div>
                <div class="form-check form-check-inline me-4">
                    <input class="form-check-input" type="checkbox" name="sugar_free" id="sugar_free" <?= $sugarFree ? "checked" : "" ?>>
                    <label class="form-check-label" for="sugar_free">Sugar-free</label>
                </div>
            </div>

            <div class="col-md-auto">
                <a href="<?= $createLink ?>" class="btn btn-outline-success btn-lg rounded-pill px-4">+ Create Recipe</a>
            </div>
        </div>

        <hr class="my-4">

        <!-- RESULT COUNT + SORTING -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <p class="fs-5 mb-0"><?= $count ?> recipes found</p>

            <div class="d-flex align-items-center gap-2">
                <label for="sort" class="text-nowrap">Sort by:</label>
                <select name="sort" id="sort" class="form-select">
                    <option value="newest" <?= $sort == "newest" ? "selected" : "" ?>>Newest</option>
                    <option value="oldest" <?= $sort == "oldest" ? "selected" : "" ?>>Oldest</option>
                    <option value="fastest" <?= $sort == "fastest" ? "selected" : "" ?>>Fastest</option>
                    <option value="az" <?= $sort == "az" ? "selected" : "" ?>>A–Z</option>
                </select>
                <button type="submit" class="btn btn-outline-success">Apply</button>
            </div>
        </div>

    </form>

    <!-- RECIPE CARDS -->
    <div class="row g-4">
        <?= $cards ?>
    </div>

</section>

<?php require "components/footer.php"; ?>
