<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

// US08 Delete own recipes (admins can delete every recipe)
requireLogin();

if (isset($_SESSION["user"])) {
    $userId = $_SESSION["user"];
    $isAdmin = false;
} else {
    $userId = $_SESSION["adm"];
    $isAdmin = true;
}

// ---------- 1. FIND THE RECIPE WE WANT TO DELETE (Day 7) ----------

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

        // Only the owner or an admin may delete (Day 9)
        if ($row["user_id"] == $userId || $isAdmin) {
            $allowed = true;
        }
    }
}

// ---------- 2. DELETE AFTER THE USER CONFIRMED ----------

if ($allowed && isset($_POST["delete"])) {

    // Delete the picture, unless it's the default one (Day 7)
    if ($row["image"] != "default.jpg") {
        unlink("images/recipes/{$row['image']}");
    }

    // Delete the record. Its dietary types and planned meals are deleted
    // automatically by the database (ON DELETE CASCADE).
    $sql = "DELETE FROM recipes WHERE id = ?";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "i", $row["id"]);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: recipes.php");
        exit;
    }
}

mysqli_close($connect);

$pageTitle = "Delete Recipe";
require "components/header.php";
?>

<section class="container py-5" style="max-width: 640px;">

    <?php if (!$allowed) { ?>

        <a href="recipes.php" class="btn btn-outline-success mb-4">&larr; Back to Recipes</a>
        <div class="alert alert-danger">This recipe doesn't exist, or you are not allowed to delete it.</div>

    <?php } else { ?>

        <!-- CONFIRMATION (US08) -->
        <div class="card border-0 shadow-sm rounded-4 text-center">
            <div class="card-body p-4 p-md-5">

                <img src="images/recipes/<?= e($row["image"]) ?>" class="img-fluid rounded-3 mb-4"
                     style="max-height: 220px;" alt="<?= e($row["title"]) ?>">

                <h1 class="h3 fw-bold mb-2">Delete this recipe?</h1>
                <p class="fs-5 mb-1"><?= e($row["title"]) ?></p>
                <p class="text-muted mb-4">This can't be undone. The recipe will also be removed from all meal planners.</p>

                <form method="post">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <a href="recipe.php?id=<?= $row["id"] ?>" class="btn btn-outline-secondary btn-lg w-100">No, keep it</a>
                        </div>
                        <div class="col-sm-6">
                            <button type="submit" name="delete" class="btn btn-danger btn-lg w-100">Yes, delete</button>
                        </div>
                    </div>
                </form>

            </div>
        </div>

    <?php } ?>

</section>

<?php require "components/footer.php"; ?>
