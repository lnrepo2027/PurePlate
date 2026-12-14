<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

// Logged-in people don't need to register again (Day 9)
if (isset($_SESSION["user"])) {
    header("Location: home.php");
    exit;
}
if (isset($_SESSION["adm"])) {
    header("Location: dashboard.php");
    exit;
}

$error = false; // by default there is no error
$name = $email = ""; // define variables and set them to empty strings
$nameError = $emailError = $passError = $confirmError = ""; // error messages
$message = "";

if (isset($_POST["sign-up"])) {

    $name = cleanInputs($_POST["name"]);
    $email = cleanInputs($_POST["email"]);
    $password = trim($_POST["password"]); // only trim the password
    $confirm = trim($_POST["confirm_password"]);

    // Name
    if (empty($name)) {
        $error = true;
        $nameError = "Please, enter your name.";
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
        // Is the email already used? (prepared statement, Day 11)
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
    if (empty($password)) {
        $error = true;
        $passError = "Password can't be empty!";
    } elseif (strlen($password) < 8) {
        $error = true;
        $passError = "Password must have at least 8 characters.";
    } elseif (!preg_match("/[a-zA-Z]/", $password) || !preg_match("/[0-9]/", $password)) {
        $error = true;
        $passError = "Password needs at least one letter and one number.";
    }

    // Confirm password
    if ($confirm != $password) {
        $error = true;
        $confirmError = "Passwords do not match.";
    }

    // Save the user if there is no error
    if (!$error) {
        $password = hash("sha256", $password);

        $sql = "INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "sss", $name, $email, $password);

        if (mysqli_stmt_execute($stmt)) {
            $message = "<div class='alert alert-success'>Your account was created. You will be sent to the login page...</div>";
            header("refresh: 3; url=login.php");
            $name = $email = "";
        } else {
            $message = "<div class='alert alert-danger'>Something went wrong, please try again.</div>";
        }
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

                    <?= $message ?>

                    <form method="post" autocomplete="off">
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" id="name" name="name" value="<?= $name ?>"
                                   class="form-control" required minlength="2" maxlength="100">
                            <span class="text-danger"><?= $nameError ?></span>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" value="<?= $email ?>"
                                   class="form-control" required maxlength="255">
                            <span class="text-danger"><?= $emailError ?></span>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password"
                                   class="form-control" required minlength="8">
                            <div class="form-text">At least 8 characters, with a letter and a number.</div>
                            <span class="text-danger"><?= $passError ?></span>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Confirm password</label>
                            <input type="password" id="confirm_password" name="confirm_password"
                                   class="form-control" required>
                            <span class="text-danger"><?= $confirmError ?></span>
                        </div>

                        <button type="submit" name="sign-up" class="btn btn-success w-100">Sign up</button>
                    </form>

                    <p class="text-center mt-4 mb-0">Already have an account? <a href="login.php">Log in</a></p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require "components/footer.php"; ?>
