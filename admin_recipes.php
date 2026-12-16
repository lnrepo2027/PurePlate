<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

// Only admins (Day 9 / Day 10)
if (!isset($_SESSION["user"]) && !isset($_SESSION["adm"])) {
    header("Location: login.php");
    exit;
}
if (isset($_SESSION["user"])) {
    header("Location: home.php");
    exit;
}

// All recipes with their category and the person who created them
$sql = "SELECT recipes.*, categories.name AS category, users.name AS author
        FROM recipes
        JOIN categories ON recipes.category_id = categories.id
        JOIN users ON recipes.user_id = users.id
        ORDER BY recipes.id DESC";
$result = mysqli_query($connect, $sql);
$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

mysqli_close($connect);

$pageTitle = "Manage Recipes";
$activeTab = "recipes";
require "components/header.php";
?>

<section class="container py-5">

    <h1 class="fw-bold">Admin Dashboard</h1>
    <p class="text-muted mb-4">Edit or delete any recipe.</p>

    <?php require "components/admin_nav.php"; ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="fs-5 mb-0"><?= count($rows) ?> recipes</p>
        <a href="create_recipe.php" class="btn btn-success rounded-pill px-4">+ Create Recipe</a>
    </div>

    <div class="table-responsive card border-0 shadow-sm rounded-4">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Picture</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Time</th>
                    <th>Created by</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row) { ?>
                <tr>
                    <td><img src="images/recipes/<?= e($row["image"]) ?>" class="rounded-2 object-fit-cover" width="64" height="48" alt=""></td>
                    <td><a href="recipe.php?id=<?= $row["id"] ?>" class="fw-bold text-decoration-none"><?= e($row["title"]) ?></a></td>
                    <td><?= $row["category"] ?></td>
                    <td><?= $row["cooking_time"] ?> min</td>
                    <td><?= e($row["author"]) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="edit_recipe.php?id=<?= $row["id"] ?>" class="btn btn-sm btn-outline-success">Edit</a>
                        <a href="delete_recipe.php?id=<?= $row["id"] ?>" class="btn btn-sm btn-outline-danger">Delete</a>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

</section>

<?php require "components/footer.php"; ?>
