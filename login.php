<?php
session_start();
require_once "components/db_connect.php";
require_once "components/functions.php";

// Already logged in? Send them to the right page
if (isset($_SESSION["user"])) { header("Location: home.php"); exit; }
if (isset($_SESSION["adm"]))  { header("Location: dashboard.php"); exit; }

$error = "";
$email = "";

// Message from register.php (shown once)
$flash = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = strtolower(cleanInput($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "Please enter your email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // 1. Find the user by email
        $stmt = mysqli_prepare($connect, "SELECT id, name, password_hash, role, is_blocked FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        // 2. Check the password against the stored hash (US02)
        if (!$row || !password_verify($password, $row["password_hash"])) {
            $error = "Wrong email or password.";               // same message for both: don't reveal which
        } elseif ($row["is_blocked"]) {
            $error = "Your account has been blocked. Please contact the PurePlate team.";
        } else {
            // 3. Log in: new session id (prevents session fixation), then store id
            session_regenerate_id(true);
            $_SESSION["name"] = $row["name"];

            if ($row["role"] === "admin") {
                $_SESSION["adm"] = $row["id"];
                header("Location: dashboard.php");
            } else {
                $_SESSION["user"] = $row["id"];
                header("Location: home.php");
            }
            exit;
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

                    <?php if ($flash): ?>
                        <div class="alert alert-success"><?= e($flash) ?></div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="post" action="login.php" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" value="<?= e($email) ?>"
                                   class="form-control" required>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password" class="form-control" required>
                            <div class="invalid-feedback">Please enter your password.</div>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Log in</button>
                    </form>

                    <p class="text-center mt-4 mb-0">No account yet? <a href="register.php">Sign up</a></p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require "components/footer.php"; ?>
