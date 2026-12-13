
<?php
session_start();
require_once "components/functions.php";

$pageTitle = "Plan fresh. Eat green.";

$categories = [
    ["name" => "Breakfast", "image" => "avocado_toast.jpg"],
    ["name" => "Salads", "image" => "quinoa_salad.jpg"],
    ["name" => "Soups", "image" => "pumpkin_soup.jpg"],
    ["name" => "Main Dishes", "image" => "chickpea_curry.jpg"],
    ["name" => "Snacks", "image" => "homemade_hummus.jpg"],
    ["name" => "Desserts", "image" => "chocolate_mousse.jpg"]
];

$days = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

$meals = ["Breakfast", "Lunch", "Dinner", "Dessert"];

$plannerLink = isLoggedIn() ? "home.php" : "register.php";

require "components/header.php";
?>

<!-- HERO SECTION -->

<section class="container py-5">

    <div class="row align-items-center g-4">

        <div class="col-lg-6">

            <span class="badge rounded-pill text-bg-light border mb-3">
                100% Plant Based
            </span>

            <h1 class="display-4 fw-bold mb-3">
                Plan fresh.<br>
                Eat green.
            </h1>

            <p class="lead text-muted mb-4">
                Discover delicious vegan recipes
                and plan your meals with ease.
            </p>

            <a href="recipes.php"
               class="btn btn-success btn-lg me-2 mb-2">
                Explore Recipes
            </a>

            <a href="<?= $plannerLink ?>"
               class="btn btn-outline-success btn-lg mb-2">
                Plan Your Week
            </a>

        </div>

        <div class="col-lg-6">

            <div class="ratio ratio-4x3">

                <img src="images/recipes/chickpea_avocado_salad.jpg"
                     class="object-fit-cover rounded-4 shadow-sm"
                     alt="Chickpea avocado salad">

            </div>

        </div>

    </div>

</section>


<!-- RECIPE CATEGORIES -->

<section class="container py-5">

    <h2 class="text-center fw-bold">
        Explore Our Recipe Categories
    </h2>

    <p class="text-center text-muted mb-5">
        Find inspiration for every meal.
    </p>

    <div class="row g-4">

        <?php foreach ($categories as $category) { ?>

            <div class="col-12 col-sm-6 col-md-4">

                <a href="recipes.php?category=<?= urlencode($category["name"]) ?>"
                   class="text-decoration-none text-dark">

                    <div class="card h-100 rounded-4 overflow-hidden shadow-sm border-0">

                        <div class="ratio ratio-4x3">

                            <img src="images/recipes/<?= e($category["image"]) ?>"
                                 class="card-img-top object-fit-cover"
                                 alt="<?= e($category["name"]) ?>">

                        </div>

                        <div class="card-body text-center py-4">

                            <h5 class="card-title fw-semibold mb-0">
                                <?= e($category["name"]) ?>
                            </h5>

                        </div>

                    </div>

                </a>

            </div>

        <?php } ?>

    </div>

</section>


<!-- RECIPE SEARCH -->

<section class="bg-light py-5">

    <div class="container text-center">

        <h2 class="fw-bold">
            Find Your Perfect Recipe
        </h2>

        <p class="text-muted mb-4">
            Discover vegan recipes that fit your lifestyle.
        </p>

        <form action="recipes.php" method="GET">

            <div class="row justify-content-center g-2">

                <div class="col-md-7">

                    <input type="search"
                           name="search"
                           class="form-control form-control-lg rounded-pill"
                           placeholder="Search vegan recipes...">

                </div>

                <div class="col-auto">

                    <button type="submit"
                            class="btn btn-success btn-lg rounded-pill px-4">
                        Search
                    </button>

                </div>

            </div>

            <p class="mt-4 mb-3 fw-semibold">
                Filter by dietary preferences
            </p>

            <button type="submit"
                    name="dietary"
                    value="Gluten-free"
                    class="btn btn-outline-success rounded-pill px-4 m-1">
                Gluten-free
            </button>

            <button type="submit"
                    name="dietary"
                    value="High-protein"
                    class="btn btn-outline-success rounded-pill px-4 m-1">
                High-protein
            </button>

            <button type="submit"
                    name="dietary"
                    value="Sugar-free"
                    class="btn btn-outline-success rounded-pill px-4 m-1">
                Sugar-free
            </button>

        </form>

    </div>

</section>


<!-- HOW IT WORKS -->

<section class="container py-5">

    <h2 class="text-center fw-bold">
        How It Works
    </h2>

    <p class="text-center text-muted mb-5">
        Your weekly meals in three simple steps.
    </p>

    <div class="row g-4">

        <div class="col-md-4">

            <div class="card text-center h-100 rounded-4 shadow-sm border-0">

                <div class="card-body p-4">

                    <div class="display-5 mb-3">🥗</div>

                    <h5 class="fw-bold">
                        1. Discover Recipes
                    </h5>

                    <p class="text-muted mb-0">
                        Explore delicious plant-based recipes.
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card text-center h-100 rounded-4 shadow-sm border-0">

                <div class="card-body p-4">

                    <div class="display-5 mb-3">📅</div>

                    <h5 class="fw-bold">
                        2. Plan Your Week
                    </h5>

                    <p class="text-muted mb-0">
                        Pick the recipes you want to cook.
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card text-center h-100 rounded-4 shadow-sm border-0">

                <div class="card-body p-4">

                    <div class="display-5 mb-3">🍲</div>

                    <h5 class="fw-bold">
                        3. Cook & Enjoy
                    </h5>

                    <p class="text-muted mb-0">
                        Enjoy your delicious vegan meals.
                    </p>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- WEEKLY MEAL PLANNER PREVIEW -->

<section class="bg-light py-5">

    <div class="container">

        <h2 class="text-center fw-bold">
            Plan Your Week with PurePlate
        </h2>

        <p class="text-center text-muted mb-5">
            Organize your meals and make plant-based eating easier.
        </p>

        <div class="card border-0 shadow-sm rounded-4">

            <div class="card-body p-3 p-md-4">

                <div class="table-responsive">

                    <table class="table table-bordered text-center align-middle mb-0">

                        <thead class="table-light">

                            <tr>

                                <th>Meal</th>

                                <?php foreach ($days as $day) { ?>

                                    <th class="py-3">
                                        <?= $day ?>
                                    </th>

                                <?php } ?>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($meals as $meal) { ?>

                                <tr>

                                    <th class="table-light py-3">
                                        <?= $meal ?>
                                    </th>

                                    <?php foreach ($days as $day) { ?>

                                        <td class="py-3">

                                            <a href="<?= $plannerLink ?>"
                                               class="btn btn-sm btn-outline-success rounded-circle">
                                                +
                                            </a>

                                        </td>

                                    <?php } ?>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

        <div class="text-center mt-4">

            <a href="<?= $plannerLink ?>"
               class="btn btn-success btn-lg px-4">
                Start Planning
            </a>

        </div>

    </div>

</section>

<?php require "components/footer.php"; ?>
