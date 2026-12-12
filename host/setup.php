<?php
/*
   setup.php  (goes in the host folder)  -  TEMPORARY: creates the FIRST host account

   It only works while the admins table is EMPTY. Once one host exists, it refuses to
   do anything. DELETE THIS FILE after you have created your account.
   (If it stayed online with an empty table, a stranger could claim the host account first.)
*/

include "../includes/db.php";

$message = "";
$error = "";
$created = false;

// How many hosts exist already?
$count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM admins");
$count_row = mysqli_fetch_assoc($count_result);
$already_set_up = ($count_row["total"] > 0);

// Only handle the form if NO host exists yet
if (!$already_set_up && $_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $confirm = $_POST["confirm"];

    if (strlen($username) < 3 || strlen($username) > 30) {
        $error = "The username must be 3 to 30 characters long.";

    } elseif (strlen($password) < 8) {
        $error = "The password must be at least 8 characters long.";

    } elseif ($password != $confirm) {
        $error = "The two passwords do not match.";

    } else {
        // Scramble the password. The real password is never saved.
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare($conn, "INSERT INTO admins (Username, PasswordHash) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ss", $username, $hash);
        mysqli_stmt_execute($stmt);

        $created = true;
        $already_set_up = true;
    }
}

$page_title = "First-time setup";
$screen = "host";
$base = "../";
include "../includes/header.php";
?>

    <div class="party-card">

      <?php if ($created) { ?>

        <div class="alert alert-success">The host account was created.</div>
        <p><strong>Now delete the file <code>host/setup.php</code>.</strong> Then sign in.</p>
        <a href="login.php" class="btn-party d-block text-center text-decoration-none">Go to sign in</a>

      <?php } elseif ($already_set_up) { ?>

        <p>A host account already exists, so this page is switched off.</p>
        <p>Please delete the file <code>host/setup.php</code>.</p>

      <?php } else { ?>

        <h2 class="text-center">Create the host account</h2>

        <?php if ($error != "") { ?>
          <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php } ?>

        <form action="setup.php" method="post" autocomplete="off">
          <div class="mb-3">
            <label for="username" class="form-label fw-bold">Username</label>
            <input type="text" class="form-control big-input" id="username" name="username" required>
          </div>
          <div class="mb-3">
            <label for="password" class="form-label fw-bold">Password (at least 8 characters)</label>
            <input type="password" class="form-control big-input" id="password" name="password" required>
          </div>
          <div class="mb-4">
            <label for="confirm" class="form-label fw-bold">Confirm password</label>
            <input type="password" class="form-control big-input" id="confirm" name="confirm" required>
          </div>
          <button type="submit" class="btn-party">Create account</button>
        </form>

      <?php } ?>

    </div>

<?php
include "../includes/footer.php";
?>
