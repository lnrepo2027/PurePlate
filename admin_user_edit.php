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

// ---------- 1. FIND THE USER (Day 7: id from the URL - this page is admin only) ----------

$row = null;

if (isset($_GET["id"])) {
    $id = $_GET["id"];

    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
    }
}

$error = false;
$nameError = $emailError = $passError = $roleError = "";
$message = "";

if ($row) {

    $isMe = false;
    if ($row["id"] == $_SESSION["adm"]) {
        $isMe = true; // the admin is editing their own account
    }

    $name = $row["name"];
    $email = $row["email"];
    $role = $row["role"];
    $isBlocked = $row["is_blocked"];

    // ---------- 2. SAVE THE CHANGES ----------

    if (isset($_POST["update"])) {

        $name = cleanInputs($_POST["name"]);
        $email = cleanInputs($_POST["email"]);
        $password = trim($_POST["password"]); // empty = keep the old password
        $role = $_POST["role"];
        $isBlocked = 0;
        if (isset($_POST["is_blocked"])) {
            $isBlocked = 1;
        }

        // An admin can't lock themselves out
        if ($isMe) {
            $role = "admin";
            $isBlocked = 0;
        }

        if (empty($name)) {
            $error = true;
            $nameError = "Please, enter a name.";
        } elseif (strlen($name) < 2) {
            $error = true;
            $nameError = "Name must have at least 2 characters.";
        } elseif (!preg_match("/^[a-zA-Z\s]+$/", $name)) {
            $error = true;
            $nameError = "Name must contain only letters and spaces.";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = true;
            $emailError = "Please enter a valid email address.";
        } else {
            // used by ANOTHER account?
            $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
            $stmt = mysqli_prepare($connect, $sql);
            mysqli_stmt_bind_param($stmt, "si", $email, $row["id"]);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) != 0) {
                $error = true;
                $emailError = "This email is already used by another account.";
            }
        }

        if (!empty($password)) {
            if (strlen($password) < 8) {
                $error = true;
                $passError = "Password must have at least 8 characters.";
            } elseif (!preg_match("/[a-zA-Z]/", $password) || !preg_match("/[0-9]/", $password)) {
                $error = true;
                $passError = "Password needs at least one letter and one number.";
            }
        }

        if ($role != "user" && $role != "admin") {
            $error = true;
            $roleError = "Please choose a role.";
        }

        if (!$error) {
            if (!empty($password)) {
                $password = hash("sha256", $password);
                $sql = "UPDATE users SET name = ?, email = ?, role = ?, is_blocked = ?, password_hash = ? WHERE id = ?";
                $stmt = mysqli_prepare($connect, $sql);
                mysqli_stmt_bind_param($stmt, "sssisi", $name, $email, $role, $isBlocked, $password, $row["id"]);
            } else {
                $sql = "UPDATE users SET name = ?, email = ?, role = ?, is_blocked = ? WHERE id = ?";
                $stmt = mysqli_prepare($connect, $sql);
                mysqli_stmt_bind_param($stmt, "sssii", $name, $email, $role, $isBlocked, $row["id"]);
            }

            if (mysqli_stmt_execute($stmt)) {
                if ($isMe) {
                    $_SESSION["name"] = $name;
                }
                $message = "<div class='alert alert-success'>The account has been updated.</div>";
                header("refresh: 2; url=admin_users.php");
            } else {
                $message = "<div class='alert alert-danger'>Something went wrong, please try again.</div>";
            }
        }
    }
}

mysqli_close($connect);

$pageTitle = "Edit User";
$activeTab = "users";
require "components/header.php";
?>

<section class="container py-5" style="max-width: 720px;">

    <a href="admin_users.php" class="btn btn-outline-success mb-4">&larr; Back to Users</a>

    <?php if (!$row) { ?>

        <div class="alert alert-danger">This user doesn't exist.</div>

    <?php } else { ?>

        <h1 class="fw-bold mb-4">Edit User</h1>

        <?= $message ?>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">

                <form method="post" autocomplete="off">
                    <div class="mb-3">
                        <label for="name" class="form-label fw-bold">Name</label>
                        <input type="text" id="name" name="name" value="<?= $name ?>" class="form-control" required minlength="2" maxlength="100">
                        <span class="text-danger"><?= $nameError ?></span>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-bold">Email</label>
                        <input type="email" id="email" name="email" value="<?= $email ?>" class="form-control" required maxlength="255">
                        <span class="text-danger"><?= $emailError ?></span>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-bold">New password (optional)</label>
                        <input type="password" id="password" name="password" class="form-control" minlength="8">
                        <div class="form-text">Leave empty to keep the current password.</div>
                        <span class="text-danger"><?= $passError ?></span>
                    </div>

                    <?php if ($isMe) { ?>

                        <!-- the admin can't change their own role or block themselves -->
                        <input type="hidden" name="role" value="admin">
                        <p class="text-muted small mb-4">This is your own account, so it stays an active admin.</p>

                    <?php } else { ?>

                        <div class="mb-3">
                            <label for="role" class="form-label fw-bold">Role</label>
                            <select id="role" name="role" class="form-select">
                                <option value="user" <?= $role == "user" ? "selected" : "" ?>>User</option>
                                <option value="admin" <?= $role == "admin" ? "selected" : "" ?>>Admin</option>
                            </select>
                            <span class="text-danger"><?= $roleError ?></span>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="is_blocked" id="is_blocked" <?= $isBlocked == 1 ? "checked" : "" ?>>
                            <label class="form-check-label" for="is_blocked">Blocked (this person can't log in)</label>
                        </div>

                    <?php } ?>

                    <button type="submit" name="update" class="btn btn-success btn-lg w-100">Save Changes</button>
                </form>

            </div>
        </div>

    <?php } ?>

</section>

<?php require "components/footer.php"; ?>
