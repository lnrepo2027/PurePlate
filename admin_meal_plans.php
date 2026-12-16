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

// All planned meals: who planned which recipe, for which day and meal
$sql = "SELECT meal_plans.*, users.name AS user_name, users.email, recipes.title
        FROM meal_plans
        JOIN users ON meal_plans.user_id = users.id
        JOIN recipes ON meal_plans.recipe_id = recipes.id
        ORDER BY meal_plans.meal_date DESC, users.name";
$result = mysqli_query($connect, $sql);
$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

mysqli_close($connect);

$pageTitle = "All Meal Plans";
$activeTab = "plans";
require "components/header.php";
?>

<section class="container py-5">

    <h1 class="fw-bold">Admin Dashboard</h1>
    <p class="text-muted mb-4">See what users are planning.</p>

    <?php require "components/admin_nav.php"; ?>

    <p class="fs-5 mb-3"><?= count($rows) ?> planned meals</p>

    <?php if (count($rows) == 0) { ?>

        <div class="alert alert-light border">No meals have been planned yet.</div>

    <?php } else { ?>

        <div class="table-responsive card border-0 shadow-sm rounded-4">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Meal</th>
                        <th>Recipe</th>
                        <th>User</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row) { ?>
                    <tr>
                        <td class="text-nowrap"><?= $row["meal_date"] ?></td>
                        <td><?= ucfirst($row["meal_type"]) ?></td>
                        <td><a href="recipe.php?id=<?= $row["recipe_id"] ?>" class="text-decoration-none"><?= e($row["title"]) ?></a></td>
                        <td><?= e($row["user_name"]) ?> <span class="text-muted small">(<?= e($row["email"]) ?>)</span></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>

    <?php } ?>

</section>

<?php require "components/footer.php"; ?>
