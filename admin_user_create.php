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

$error = false;
$name = $email = "";
$role = "user";
$nameError = $emailError = $passError = $roleError = "";
$message = "";

if (isset($_POST["create"])) {

    $name = cleanInputs($_POST["name"]);
    $email = cleanInputs($_POST["email"]);
    $password = trim($_POST["password"]); // only trim the password
    $role = $_POST["role"];

    // Name (same rules as the register page)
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

    // Email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = true;
        $emailError = "Please enter a valid email address.";
    } else {
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) != 0) {
            $error = true;
            $emailError = "This email is already registered.";
        }
    }

    // Password
    if (strlen($password) < 8) {
        $error = true;
        $passError = "Password must have at least 8 characters.";
    } elseif (!preg_match("/[a-zA-Z]/", $password) || !preg_match("/[0-9]/", $password)) {
        $error = true;
        $passError = "Password needs at least one letter and one number.";
    }

    // Role
    if ($role != "user" && $role != "admin") {
        $error = true;
        $roleError = "Please choose a role.";
    }

    if (!$error) {
        $password = hash("sha256", $password);

        $sql = "INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $password, $role);

        if (mysqli_stmt_execute($stmt)) {
            $message = "<div class='alert alert-success'>The account has been created.</div>";
            header("refresh: 2; url=admin_users.php");
            $name = $email = "";
            $role = "user";
        } else {
            $message = "<div class='alert alert-danger'>Something went wrong, please try again.</div>";
        }
    }
}

mysqli_close($connect);

$pageTitle = "Create User";
$activeTab = "users";
require "components/header.php";
?>

<section class="container py-5" style="max-width: 720px;">

    <a href="admin_users.php" class="btn btn-outline-success mb-4">&larr; Back to Users</a>

    <h1 class="fw-bold mb-4">Create User</h1>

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
                    <label for="password" class="form-label fw-bold">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required minlength="8">
                    <div class="form-text">At least 8 characters, with a letter and a number.</div>
                    <span class="text-danger"><?= $passError ?></span>
                </div>

                <div class="mb-4">
                    <label for="role" class="form-label fw-bold">Role</label>
                    <select id="role" name="role" class="form-select">
                        <option value="user" <?= $role == "user" ? "selected" : "" ?>>User</option>
                        <option value="admin" <?= $role == "admin" ? "selected" : "" ?>>Admin</option>
                    </select>
                    <span class="text-danger"><?= $roleError ?></span>
                </div>

                <button type="submit" name="create" class="btn btn-success btn-lg w-100">Create User</button>
            </form>

        </div>
    </div>

</section>

<?php require "components/footer.php"; ?>
