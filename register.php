<?php
session_start();
require_once "components/db_connect.php";
require_once "components/functions.php";

// Logged-in people don't need to register again
if (isset($_SESSION["user"])) { header("Location: home.php"); exit; }
if (isset($_SESSION["adm"]))  { header("Location: dashboard.php"); exit; }

$errors = [];
$name = $email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. Read the form
    $name     = cleanInput($_POST["name"] ?? "");
    $email    = strtolower(cleanInput($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";          // never strip/trim a password
    $confirm  = $_POST["confirm_password"] ?? "";

    // 2. Server-side validation (US01)
    if ($name === "") {
        $errors["name"] = "Please enter your name.";
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors["name"] = "Name must be between 2 and 100 characters.";
    } elseif (!preg_match("/^[\p{L}\s'-]+$/u", $name)) {
        $errors["name"] = "Name can only contain letters, spaces, - and '.";
    }

    if ($email === "") {
        $errors["email"] = "Please enter your email.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors["email"] = "Please enter a valid email address.";
    } else {
        // Email must be unique (prepared statement = safe from SQL injection)
        $stmt = mysqli_prepare($connect, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors["email"] = "This email is already registered.";
        }
        mysqli_stmt_close($stmt);
    }

    if (strlen($password) < 8) {
        $errors["password"] = "Password must be at least 8 characters.";
    } elseif (!preg_match("/[A-Za-z]/", $password) || !preg_match("/\d/", $password)) {
        $errors["password"] = "Password needs at least one letter and one number.";
    }

    if ($confirm !== $password) {
        $errors["confirm_password"] = "Passwords do not match.";
    }

    // 3. Save the user
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);   // secure, salted hash

        $stmt = mysqli_prepare($connect, "INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hash);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION["flash"] = "Your account was created. Please log in.";
            header("Location: login.php");
            exit;
        }
        $errors["general"] = "Something went wrong. Please try again.";
    }
}

$pageTitle = "Sign Up";
require "components/header.php";
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card auth-card shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 mb-1">Create your account</h1>
                    <p class="text-muted mb-4">Plan fresh. Eat green.</p>

                    <?php if (isset($errors["general"])): ?>
                        <div class="alert alert-danger"><?= e($errors["general"]) ?></div>
                    <?php endif; ?>

                    <form method="post" action="register.php" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" id="name" name="name" value="<?= e($name) ?>"
                                   class="form-control <?= isset($errors["name"]) ? "is-invalid" : "" ?>"
                                   required minlength="2" maxlength="100">
                            <div class="invalid-feedback"><?= e($errors["name"] ?? "Please enter your name (2–100 characters).") ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" value="<?= e($email) ?>"
                                   class="form-control <?= isset($errors["email"]) ? "is-invalid" : "" ?>"
                                   required maxlength="255">
                            <div class="invalid-feedback"><?= e($errors["email"] ?? "Please enter a valid email address.") ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password"
                                   class="form-control <?= isset($errors["password"]) ? "is-invalid" : "" ?>"
                                   required minlength="8" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}">
                            <div class="form-text">At least 8 characters, with a letter and a number.</div>
                            <div class="invalid-feedback"><?= e($errors["password"] ?? "At least 8 characters, with a letter and a number.") ?></div>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Confirm password</label>
                            <input type="password" id="confirm_password" name="confirm_password"
                                   class="form-control <?= isset($errors["confirm_password"]) ? "is-invalid" : "" ?>"
                                   required>
                            <div class="invalid-feedback"><?= e($errors["confirm_password"] ?? "Passwords do not match.") ?></div>
                        </div>

                        <button type="submit" class="btn btn-success w-100">Sign up</button>
                    </form>

                    <p class="text-center mt-4 mb-0">Already have an account? <a href="login.php">Log in</a></p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require "components/footer.php"; ?>
