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

$message = "";

// ---------- BLOCK / UNBLOCK (button in the table) ----------

if (isset($_POST["toggle-block"])) {
    $userId = $_POST["user_id"];
    $newStatus = $_POST["new_status"]; // 1 = block, 0 = unblock

    if ($userId == $_SESSION["adm"]) {
        // the admin must never lock themselves out
        $message = "<div class='alert alert-danger'>You can't block your own account.</div>";
    } elseif ($newStatus != "0" && $newStatus != "1") {
        $message = "<div class='alert alert-danger'>Something went wrong, please try again.</div>";
    } else {
        $sql = "UPDATE users SET is_blocked = ? WHERE id = ?";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $newStatus, $userId);

        if (mysqli_stmt_execute($stmt)) {
            $message = "<div class='alert alert-success'>The account status has been changed.</div>";
        }
    }
}

// ---------- ALL USERS ----------

$result = mysqli_query($connect, "SELECT * FROM users");
$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

mysqli_close($connect);

$pageTitle = "Manage Users";
$activeTab = "users";
require "components/header.php";
?>

<section class="container py-5">

    <h1 class="fw-bold">Admin Dashboard</h1>
    <p class="text-muted mb-4">View, create, edit and block user accounts.</p>

    <?php require "components/admin_nav.php"; ?>

    <?= $message ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="fs-5 mb-0"><?= count($rows) ?> users</p>
        <a href="admin_user_create.php" class="btn btn-success rounded-pill px-4">+ Create User</a>
    </div>

    <div class="table-responsive card border-0 shadow-sm rounded-4">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row) { ?>
                <tr>
                    <td><?= e($row["name"]) ?></td>
                    <td><?= e($row["email"]) ?></td>
                    <td><?= $row["role"] == "admin" ? "Admin" : "User" ?></td>
                    <td>
                        <?php if ($row["is_blocked"] == 1) { ?>
                            <span class="badge text-bg-danger">Blocked</span>
                        <?php } else { ?>
                            <span class="badge text-bg-success">Active</span>
                        <?php } ?>
                    </td>
                    <td><?= $row["created_at"] ?></td>
                    <td class="text-end text-nowrap">
                        <a href="admin_user_edit.php?id=<?= $row["id"] ?>" class="btn btn-sm btn-outline-success">Edit</a>

                        <?php if ($row["id"] != $_SESSION["adm"]) { ?>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="user_id" value="<?= $row["id"] ?>">
                                <?php if ($row["is_blocked"] == 1) { ?>
                                    <input type="hidden" name="new_status" value="0">
                                    <button type="submit" name="toggle-block" class="btn btn-sm btn-outline-secondary">Unblock</button>
                                <?php } else { ?>
                                    <input type="hidden" name="new_status" value="1">
                                    <button type="submit" name="toggle-block" class="btn btn-sm btn-outline-danger">Block</button>
                                <?php } ?>
                            </form>
                        <?php } else { ?>
                            <span class="small text-muted ms-1">(you)</span>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

</section>

<?php require "components/footer.php"; ?>
