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

$sql = "SELECT * FROM users";
$result = mysqli_query($connect, $sql);
$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

$pageTitle = "Admin Dashboard";
require "components/header.php";
?>
<div class="container py-5">
    <h1>Admin Dashboard</h1>
    <p class="text-muted">Welcome, <?= e($_SESSION["name"]) ?>. User management comes next.</p>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row) { ?>
                <tr>
                    <td><?= e($row["name"]) ?></td>
                    <td><?= e($row["email"]) ?></td>
                    <td><?= e($row["role"]) ?></td>
                    <td>
                        <?php if ($row["is_blocked"] == 1) { ?>
                            <span class="badge text-bg-danger">Blocked</span>
                        <?php } else { ?>
                            <span class="badge text-bg-success">Active</span>
                        <?php } ?>
                    </td>
                    <td><?= $row["created_at"] ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php
mysqli_close($connect);
require "components/footer.php";
?>
