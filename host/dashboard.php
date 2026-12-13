<?php
/*
   dashboard.php  (goes in the host folder)  -  the host's home page (Phase 3 version)

   If the host already has an open room, this page shows it with a button to go back to it.
   If not, it shows the "Create a room" button.
*/

include "../includes/host_check.php";   // the bouncer: not signed in = sent away
include "../includes/db.php";

$admin_id = $_SESSION["admin_id"];
$admin_name = $_SESSION["admin_name"];

// Does this host have an open room? That means: a game in progress (playing),
// or still waiting for players (lobby) with a code that has not expired.
// ExpiresAt > NOW() compares with the database's clock.
$stmt = mysqli_prepare($conn, "SELECT RoomID, RoomCode, TIMESTAMPDIFF(SECOND, NOW(), ExpiresAt) AS SecondsLeft
                               FROM rooms
                               WHERE AdminID = ? AND (Status = 'playing' OR (Status = 'lobby' AND ExpiresAt > NOW()))
                               ORDER BY RoomID DESC LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $admin_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$open_room = mysqli_fetch_assoc($result);     // the room's row, or nothing if there is none

$page_title = "Host Dashboard";
$screen = "host";
$base = "../";
include "../includes/header.php";
?>

    <div class="text-center mb-4">
      <h1>Welcome, <?php echo htmlspecialchars($admin_name); ?>!</h1>
      <p class="lead">Ready to host a party?</p>
    </div>

    <?php if (isset($_GET["closed"])) { ?>
      <div class="alert alert-info text-center">The room was closed.</div>
    <?php } ?>

    <?php if (isset($_GET["error"])) { ?>
      <div class="alert alert-danger text-center">Could not make a room code. Please try again.</div>
    <?php } ?>

    <div class="party-card text-center">

      <?php if ($open_room) { ?>

        <!-- The host already has an open room -->
        <p class="mb-1">You have an open room:</p>
        <p class="display-6 fw-bold"><?php echo htmlspecialchars($open_room["RoomCode"]); ?></p>
        <a href="room.php?id=<?php echo $open_room["RoomID"]; ?>" class="btn-party d-block text-decoration-none">Go to my room</a>

      <?php } else { ?>

        <!-- No open room: show the Create button. It is a tiny form that sends the host to createroom.php. -->
        <p>Start a new game and share the room code with your guests.</p>
        <form action="createroom.php" method="post">
          <button type="submit" class="btn-party">Create a room</button>
        </form>

      <?php } ?>

    </div>

    <p class="text-center mt-4">
      <a href="logout.php" class="btn btn-outline-light">Sign out</a>
    </p>

<?php
include "../includes/footer.php";
?>