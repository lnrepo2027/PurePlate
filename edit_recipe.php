<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";
require_once "components/file_upload.php";

// US07 Edit own recipes (admins can edit every recipe)
requireLogin();

if (isset($_SESSION["user"])) {
    $userId = $_SESSION["user"];
    $isAdmin = false;
} else {
    $userId = $_SESSION["adm"];
    $isAdmin = true;
}

// ---------- 1. FIND THE RECIPE (Day 7) ----------

$row = null;
$allowed = false;

if (isset($_GET["id"])) {
    $id = $_GET["id"]; // grabbing the value of "id" from the url

    $sql = "SELECT * FROM recipes WHERE id = ?";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);

        // Only the owner or an admin may edit (Day 9: never trust the id in the URL)
        if ($row["user_id"] == $userId || $isAdmin) {
            $allowed = true;
        }
    }
}

// Categories and dietary types for the form
$result = mysqli_query($connect, "SELECT * FROM categories");
$categories = mysqli_fetch_all($result, MYSQLI_ASSOC);

$result = mysqli_query($connect, "SELECT * FROM dietary_types");
$dietaryTypes = mysqli_fetch_all($result, MYSQLI_ASSOC);

$error = false;
$titleError = $categoryError = $timeError = $pictureError = $ingredientsError = $instructionsError = $veganError = "";
$message = "";

if ($allowed) {

    // Fill the form with the saved recipe
    $title = $row["title"];
    $categoryId = $row["category_id"];
    $cookingTime = $row["cooking_time"];
    $ingredients = $row["ingredients"];
    $instructions = $row["instructions"];

    // The dietary types this recipe has now
    $chosenDiets = [];
    $result = mysqli_query($connect, "SELECT dietary_type_id FROM recipe_diets WHERE recipe_id = {$row['id']}");
    $savedDiets = mysqli_fetch_all($result, MYSQLI_ASSOC);
    foreach ($savedDiets as $savedDiet) {
        $chosenDiets[] = $savedDiet["dietary_type_id"];
    }


    // ---------- 2. SAVE THE CHANGES ----------

    if (isset($_POST["update"])) {

        $title = trim(strip_tags($_POST["title"]));
        $categoryId = trim($_POST["category"]);
        $cookingTime = trim($_POST["cooking_time"]);
        $ingredients = trim(strip_tags($_POST["ingredients"]));
        $instructions = trim(strip_tags($_POST["instructions"]));

        $chosenDiets = [];
        if (isset($_POST["diets"])) {
            $chosenDiets = $_POST["diets"];
        }

        // Same checks as on the Create page
        if (empty($title)) {
            $error = true;
            $titleError = "Please enter a recipe title.";
        } elseif (strlen($title) < 3 || strlen($title) > 150) {
            $error = true;
            $titleError = "The title must have 3 to 150 characters.";
        }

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

        if (!preg_match("/^[0-9]+$/", $cookingTime) || $cookingTime < 1 || $cookingTime > 600) {
            $error = true;
            $timeError = "Please enter the cooking time in minutes (1 to 600).";
        }

        if (empty($ingredients)) {
            $error = true;
            $ingredientsError = "Please enter the ingredients.";
        }
        if (empty($instructions)) {
            $error = true;
            $instructionsError = "Please enter the instructions.";
        }

        if (!isset($_POST["is_vegan"])) {
            $error = true;
            $veganError = "Please confirm that your recipe is 100% vegan.";
        }

        // New picture? (Day 7: only when a file was chosen)
        $newPicture = false;
        if (!$error && $_FILES["picture"]["error"] == 0) {
            $picture = fileUpload($_FILES["picture"]);

            if ($picture[0] == "") {
                $error = true;
                $pictureError = $picture[1];
            } else {
                $newPicture = true;
            }
        }

        if (!$error) {

            if ($newPicture) {
                // delete the old picture, but never the default one (Day 7)
                if ($row["image"] != "default.jpg") {
                    unlink("images/recipes/{$row['image']}");
                }

                $sql = "UPDATE recipes SET title = ?, category_id = ?, cooking_time = ?, ingredients = ?, instructions = ?, image = ? WHERE id = ?";
                $stmt = mysqli_prepare($connect, $sql);
                mysqli_stmt_bind_param($stmt, "siisssi", $title, $categoryId, $cookingTime, $ingredients, $instructions, $picture[0], $row["id"]);
            } else {
                $sql = "UPDATE recipes SET title = ?, category_id = ?, cooking_time = ?, ingredients = ?, instructions = ? WHERE id = ?";
                $stmt = mysqli_prepare($connect, $sql);
                mysqli_stmt_bind_param($stmt, "siissi", $title, $categoryId, $cookingTime, $ingredients, $instructions, $row["id"]);
            }

            if (mysqli_stmt_execute($stmt)) {

                // Dietary types: remove the old ones, save the ticked ones
                mysqli_query($connect, "DELETE FROM recipe_diets WHERE recipe_id = {$row['id']}");

                foreach ($chosenDiets as $dietId) {
                    foreach ($dietaryTypes as $diet) {
                        if ($diet["id"] == $dietId) {
                            $sql = "INSERT INTO recipe_diets (recipe_id, dietary_type_id) VALUES (?, ?)";
                            $stmt = mysqli_prepare($connect, $sql);
                            mysqli_stmt_bind_param($stmt, "ii", $row["id"], $dietId);
                            mysqli_stmt_execute($stmt);
                        }
                    }
                }

                $message = "<div class='alert alert-success'>Your recipe has been updated!</div>";
                header("refresh: 2; url=recipe.php?id={$row['id']}");
            } else {
                $message = "<div class='alert alert-danger'>Something went wrong, please try again.</div>";
            }
        }
    }
}

mysqli_close($connect);

$pageTitle = "Edit Recipe";
require "components/header.php";
?>

<section class="container py-5" style="max-width: 820px;">

    <?php if (!$allowed) { ?>

        <a href="recipes.php" class="btn btn-outline-success mb-4">&larr; Back to Recipes</a>
        <div class="alert alert-danger">This recipe doesn't exist, or you are not allowed to edit it.</div>

    <?php } else { ?>

        <a href="recipe.php?id=<?= $row["id"] ?>" class="btn btn-outline-success mb-4">&larr; Back to Recipe</a>

        <div class="text-center mb-4">
            <h1 class="fw-bold">Edit Recipe</h1>
            <p class="lead text-muted">Update your vegan recipe.</p>
        </div>

        <?= $message ?>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">

                <form method="post" enctype="multipart/form-data" autocomplete="off">

                    <!-- TITLE -->
                    <div class="mb-4">
                        <label for="title" class="form-label fw-bold">Recipe Title *</label>
                        <input type="text" id="title" name="title" class="form-control"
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
                                       value="<?= e($cookingTime) ?>" required min="1" max="600">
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
                        <div class="upload-box p-4">
                            <div class="row align-items-center g-3">
                                <div class="col-sm-4">
                                    <img src="images/recipes/<?= e($row["image"]) ?>" class="img-fluid rounded-3" alt="Current picture">
                                </div>
                                <div class="col-sm-8">
                                    <p class="mb-2">Choose a new photo only if you want to change it.</p>
                                    <input type="file" id="picture" name="picture" class="form-control"
                                           accept=".jpg,.jpeg,.png,.webp">
                                    <div class="form-text">JPG, PNG or WebP, maximum 5 MB</div>
                                </div>
                            </div>
                        </div>
                        <span class="text-danger"><?= $pictureError ?></span>
                    </div>

                    <!-- INGREDIENTS -->
                    <div class="mb-4">
                        <label for="ingredients" class="form-label fw-bold">Ingredients *</label>
                        <textarea id="ingredients" name="ingredients" class="form-control" rows="6" required><?= e($ingredients) ?></textarea>
                        <div class="form-text">One ingredient per line.</div>
                        <span class="text-danger"><?= $ingredientsError ?></span>
                    </div>

                    <!-- INSTRUCTIONS -->
                    <div class="mb-4">
                        <label for="instructions" class="form-label fw-bold">Instructions *</label>
                        <textarea id="instructions" name="instructions" class="form-control" rows="6" required><?= e($instructions) ?></textarea>
                        <div class="form-text">One step per line.</div>
                        <span class="text-danger"><?= $instructionsError ?></span>
                    </div>

                    <!-- VEGAN CONFIRMATION -->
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
                            <a href="recipe.php?id=<?= $row["id"] ?>" class="btn btn-outline-secondary btn-lg w-100">Cancel</a>
                        </div>
                        <div class="col-sm-6">
                            <button type="submit" name="update" class="btn btn-success btn-lg w-100">Save Changes</button>
                        </div>
                    </div>

                </form>

            </div>
        </div>

    <?php } ?>

</section>

<?php require "components/footer.php"; ?>
