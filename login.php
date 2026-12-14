<?php
session_start(); // creates a session or resumes the current one

require_once "components/db_connect.php";
require_once "components/functions.php";

// Already logged in? (Day 9)
if (isset($_SESSION["user"])) {
    header("Location: home.php");
    exit;
}
if (isset($_SESSION["adm"])) {
    header("Location: dashboard.php");
    exit;
}

$error = false; // by default there is no error
$email = "";
$emailError = $passError = "";
$message = "";

if (isset($_POST["login"])) {

    $email = cleanInputs($_POST["email"]);
    $password = trim($_POST["password"]); // only trim the password

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = true;
        $emailError = "Please enter a valid email address.";
    }

    if (empty($password)) {
        $error = true;
        $passError = "Password can't be empty!";
    }

    if (!$error) {
        $password = hash("sha256", $password);

        // Prepared statement (Day 11)
        $sql = "SELECT * FROM users WHERE email = ? AND password_hash = ?";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $email, $password);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);

        if (mysqli_num_rows($result) == 1) {

            if ($row["is_blocked"] == 1) {
                // US02: blocked users cannot log in
                $message = "<div class='alert alert-danger'>Your account has been blocked. Please contact the PurePlate team.</div>";
            } else {
                $_SESSION["name"] = $row["name"];

                if ($row["role"] == "admin") {
                    $_SESSION["adm"] = $row["id"]; // session for the admin
                    header("Location: dashboard.php");
                } else {
                    $_SESSION["user"] = $row["id"]; // session for the user
                    header("Location: home.php");
                }
                exit;
            }
        } else {
            $message = "<div class='alert alert-danger'>Wrong email or password.</div>";
        }
    }
}

$pageTitle = "Login";
require "components/header.php";
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card auth-card shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 mb-1">Welcome back</h1>
                    <p class="text-muted mb-4">Log in to plan your week.</p>

                    <?= $message ?>

                    <form method="post" autocomplete="off">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" value="<?= $email ?>"
                                   class="form-control" required>
                            <span class="text-danger"><?= $emailError ?></span>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password" class="form-control" required>
                            <span class="text-danger"><?= $passError ?></span>
                        </div>
                        <button type="submit" name="login" class="btn btn-success w-100">Log in</button>
                    </form>

                    <p class="text-center mt-4 mb-0">No account yet? <a href="register.php">Sign up</a></p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require "components/footer.php"; ?>
