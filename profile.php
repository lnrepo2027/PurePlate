<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

// US12 Edit profile
requireLogin();

// Day 9: the id comes from the SESSION, never from the URL (no IDOR security hole)
if (isset($_SESSION["user"])) {
    $id = $_SESSION["user"]; // a regular user can only ever edit their own profile
} elseif (isset($_SESSION["adm"])) {
    $id = $_SESSION["adm"]; // an admin edits their own profile the same way
}

// ---------- 1. GET THE LOGGED-IN USER ----------

$sql = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($connect, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

$error = false;
$name = $row["name"];
$email = $row["email"];
$nameError = $emailError = "";
$message = "";

// ---------- 2. SAVE THE CHANGES ----------

if (isset($_POST["update"])) {

    $name = cleanInputs($_POST["name"]);
    $email = cleanInputs($_POST["email"]);

    // Name (same rules as on the register page)
    if (empty($name)) {
        $error = true;
        $nameError = "Please, enter your name.";
    } elseif (strlen($name) < 2) {
        $error = true;
        $nameError = "Name must have at least 2 characters.";
    } elseif (!preg_match("/^[a-zA-Z\s]+$/", $name)) {
        $error = true;
        $nameError = "Name must contain only letters and spaces.";
    }

    // Email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = true;
        $emailError = "Please enter a valid email address.";
    } else {
        // Is this email already used by ANOTHER user?
        $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "si", $email, $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) != 0) {
            $error = true;
            $emailError = "This email is already used by another account.";
        }
    }

    if (!$error) {
        $sql = "UPDATE users SET name = ?, email = ? WHERE id = ?";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "ssi", $name, $email, $id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION["name"] = $name; // so the new name shows everywhere right away
            $message = "<div class='alert alert-success'>Your profile has been updated.</div>";
        } else {
            $message = "<div class='alert alert-danger'>Something went wrong, please try again.</div>";
        }
    }
}

// ---------- 3. HOW MANY RECIPES AND MEALS DOES THIS USER HAVE? ----------

$result = mysqli_query($connect, "SELECT * FROM recipes WHERE user_id = $id");
$myRecipes = mysqli_fetch_all($result, MYSQLI_ASSOC);

$result = mysqli_query($connect, "SELECT * FROM meal_plans WHERE user_id = $id");
$mealCount = mysqli_num_rows($result);

mysqli_close($connect);

$pageTitle = "My Profile";
require "components/header.php";
?>

<section class="container py-5" style="max-width: 820px;">

    <div class="text-center mb-4">
        <h1 class="fw-bold">My Profile</h1>
        <p class="lead text-muted">Keep your account details up to date.</p>
    </div>

    <div class="row g-4">

        <!-- EDIT FORM -->
        <div class="col-md-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">

                    <?= $message ?>

                    <form method="post" autocomplete="off">
                        <div class="mb-3">
                            <label for="name" class="form-label fw-bold">Name</label>
                            <input type="text" id="name" name="name" value="<?= $name ?>"
                                   class="form-control" required minlength="2" maxlength="100">
                            <span class="text-danger"><?= $nameError ?></span>
                        </div>

                        <div class="mb-4">
                            <label for="email" class="form-label fw-bold">Email</label>
                            <input type="email" id="email" name="email" value="<?= $email ?>"
                                   class="form-control" required maxlength="255">
                            <span class="text-danger"><?= $emailError ?></span>
                        </div>

                        <button type="submit" name="update" class="btn btn-success w-100">Save Changes</button>
                    </form>

                </div>
            </div>
        </div>

        <!-- ACCOUNT OVERVIEW -->
        <div class="col-md-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <p class="text-muted mb-1">Member since</p>
                    <p class="fw-bold"><?= $row["created_at"] ?></p>

                    <p class="text-muted mb-1">Account type</p>
                    <p class="fw-bold"><?= $row["role"] == "admin" ? "Admin" : "User" ?></p>

                    <p class="text-muted mb-1">My recipes</p>
                    <p class="fw-bold"><?= count($myRecipes) ?></p>

                    <?php if (isset($_SESSION["user"])) { ?>
                        <p class="text-muted mb-1">Planned meals</p>
                        <p class="fw-bold mb-0"><?= $mealCount ?></p>
                    <?php } ?>
                </div>
            </div>
        </div>

    </div>

    <!-- MY RECIPES -->
    <h2 class="h4 fw-bold mt-5 mb-3">My Recipes</h2>

    <?php if (count($myRecipes) == 0) { ?>
        <div class="alert alert-light border">
            You haven't created a recipe yet. <a href="create_recipe.php">Create your first recipe</a>
        </div>
    <?php } else { ?>
        <div class="list-group shadow-sm rounded-4">
            <?php foreach ($myRecipes as $recipe) { ?>
                <div class="list-group-item d-flex flex-wrap align-items-center gap-2 py-3">
                    <a href="recipe.php?id=<?= $recipe["id"] ?>" class="me-auto fw-bold text-decoration-none">
                        <?= e($recipe["title"]) ?>
                    </a>
                    <a href="edit_recipe.php?id=<?= $recipe["id"] ?>" class="btn btn-sm btn-outline-success">Edit</a>
                    <a href="delete_recipe.php?id=<?= $recipe["id"] ?>" class="btn btn-sm btn-outline-danger">Delete</a>
                </div>
            <?php } ?>
        </div>
    <?php } ?>

</section>

<?php require "components/footer.php"; ?>
