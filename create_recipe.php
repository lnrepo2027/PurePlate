<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";
require_once "components/file_upload.php";

// US06 Create recipe - only for logged-in users and admins
requireLogin();

if (isset($_SESSION["user"])) {
    $userId = $_SESSION["user"];
} else {
    $userId = $_SESSION["adm"];
}

// Categories and dietary types for the form
$result = mysqli_query($connect, "SELECT * FROM categories");
$categories = mysqli_fetch_all($result, MYSQLI_ASSOC);

$result = mysqli_query($connect, "SELECT * FROM dietary_types");
$dietaryTypes = mysqli_fetch_all($result, MYSQLI_ASSOC);

$error = false;
$title = $categoryId = $cookingTime = $ingredients = $instructions = "";
$chosenDiets = [];
$titleError = $categoryError = $timeError = $pictureError = $ingredientsError = $instructionsError = $veganError = "";
$message = "";

if (isset($_POST["create"])) {

    // Recipe texts: trim + strip_tags. We print them later with e() (htmlspecialchars).
    $title = trim(strip_tags($_POST["title"]));
    $categoryId = trim($_POST["category"]);
    $cookingTime = trim($_POST["cooking_time"]);
    $ingredients = trim(strip_tags($_POST["ingredients"]));
    $instructions = trim(strip_tags($_POST["instructions"]));

    if (isset($_POST["diets"])) {
        $chosenDiets = $_POST["diets"];
    }

    // Title
    if (empty($title)) {
        $error = true;
        $titleError = "Please enter a recipe title.";
    } elseif (strlen($title) < 3 || strlen($title) > 150) {
        $error = true;
        $titleError = "The title must have 3 to 150 characters.";
    }

    // Category: must be one of the categories from the database
    $categoryFound = false;
    foreach ($categories as $category) {
        if ($category["id"] == $categoryId) {
            $categoryFound = true;
        }
    }
    if (!$categoryFound) {
        $error = true;
        $categoryError = "Please choose a category.";
    }

    // Cooking time: only numbers, 1 to 600 minutes
    if (!preg_match("/^[0-9]+$/", $cookingTime) || $cookingTime < 1 || $cookingTime > 600) {
        $error = true;
        $timeError = "Please enter the cooking time in minutes (1 to 600).";
    }

    // Ingredients and instructions
    if (empty($ingredients)) {
        $error = true;
        $ingredientsError = "Please enter the ingredients.";
    }
    if (empty($instructions)) {
        $error = true;
        $instructionsError = "Please enter the instructions.";
    }

    // US06: the user must confirm the recipe is vegan
    if (!isset($_POST["is_vegan"])) {
        $error = true;
        $veganError = "Please confirm that your recipe is 100% vegan.";
    }

    // Upload the picture only when everything else is ok
    if (!$error) {
        $picture = fileUpload($_FILES["picture"]);

        if ($picture[0] == "") {
            $error = true;
            $pictureError = $picture[1];
        }
    }

    // Save the recipe
    if (!$error) {
        $sql = "INSERT INTO recipes (user_id, category_id, title, image, ingredients, instructions, cooking_time)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "iissssi", $userId, $categoryId, $title, $picture[0], $ingredients, $instructions, $cookingTime);

        if (mysqli_stmt_execute($stmt)) {

            $recipeId = mysqli_insert_id($connect); // the id of the new recipe

            // Save the chosen dietary types (only ids that exist)
            foreach ($chosenDiets as $dietId) {
                foreach ($dietaryTypes as $diet) {
                    if ($diet["id"] == $dietId) {
                        $sql = "INSERT INTO recipe_diets (recipe_id, dietary_type_id) VALUES (?, ?)";
                        $stmt = mysqli_prepare($connect, $sql);
                        mysqli_stmt_bind_param($stmt, "ii", $recipeId, $dietId);
                        mysqli_stmt_execute($stmt);
                    }
                }
            }

            $message = "<div class='alert alert-success'>Your recipe was saved! You will see it in a moment...</div>";
            header("refresh: 2; url=recipe.php?id={$recipeId}");

            $title = $categoryId = $cookingTime = $ingredients = $instructions = "";
            $chosenDiets = [];
        } else {
            $message = "<div class='alert alert-danger'>Something went wrong, please try again.</div>";
        }
    }
}

mysqli_close($connect);

$pageTitle = "Create Recipe";
require "components/header.php";
?>

<section class="container py-5" style="max-width: 820px;">

    <a href="recipes.php" class="btn btn-outline-success mb-4">&larr; Back to Recipes</a>

    <div class="text-center mb-4">
        <h1 class="fw-bold">Create Recipe</h1>
        <p class="lead text-muted">Share your favorite vegan recipe!</p>
    </div>

    <?= $message ?>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 p-md-5">

            <form method="post" enctype="multipart/form-data" autocomplete="off">

                <!-- TITLE -->
                <div class="mb-4">
                    <label for="title" class="form-label fw-bold">Recipe Title *</label>
                    <input type="text" id="title" name="title" class="form-control"
                           placeholder="e.g. Creamy Mushroom Pasta"
                           value="<?= e($title) ?>" required minlength="3" maxlength="150">
                    <span class="text-danger"><?= $titleError ?></span>
                </div>

                <!-- CATEGORY AND TIME -->
                <div class="row g-3 mb-4">
                    <div class="col-md-7">
                        <label for="category" class="form-label fw-bold">Category *</label>
                        <select id="category" name="category" class="form-select" required>
                            <option value="">Select category</option>
                            <?php foreach ($categories as $category) { ?>
                                <option value="<?= $category["id"] ?>" <?= $category["id"] == $categoryId ? "selected" : "" ?>>
                                    <?= $category["name"] ?>
                                </option>
                            <?php } ?>
                        </select>
                        <span class="text-danger"><?= $categoryError ?></span>
                    </div>
                    <div class="col-md-5">
                        <label for="cooking_time" class="form-label fw-bold">Cooking Time *</label>
                        <div class="input-group">
                            <input type="number" id="cooking_time" name="cooking_time" class="form-control"
                                   placeholder="30" value="<?= e($cookingTime) ?>" required min="1" max="600">
                            <span class="input-group-text">min</span>
                        </div>
                        <span class="text-danger"><?= $timeError ?></span>
                    </div>
                </div>

                <!-- DIETARY TYPES -->
                <div class="mb-4">
                    <p class="form-label fw-bold">Dietary Types (optional)</p>
                    <?php foreach ($dietaryTypes as $diet) {
                        $checked = "";
                        foreach ($chosenDiets as $dietId) {
                            if ($dietId == $diet["id"]) {
                                $checked = "checked";
                            }
                        }
                    ?>
                        <div class="form-check form-check-inline me-4">
                            <input class="form-check-input" type="checkbox" name="diets[]"
                                   id="diet<?= $diet["id"] ?>" value="<?= $diet["id"] ?>" <?= $checked ?>>
                            <label class="form-check-label" for="diet<?= $diet["id"] ?>"><?= $diet["name"] ?></label>
                        </div>
                    <?php } ?>
                </div>

                <!-- IMAGE -->
                <div class="mb-4">
                    <label for="picture" class="form-label fw-bold">Recipe Image</label>
                    <div class="upload-box text-center p-4">
                        <p class="mb-2">Upload your recipe photo</p>
                        <input type="file" id="picture" name="picture" class="form-control mx-auto" style="max-width: 360px;"
                               accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-text">JPG, PNG or WebP, maximum 5 MB</div>
                    </div>
                    <span class="text-danger"><?= $pictureError ?></span>
                </div>

                <!-- INGREDIENTS -->
                <div class="mb-4">
                    <label for="ingredients" class="form-label fw-bold">Ingredients *</label>
                    <textarea id="ingredients" name="ingredients" class="form-control" rows="5" required
                              placeholder="200 g pasta&#10;150 g mushrooms&#10;2 cloves of garlic&#10;..."><?= e($ingredients) ?></textarea>
                    <div class="form-text">One ingredient per line.</div>
                    <span class="text-danger"><?= $ingredientsError ?></span>
                </div>

                <!-- INSTRUCTIONS -->
                <div class="mb-4">
                    <label for="instructions" class="form-label fw-bold">Instructions *</label>
                    <textarea id="instructions" name="instructions" class="form-control" rows="6" required
                              placeholder="1. Cook the pasta.&#10;2. Chop and fry the mushrooms.&#10;3. Mix everything together.&#10;..."><?= e($instructions) ?></textarea>
                    <div class="form-text">One step per line.</div>
                    <span class="text-danger"><?= $instructionsError ?></span>
                </div>

                <!-- VEGAN CONFIRMATION (US06) -->
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="is_vegan" id="is_vegan" required>
                    <label class="form-check-label" for="is_vegan">
                        I confirm this recipe is 100% vegan (no meat, fish, eggs, dairy or honey). *
                    </label>
                    <br>
                    <span class="text-danger"><?= $veganError ?></span>
                </div>

                <!-- BUTTONS -->
                <div class="row g-3">
                    <div class="col-sm-6">
                        <a href="recipes.php" class="btn btn-outline-secondary btn-lg w-100">Cancel</a>
                    </div>
                    <div class="col-sm-6">
                        <button type="submit" name="create" class="btn btn-success btn-lg w-100">Create Recipe</button>
                    </div>
                </div>

            </form>

        </div>
    </div>

</section>

<?php require "components/footer.php"; ?>
