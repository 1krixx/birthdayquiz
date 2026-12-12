<?php
/*
   dashboard.php  (goes in the host folder)  -  the host's home page

   Only a signed-in host can open it (host_check.php sends everyone else to the login page).
   For now it only greets the host. The "Create a room" button is built in Phase 3.
*/

include "../includes/host_check.php";   // the bouncer: not signed in = sent away
include "../includes/db.php";

$admin_name = $_SESSION["admin_name"];  // saved in the session at login

$page_title = "Host Dashboard";
$screen = "host";
$base = "../";
include "../includes/header.php";
?>

    <div class="text-center mb-4">
      <h1>Welcome, <?php echo htmlspecialchars($admin_name); ?>!</h1>
      <p class="lead">Ready to host a party?</p>
    </div>

    <div class="party-card text-center">
      <p>Start a new game and share the room code with your guests.</p>

      <!-- "disabled" means it cannot be clicked yet. Phase 3 makes this button work. -->
      <button type="button" class="btn-party" disabled>Create a room (Phase 3)</button>
    </div>

    <p class="text-center mt-4">
      <a href="logout.php" class="btn btn-outline-light">Sign out</a>
    </p>

<?php
include "../includes/footer.php";
?>
