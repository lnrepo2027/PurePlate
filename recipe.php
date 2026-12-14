<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

// US04 Recipe details + US09 Add the recipe to the weekly planner

$row = null;
$diets = [];
$planMessage = "";
$mealDate = "";
$mealType = "";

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


// ---------- ADD TO PLANNER (only users) ----------

if ($row && isset($_SESSION["user"]) && isset($_POST["add-plan"])) {

    $mealDate = trim($_POST["meal_date"]);
    $mealType = trim($_POST["meal_type"]);

    if (empty($mealDate)) {
        $planMessage = "<div class='alert alert-danger'>Please choose a date.</div>";
    } elseif ($mealType != "breakfast" && $mealType != "lunch" && $mealType != "dinner" && $mealType != "dessert") {
        $planMessage = "<div class='alert alert-danger'>Please choose a meal.</div>";
    } else {
        try {
            // Is there already a recipe in this slot? (US09: one recipe per slot)
            $sql = "SELECT id FROM meal_plans WHERE user_id = ? AND meal_date = ? AND meal_type = ?";
            $stmt = mysqli_prepare($connect, $sql);
            mysqli_stmt_bind_param($stmt, "iss", $_SESSION["user"], $mealDate, $mealType);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) == 1) {
                // replace the recipe in this slot
                $plan = mysqli_fetch_assoc($result);
                $sql = "UPDATE meal_plans SET recipe_id = ? WHERE id = ?";
                $stmt = mysqli_prepare($connect, $sql);
                mysqli_stmt_bind_param($stmt, "ii", $row["id"], $plan["id"]);
            } else {
                // add a new meal
                $sql = "INSERT INTO meal_plans (user_id, recipe_id, meal_date, meal_type) VALUES (?, ?, ?, ?)";
                $stmt = mysqli_prepare($connect, $sql);
                mysqli_stmt_bind_param($stmt, "iiss", $_SESSION["user"], $row["id"], $mealDate, $mealType);
            }

            mysqli_stmt_execute($stmt);
            $planMessage = "<div class='alert alert-success'>Added to your meal planner! <a href='home.php'>Open my planner</a></div>";
        } catch (mysqli_sql_exception $e) {
            $planMessage = "<div class='alert alert-danger'>Please choose a valid date.</div>";
        }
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
                    <img src="images/recipes/<?= e($row["image"]) ?>" class="object-fit-cover" alt="<?= e($row["title"]) ?>">
                </div>
            </div>

            <!-- TITLE, FACTS AND ADD TO PLANNER -->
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

                <!-- EDIT / DELETE: only for the owner of the recipe or an admin (US07, US08) -->
                <?php if ((isset($_SESSION["user"]) && $_SESSION["user"] == $row["user_id"]) || isset($_SESSION["adm"])) { ?>
                    <div class="mb-4">
                        <a href="edit_recipe.php?id=<?= $row["id"] ?>" class="btn btn-outline-success rounded-pill px-4 me-2">Edit</a>
                        <a href="delete_recipe.php?id=<?= $row["id"] ?>" class="btn btn-outline-danger rounded-pill px-4">Delete</a>
                    </div>
                <?php } ?>

                <div id="add-to-planner">
                    <?php if (isset($_SESSION["user"])) { ?>

                        <?= $planMessage ?>

                        <form method="post" action="recipe.php?id=<?= $row["id"] ?>#add-to-planner"
                              class="card border-0 shadow-sm rounded-4 p-3">
                            <p class="fw-bold mb-2">Add to my meal planner</p>
                            <div class="row g-2">
                                <div class="col-sm-5">
                                    <input type="date" name="meal_date" class="form-control" value="<?= e($mealDate) ?>" required>
                                </div>
                                <div class="col-sm-4">
                                    <select name="meal_type" class="form-select" required>
                                        <option value="">Meal</option>
                                        <option value="breakfast" <?= $mealType == "breakfast" ? "selected" : "" ?>>Breakfast</option>
                                        <option value="lunch" <?= $mealType == "lunch" ? "selected" : "" ?>>Lunch</option>
                                        <option value="dinner" <?= $mealType == "dinner" ? "selected" : "" ?>>Dinner</option>
                                        <option value="dessert" <?= $mealType == "dessert" ? "selected" : "" ?>>Dessert</option>
                                    </select>
                                </div>
                                <div class="col-sm-3">
                                    <button type="submit" name="add-plan" class="btn btn-success w-100">+ Add</button>
                                </div>
                            </div>
                        </form>

                    <?php } elseif (!isset($_SESSION["adm"])) { ?>
                        <a href="login.php" class="btn btn-success rounded-pill px-4">Log in to plan this meal</a>
                    <?php } ?>
                </div>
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
