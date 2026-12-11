<?php
session_start();
require_once "components/db_connect.php";
require_once "components/functions.php";

requireAdmin();                                   // only admins

// Quick check that the admin can read users
$result = mysqli_query($connect, "SELECT id, name, email, role, is_blocked, created_at FROM users ORDER BY created_at DESC");
$users = mysqli_fetch_all($result, MYSQLI_ASSOC);

$pageTitle = "Admin Dashboard";
require "components/header.php";
?>
<div class="container py-5">
    <h1>Admin Dashboard</h1>
    <p class="text-muted">Welcome, <?= e($_SESSION["name"]) ?>. User management comes next.</p>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u["name"]) ?></td>
                    <td><?= e($u["email"]) ?></td>
                    <td><?= e($u["role"]) ?></td>
                    <td><?= $u["is_blocked"] ? '<span class="badge text-bg-danger">Blocked</span>' : '<span class="badge text-bg-success">Active</span>' ?></td>
                    <td><?= e(date("d.m.Y", strtotime($u["created_at"]))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require "components/footer.php"; ?>
