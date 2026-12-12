<?php
/*
   login.php  (goes in the host folder)  -  Phase 2: the host sign-in

   Players never see this page. Only hosts (administrators) sign in here.
   Hosts are stored in the admins table. They cannot sign themselves up.
*/

include "../includes/session.php";    // start the session
include "../includes/db.php";         // connect to the database (creates $conn)

// If the host is already signed in, skip this page
if (isset($_SESSION["admin_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$username = "";

// This block only runs when the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    if ($username == "" || $password == "") {
        $error = "Please enter your username and password.";

    } else {
        // Look for an admin with this username. The "?" is filled in separately,
        // so what was typed can never be treated as database commands.
        $stmt = mysqli_prepare($conn, "SELECT AdminID, Username, PasswordHash FROM admins WHERE Username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $admin = mysqli_fetch_assoc($result);      // the admin's row, or nothing if not found

        // password_verify() compares the typed password with the scrambled one in the database
        if ($admin && password_verify($password, $admin["PasswordHash"])) {

            // SUCCESS. Give the session a fresh id (a safety step), then remember who this is.
            session_regenerate_id(true);
            $_SESSION["admin_id"] = $admin["AdminID"];
            $_SESSION["admin_name"] = $admin["Username"];

            header("Location: dashboard.php");
            exit;

        } else {
            // Wait one second before answering. This makes guessing passwords very slow.
            // The same message is used whether the username or the password was wrong.
            sleep(1);
            $error = "Incorrect username or password.";
        }
    }
}

$page_title = "Host Login";
$screen = "host";
$base = "../";
include "../includes/header.php";
?>

    <div class="text-center mb-4">
      <h1>Host sign in</h1>
    </div>

    <div class="party-card">

      <?php if ($error != "") { ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
      <?php } ?>

      <form action="login.php" method="post" autocomplete="off">

        <div class="mb-3">
          <label for="username" class="form-label fw-bold">Username</label>
          <input type="text" class="form-control big-input" id="username" name="username"
                 value="<?php echo htmlspecialchars($username); ?>" required>
        </div>

        <div class="mb-4">
          <label for="password" class="form-label fw-bold">Password</label>
          <input type="password" class="form-control big-input" id="password" name="password" required>
        </div>

        <button type="submit" class="btn-party">Sign in</button>
      </form>

    </div>

    <p class="text-center mt-4">
      <a href="../index.php" class="text-white">Back to the join page</a>
    </p>

<?php
include "../includes/footer.php";
?>
