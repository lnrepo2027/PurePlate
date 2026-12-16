<?php
// Tabs at the top of every admin page.
// Set $activeTab before including this file.
?>
<ul class="nav nav-pills admin-tabs flex-wrap gap-2 mb-4">
    <li class="nav-item">
        <a class="nav-link <?= $activeTab == "dashboard" ? "active" : "" ?>" href="dashboard.php">Overview</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $activeTab == "users" ? "active" : "" ?>" href="admin_users.php">Users</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $activeTab == "recipes" ? "active" : "" ?>" href="admin_recipes.php">Recipes</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $activeTab == "plans" ? "active" : "" ?>" href="admin_meal_plans.php">Meal Plans</a>
    </li>
</ul>
