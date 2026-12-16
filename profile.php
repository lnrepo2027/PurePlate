
<?php
session_start();

require_once "components/db_connect.php";
require_once "components/functions.php";

requireLogin();

// GET USER ID FROM SESSION

if (isset($_SESSION["user"])) {
    $id = (int)$_SESSION["user"];
} elseif (isset($_SESSION["adm"])) {
    $id = (int)$_SESSION["adm"];
} else {
    header("Location: login.php");
    exit;
}

// CSRF PROTECTION

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!is_string($token)
        || !hash_equals($_SESSION["csrf_token"], $token)) {

        exit("Invalid request.");
    }
}


// ---------- 1. GET LOGGED-IN USER ----------

$sql = "SELECT * FROM users WHERE id = ?";

$stmt = mysqli_prepare($connect, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

if (!$row) {
    exit("User not found.");
}

$name = $row["name"];
$email = $row["email"];
$picture = $row["picture"] ?? null;

$error = false;

$nameError = "";
$emailError = "";
$pictureError = "";
$passwordError = "";

$message = "";
$pictureMessage = "";

$passwordMessage = $_SESSION["password_message"] ?? "";
unset($_SESSION["password_message"]);


// ---------- 2. UPDATE PERSONAL INFORMATION ----------

if (isset($_POST["update"])) {

    $name = cleanInputs($_POST["name"]);
    $email = cleanInputs($_POST["email"]);

    // NAME VALIDATION

    if (empty($name)) {

        $error = true;
        $nameError = "Please enter your name.";

    } elseif (strlen($name) < 2) {

        $error = true;
        $nameError = "Name must have at least 2 characters.";

    } elseif (!preg_match("/^[a-zA-Z\s]+$/", $name)) {

        $error = true;
        $nameError = "Name must contain only letters and spaces.";
    }

    // EMAIL VALIDATION

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = true;
        $emailError = "Please enter a valid email address.";

    } else {

        $sql = "SELECT id FROM users
                WHERE email = ? AND id != ?";

        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "si", $email, $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) != 0) {

            $error = true;
            $emailError = "This email is already used by another account.";
        }
    }

    if (!$error) {

        $sql = "UPDATE users
                SET name = ?, email = ?
                WHERE id = ?";

        $stmt = mysqli_prepare($connect, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "ssi",
            $name,
            $email,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {

            $_SESSION["name"] = $name;

            $row["name"] = $name;
            $row["email"] = $email;

            $message = "<div class='alert alert-success'>
                        Your profile has been updated.
                        </div>";

        } else {

            $message = "<div class='alert alert-danger'>
                        Something went wrong.
                        </div>";
        }
    }
}


// ---------- 3. PROFILE PICTURE ----------

$uploadFolder = __DIR__ . "/images/profiles/";

$newPicture = null;
$updatePicture = false;


// UPLOAD PICTURE

if (isset($_POST["upload_picture"])) {

    $file = $_FILES["picture"] ?? null;

    if (!$file || $file["error"] != UPLOAD_ERR_OK) {

        $pictureError = "Please select a valid image.";

    } elseif ($file["size"] > 2 * 1024 * 1024) {

        $pictureError = "The image must not exceed 2 MB.";

    } else {

        $imageInfo = getimagesize($file["tmp_name"]);

        $allowedTypes = [
            IMAGETYPE_JPEG => "jpg",
            IMAGETYPE_PNG => "png",
            IMAGETYPE_WEBP => "webp"
        ];

        if (!$imageInfo
            || !isset($allowedTypes[$imageInfo[2]])) {

            $pictureError = "Only JPG, PNG and WebP images are allowed.";

        } else {

            $extension = $allowedTypes[$imageInfo[2]];

            $newPicture = bin2hex(random_bytes(16))
                . "." . $extension;

            $destination = $uploadFolder . $newPicture;

            if (!is_dir($uploadFolder)) {
                mkdir($uploadFolder, 0755, true);
            }

            if (move_uploaded_file(
                $file["tmp_name"],
                $destination
            )) {

                $updatePicture = true;

            } else {

                $pictureError = "The image could not be uploaded.";
            }
        }
    }
}


// REMOVE PICTURE

elseif (isset($_POST["remove_picture"])) {

    $newPicture = null;
    $updatePicture = true;
}


// SAVE PICTURE IN DATABASE

if ($updatePicture) {

    try {

        $sql = "UPDATE users
                SET picture = ?
                WHERE id = ?";

        $stmt = mysqli_prepare($connect, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $newPicture,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {

            // DELETE OLD PROFILE PICTURE

            if (!empty($picture)
                && preg_match(
                    "/^[a-f0-9]{32}\.(jpg|png|webp)$/D",
                    $picture
                )
                && is_file($uploadFolder . $picture)) {

                unlink($uploadFolder . $picture);
            }

            $picture = $newPicture;

            if ($picture) {

                $pictureMessage = "<div class='alert alert-success'>
                    Profile picture updated successfully.
                    </div>";

            } else {

                $pictureMessage = "<div class='alert alert-success'>
                    Profile picture removed successfully.
                    </div>";
            }

        } else {

            $pictureError = "The picture could not be saved.";
        }

    } catch (mysqli_sql_exception $exception) {

        $pictureError = "The picture could not be saved.";
    }

    if ($pictureError != "" && $newPicture
        && is_file($uploadFolder . $newPicture)) {

        unlink($uploadFolder . $newPicture);
    }
}


// ---------- 4. CHANGE PASSWORD ----------

if (isset($_POST["change_password"])) {

    // only trim passwords, like on the register and login pages
    $currentPassword = trim($_POST["current_password"] ?? "");
    $newPassword = trim($_POST["new_password"] ?? "");
    $confirmPassword = trim($_POST["confirm_password"] ?? "");

    // PASSWORD VALIDATION

    if (!is_string($currentPassword)
        || !is_string($newPassword)
        || !is_string($confirmPassword)) {

        $passwordError = "Invalid password input.";

    } elseif ($currentPassword === ""
        || $newPassword === ""
        || $confirmPassword === "") {

        $passwordError = "Please fill in all password fields.";

    } elseif (hash("sha256", $currentPassword) != $row["password_hash"]) {
        // same hashing as login.php and register.php (Day 8)

        $passwordError = "Your current password is incorrect.";

    } elseif (strlen($newPassword) < 8) {

        $passwordError = "The new password must have at least 8 characters.";

    } elseif (!preg_match("/[a-zA-Z]/", $newPassword) || !preg_match("/[0-9]/", $newPassword)) {

        // same rule as on the register page
        $passwordError = "The new password needs at least one letter and one number.";

    } elseif ($newPassword !== $confirmPassword) {

        $passwordError = "The new passwords do not match.";

    } elseif ($newPassword === $currentPassword) {

        $passwordError = "Please choose a different password.";
    }

    // SAVE NEW PASSWORD

    if ($passwordError == "") {

        // same hashing as login.php and register.php (Day 8)
        $hashedPassword = hash("sha256", $newPassword);

        try {

            $sql = "UPDATE users
                    SET password_hash = ?
                    WHERE id = ?";

            $stmt = mysqli_prepare($connect, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $hashedPassword,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                session_regenerate_id(true);

                $_SESSION["password_message"] =
                    "Your password has been changed successfully.";

                header("Location: profile.php");
                exit;

            } else {

                $passwordError = "Password could not be updated.";
            }

        } catch (mysqli_sql_exception $exception) {

            $passwordError = "Password could not be updated.";
        }
    }
}


// ---------- 5. MY RECIPES AND PLANNED MEALS ----------

$result = mysqli_query(
    $connect,
    "SELECT * FROM recipes WHERE user_id = $id"
);

$myRecipes = mysqli_fetch_all($result, MYSQLI_ASSOC);

$result = mysqli_query(
    $connect,
    "SELECT * FROM meal_plans WHERE user_id = $id"
);

$mealCount = mysqli_num_rows($result);

mysqli_close($connect);

$pageTitle = "My Profile";

require "components/header.php";
?>

<section class="container py-5" style="max-width: 1000px;">

    <!-- PAGE TITLE -->

    <div class="text-center mb-5">

        <h1 class="fw-bold">My Profile</h1>

        <p class="lead text-muted">
            Keep your account details up to date.
        </p>

    </div>

    <div class="row g-4">

        <!-- LEFT COLUMN -->

        <div class="col-12 col-md-5">

            <!-- PROFILE PICTURE -->

            <div class="card border-0 shadow-sm rounded-4 mb-4">

                <div class="card-body p-4 text-center">

                    <div class="ratio ratio-1x1 w-50 mx-auto mb-3">

                        <?php if (!empty($picture)
                            && is_file(
                                $uploadFolder . basename($picture)
                            )) { ?>

                            <img
                                src="images/profiles/<?= e(rawurlencode(basename($picture))) ?>"
                                class="rounded-circle object-fit-cover border"
                                alt="Profile picture">

                        <?php } else { ?>

                            <div class="rounded-circle bg-light border
                                        d-flex align-items-center
                                        justify-content-center">

                                <span class="display-4">👤</span>

                            </div>

                        <?php } ?>

                    </div>

                    <h3 class="fw-bold">
                        <?= e($row["name"]) ?>
                    </h3>

                    <p class="text-muted">
                        PurePlate Member
                    </p>

                    <?= $pictureMessage ?>

                    <?php if ($pictureError != "") { ?>

                        <div class="alert alert-danger">
                            <?= e($pictureError) ?>
                        </div>

                    <?php } ?>

                    <form method="post"
                          enctype="multipart/form-data">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e($_SESSION["csrf_token"]) ?>">

                        <label for="picture"
                               class="form-label fw-bold">

                            Profile Picture

                        </label>

                        <input type="file"
                               id="picture"
                               name="picture"
                               class="form-control mb-2"
                               accept="image/jpeg,image/png,image/webp">

                        <p class="small text-muted">
                            JPG, PNG or WebP. Max. 2 MB.
                        </p>

                        <button type="submit"
                                name="upload_picture"
                                class="btn btn-success w-100 mb-2">

                            Upload Picture

                        </button>

                        <?php if (!empty($picture)) { ?>

                            <button type="submit"
                                    name="remove_picture"
                                    class="btn btn-outline-danger w-100">

                                Remove Picture

                            </button>

                        <?php } ?>

                    </form>

                </div>

            </div>


            <!-- ACCOUNT OVERVIEW -->

            <div class="card border-0 shadow-sm rounded-4">

                <div class="card-body p-4">

                    <h4 class="fw-bold mb-4">
                        Account Overview
                    </h4>

                    <p class="text-muted mb-1">
                        Member since
                    </p>

                    <p class="fw-bold">

                        <?= date(
                            "F j, Y",
                            strtotime($row["created_at"])
                        ) ?>

                    </p>

                    <p class="text-muted mb-1">
                        Account type
                    </p>

                    <p class="fw-bold">

                        <?= $row["role"] == "admin"
                            ? "Admin" : "User" ?>

                    </p>

                    <hr>

                    <div class="row text-center">

                        <div class="<?= isset($_SESSION["user"])
                            ? "col-6" : "col-12" ?>">

                            <div class="fs-3">📖</div>

                            <h3 class="fw-bold">

                                <?= count($myRecipes) ?>

                            </h3>

                            <p class="text-muted mb-0">
                                My recipes
                            </p>

                        </div>

                        <?php if (isset($_SESSION["user"])) { ?>

                            <div class="col-6 border-start">

                                <div class="fs-3">🍴</div>

                                <h3 class="fw-bold">

                                    <?= $mealCount ?>

                                </h3>

                                <p class="text-muted mb-0">
                                    Planned meals
                                </p>

                            </div>

                        <?php } ?>

                    </div>

                </div>

            </div>

        </div>


        <!-- RIGHT COLUMN -->

        <div class="col-12 col-md-7">

            <!-- PERSONAL INFORMATION -->

            <div class="card border-0 shadow-sm rounded-4 mb-4">

                <div class="card-body p-4">

                    <h4 class="fw-bold mb-4">

                        Personal Information

                    </h4>

                    <?= $message ?>

                    <form method="post" autocomplete="off">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e($_SESSION["csrf_token"]) ?>">

                        <div class="mb-3">

                            <label for="name"
                                   class="form-label fw-bold">
                                Name
                            </label>

                            <input type="text"
                                   id="name"
                                   name="name"
                                   value="<?= e($name) ?>"
                                   class="form-control"
                                   required
                                   minlength="2"
                                   maxlength="100">

                            <span class="text-danger">
                                <?= e($nameError) ?>
                            </span>

                        </div>

                        <div class="mb-4">

                            <label for="email"
                                   class="form-label fw-bold">
                                Email
                            </label>

                            <input type="email"
                                   id="email"
                                   name="email"
                                   value="<?= e($email) ?>"
                                   class="form-control"
                                   required
                                   maxlength="255">

                            <span class="text-danger">
                                <?= e($emailError) ?>
                            </span>

                        </div>

                        <button type="submit"
                                name="update"
                                class="btn btn-success w-100">

                            Save Changes

                        </button>

                    </form>

                </div>

            </div>


            <!-- CHANGE PASSWORD -->

            <div class="card border-0 shadow-sm rounded-4">

                <div class="card-body p-4">

                    <h4 class="fw-bold mb-2">

                        🔒 Change Password

                    </h4>

                    <p class="text-muted mb-4">

                        Keep your account secure.

                    </p>

                    <?php if ($passwordError != "") { ?>

                        <div class="alert alert-danger">

                            <?= e($passwordError) ?>

                        </div>

                    <?php } ?>

                    <?php if ($passwordMessage != "") { ?>

                        <div class="alert alert-success">

                            <?= e($passwordMessage) ?>

                        </div>

                    <?php } ?>

                    <form method="post">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e($_SESSION["csrf_token"]) ?>">

                        <div class="mb-3">

                            <label for="current_password"
                                   class="form-label fw-bold">

                                Current Password

                            </label>

                            <input type="password"
                                   id="current_password"
                                   name="current_password"
                                   class="form-control"
                                   autocomplete="current-password"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label for="new_password"
                                   class="form-label fw-bold">

                                New Password

                            </label>

                            <input type="password"
                                   id="new_password"
                                   name="new_password"
                                   class="form-control"
                                   autocomplete="new-password"
                                   minlength="8"
                                   required>

                            <div class="form-text">

                                At least 8 characters.

                            </div>

                        </div>

                        <div class="mb-4">

                            <label for="confirm_password"
                                   class="form-label fw-bold">

                                Confirm New Password

                            </label>

                            <input type="password"
                                   id="confirm_password"
                                   name="confirm_password"
                                   class="form-control"
                                   autocomplete="new-password"
                                   minlength="8"
                                   required>

                        </div>

                        <button type="submit"
                                name="change_password"
                                class="btn btn-success w-100">

                            Change Password

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>


    <!-- MY RECIPES -->

    <h2 class="h4 fw-bold mt-5 mb-3">

        My Recipes

    </h2>

    <?php if (count($myRecipes) == 0) { ?>

        <div class="card border-0 shadow-sm rounded-4">

            <div class="card-body text-center p-4">

                <div class="display-5 mb-3">📖</div>

                <p class="text-muted">

                    You haven't created a recipe yet.

                </p>

                <a href="create_recipe.php"
                   class="btn btn-success">

                    + Create your first recipe

                </a>

            </div>

        </div>

    <?php } else { ?>

        <div class="list-group shadow-sm rounded-4">

            <?php foreach ($myRecipes as $recipe) { ?>

                <div class="list-group-item d-flex flex-wrap
                            align-items-center gap-2 py-3">

                    <a href="recipe.php?id=<?= (int)$recipe["id"] ?>"
                       class="me-auto fw-bold text-decoration-none">

                        <?= e($recipe["title"]) ?>

                    </a>

                    <a href="edit_recipe.php?id=<?= (int)$recipe["id"] ?>"
                       class="btn btn-sm btn-outline-success">

                        Edit

                    </a>

                    <a href="delete_recipe.php?id=<?= (int)$recipe["id"] ?>"
                       class="btn btn-sm btn-outline-danger">

                        Delete

                    </a>

                </div>

            <?php } ?>

        </div>

    <?php } ?>

</section>

<?php require "components/footer.php"; ?>
