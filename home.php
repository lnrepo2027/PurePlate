
<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

requireLogin();

if (isset($_SESSION["adm"])) {
    header("Location: dashboard.php");
    exit;
}

$connect = $connect ?? $conn ?? null;

$userId = $_SESSION["user_id"] ?? $_SESSION["user"] ?? null;

if (is_bool($userId) || !filter_var($userId, FILTER_VALIDATE_INT)
    || $userId <= 0) {
    exit("Invalid user session.");
}

$userId = (int)$userId;

$pageTitle = "My Weekly Meal Planner";

$week = (int)($_GET["week"] ?? 0);

if ($week < -520 || $week > 520) {
    $week = 0;
}

$monday = strtotime("monday this week");
$monday = strtotime("$week weeks", $monday);

$sunday = strtotime("+6 days", $monday);

$today = date("Y-m-d");

$startDate = date("Y-m-d", $monday);
$endDate = date("Y-m-d", $sunday);

$days = [
    "Monday",
    "Tuesday",
    "Wednesday",
    "Thursday",
    "Friday",
    "Saturday",
    "Sunday"
];

$meals = [
    "Breakfast" => "🥑",
    "Lunch" => "🥗",
    "Dinner" => "🍲",
    "Dessert" => "🍰"
];

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";


// REMOVE MEAL

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!is_string($token)
        || !hash_equals($_SESSION["csrf_token"], $token)) {
        exit("Invalid request.");
    }

    $planId = filter_var(
        $_POST["plan_id"] ?? 0,
        FILTER_VALIDATE_INT
    );

    if ($planId && $planId > 0) {

        $sql = "DELETE FROM meal_plans
                WHERE id = ? AND user_id = ?";

        $stmt = mysqli_prepare($connect, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $planId,
            $userId
        );

        if (mysqli_stmt_execute($stmt)) {

            header("Location: home.php?week=" . $week);
            exit;

        } else {

            $error = "The meal could not be removed.";

        }

    }

}


// GET SAVED MEALS

$sql = "SELECT
            meal_plans.id AS plan_id,
            meal_plans.meal_date,
            meal_plans.meal_type,
            recipes.title,
            recipes.image,
            recipes.cooking_time
        FROM meal_plans
        JOIN recipes
            ON meal_plans.recipe_id = recipes.id
        WHERE meal_plans.user_id = ?
        AND meal_plans.meal_date BETWEEN ? AND ?";

$stmt = mysqli_prepare($connect, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "iss",
    $userId,
    $startDate,
    $endDate
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$plannedMeals = [];

while ($row = mysqli_fetch_assoc($result)) {

    $plannedMeals[$row["meal_date"]][$row["meal_type"]] = $row;

}

require "components/header.php";
?>

<section class="container py-5">

    <!-- WELCOME -->

    <div class="mb-4">

        <p class="text-muted mb-2">

            Hello, <?= e($_SESSION["name"] ?? "") ?> 🌱

        </p>

        <h1 class="fw-bold">
            My Weekly Meal Planner
        </h1>

        <p class="lead text-muted">
            Plan your meals and enjoy a delicious plant-based week.
        </p>

    </div>


    <?php if ($error != "") { ?>

        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>

    <?php } ?>


    <!-- WEEK NAVIGATION -->

    <div class="card border-0 shadow-sm rounded-4 mb-4">

        <div class="card-body p-4">

            <div class="row align-items-center text-center g-3">

                <div class="col-md-3">

                    <a href="home.php?week=<?= $week - 1 ?>"
                       class="btn btn-outline-success rounded-pill w-100">

                        &larr; Previous week

                    </a>

                </div>

                <div class="col-md-6">

                    <h5 class="fw-bold mb-2">

                        <?= date("M j, Y", $monday) ?>

                        -

                        <?= date("M j, Y", $sunday) ?>

                    </h5>

                    <a href="home.php"
                       class="btn btn-sm btn-outline-success rounded-pill">

                        Current Week

                    </a>

                </div>

                <div class="col-md-3">

                    <a href="home.php?week=<?= $week + 1 ?>"
                       class="btn btn-outline-success rounded-pill w-100">

                        Next week &rarr;

                    </a>

                </div>

            </div>

        </div>

    </div>


    <!-- WEEKLY MEAL PLANNER -->

    <div class="card border-0 shadow-sm rounded-4">

        <div class="card-body p-3">

            <div class="table-responsive">

                <table class="table text-center align-middle mb-0"
                       style="table-layout: fixed; min-width: 1000px;">

                    <thead>

                        <tr>

                            <th class="p-3">
                                Meal
                            </th>

                            <?php foreach ($days as $index => $day) { ?>

                                <?php

                                $dayDate = date(
                                    "Y-m-d",
                                    strtotime("+$index days", $monday)
                                );

                                ?>

                                <th class="p-2">

                                    <div class="rounded-3 p-3 <?= $dayDate == $today
                                        ? "border border-success"
                                        : "bg-light" ?>">

                                        <?= $day ?>

                                        <div class="small text-muted fw-normal">

                                            <?= date("d M", strtotime("+$index days", $monday)) ?>

                                        </div>

                                        <?php if ($dayDate == $today) { ?>

                                            <span class="badge rounded-pill border text-dark mt-2">
                                                Today
                                            </span>

                                        <?php } ?>

                                    </div>

                                </th>

                            <?php } ?>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($meals as $meal => $icon) { ?>

                            <tr>

                                <th class="p-3">

                                    <div class="fs-3 mb-2">

                                        <?= $icon ?>

                                    </div>

                                    <?= $meal ?>

                                </th>

                                <?php foreach ($days as $index => $day) { ?>

                                    <?php

                                    $mealDate = date(
                                        "Y-m-d",
                                        strtotime("+$index days", $monday)
                                    );

                                    $mealType = strtolower($meal);

                                    $savedMeal = $plannedMeals[$mealDate][$mealType] ?? null;

                                    $chooseLink = "choose_meal.php?date="
                                        . urlencode($mealDate)
                                        . "&meal=" . urlencode($meal)
                                        . "&week=" . $week;

                                    ?>

                                    <td class="p-2">

                                        <?php if ($savedMeal) { ?>


                                            <!-- SAVED RECIPE -->

                                            <div class="card border-0 bg-light rounded-3 overflow-hidden">

                                                <?php if (!empty($savedMeal["image"])) { ?>

                                                    <div class="ratio ratio-4x3">

                                                        <img src="images/recipes/<?= e(basename($savedMeal["image"])) ?>"
                                                             class="card-img-top object-fit-cover"
                                                             alt="<?= e($savedMeal["title"]) ?>">

                                                    </div>

                                                <?php } ?>

                                                <div class="card-body p-2">

                                                    <p class="small fw-bold mb-2">

                                                        <?= e($savedMeal["title"]) ?>

                                                    </p>

                                                    <p class="small text-muted mb-2">

                                                        <?= (int)$savedMeal["cooking_time"] ?> min

                                                    </p>


                                                    <!-- EDIT BUTTON -->

                                                    <a href="<?= e($chooseLink) ?>"
                                                       class="btn btn-sm btn-outline-success w-100 mb-2">

                                                        Edit

                                                    </a>


                                                    <!-- REMOVE BUTTON -->

                                                    <form method="POST">

                                                        <input type="hidden"
                                                               name="csrf_token"
                                                               value="<?= e($_SESSION["csrf_token"]) ?>">

                                                        <input type="hidden"
                                                               name="plan_id"
                                                               value="<?= (int)$savedMeal["plan_id"] ?>">

                                                        <button type="submit"
                                                                class="btn btn-sm btn-outline-danger w-100">

                                                            Remove

                                                        </button>

                                                    </form>

                                                </div>

                                            </div>

                                        <?php } else { ?>


                                            <!-- EMPTY MEAL SLOT -->

                                            <a href="<?= e($chooseLink) ?>"
                                               class="btn btn-outline-success rounded-3 w-100 py-4">

                                                <span class="fs-3">+</span>

                                                <br>

                                                <span class="small">

                                                    Add Meal

                                                </span>

                                            </a>

                                        <?php } ?>

                                    </td>

                                <?php } ?>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


    <!-- INFORMATION -->

    <div class="card bg-light border-0 rounded-4 mt-4">

        <div class="card-body text-center p-4">

            <div class="display-6 mb-3">🌱</div>

            <h4 class="fw-bold">
                Your week, your meals.
            </h4>

            <p class="text-muted mb-0">

                Choose your favorite recipes and build
                your personal weekly menu.

            </p>

        </div>

    </div>


    <!-- BACK TO RECIPES -->

    <div class="text-center mt-4">

        <a href="recipes.php"
           class="btn btn-success rounded-pill px-4 py-2">

            Explore Recipes

        </a>

    </div>

</section>

<?php require "components/footer.php"; ?>
