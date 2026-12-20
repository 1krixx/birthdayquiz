<?php
/*
   results.php  (goes in the host folder)  -  Phase 9: the host's winners' reveal

   The host presses one button at a time to reveal: third place, second place, the winner,
   then everyone else. Players' screens follow along. Put this screen on a TV or projector
   if you can, and let the players watch it.
*/

include "../includes/host_check.php";
include "../includes/db.php";
include "../includes/functions.php";

$admin_id = $_SESSION["admin_id"];

$room_id = 0;
if (isset($_GET["id"])) {
    $room_id = (int)$_GET["id"];
}

// ---------------------------------------------------------------------
// THE REVEAL BUTTON WAS PRESSED
// ---------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && isset($_POST["room_id"])) {

    $room_id = (int)$_POST["room_id"];

    if ($_POST["action"] == "reveal") {

        $stmt = mysqli_prepare($conn, "SELECT RevealStep FROM rooms WHERE RoomID = ? AND AdminID = ? AND Status = 'results'");
        mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($stmt);
        $info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($info) {
            // How many reveals are there in total?
            $total = podium_total_steps(podium_groups(get_leaderboard($conn, $room_id, 0)));

            if ($info["RevealStep"] < $total) {
                // Move one step on. "AND RevealStep = ?" makes a double click count only once.
                $next = mysqli_prepare($conn, "UPDATE rooms SET RevealStep = RevealStep + 1
                                               WHERE RoomID = ? AND AdminID = ? AND Status = 'results' AND RevealStep = ?");
                mysqli_stmt_bind_param($next, "iii", $room_id, $admin_id, $info["RevealStep"]);
                mysqli_stmt_execute($next);
            }
        }
    }

    header("Location: results.php?id=" . $room_id);
    exit;
}

// LOAD THE ROOM (it must belong to this host)
$stmt = mysqli_prepare($conn, "SELECT RoomID, RoomCode, Status FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$room) {
    header("Location: dashboard.php");
    exit;
}
if ($room["Status"] == "lobby") {
    header("Location: room.php?id=" . $room_id);
    exit;
}
if ($room["Status"] == "playing") {
    header("Location: game.php?id=" . $room_id);
    exit;
}

$has_results = ($room["Status"] == "results");

$page_title = "Results";
$screen = "host";
$base = "../";
$page_script = "assets/js/hostresults.js";
include "../includes/header.php";
?>

    <?php if (!$has_results) { ?>

      <div class="party-card text-center">
        <h2>No results for this room</h2>
        <p>The game was ended without the winners' reveal.</p>
        <a href="dashboard.php" class="btn-party d-block text-decoration-none">Back to the dashboard</a>
      </div>

    <?php } else { ?>

      <div class="text-center">
        <h1>And the winners are... &#127942;</h1>
      </div>

      <!-- data-api tells hostresults.js which page to ask for the live information -->
      <div id="host-results" data-api="../api/host_results_state.php?room=<?php echo $room["RoomID"]; ?>">

        <!-- hostresults.js draws the revealed places here -->
        <div id="podium" class="podium"></div>

        <!-- The host's controls -->
        <div class="text-center my-4">

          <p id="next-hint" class="small d-none"></p>

          <form id="reveal-form" action="results.php" method="post" class="d-none">
            <input type="hidden" name="action" value="reveal">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button id="reveal-button" type="submit" class="btn btn-warning btn-lg">Reveal</button>
          </form>

          <!-- Shown when everything has been revealed -->
          <div id="done-box" class="d-none">
            <p class="lead">That's everyone! Thanks for hosting.</p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
              <form action="createroom.php" method="post">
                <button type="submit" class="btn btn-success btn-lg">Start a new game</button>
              </form>
              <a href="responses.php?id=<?php echo $room["RoomID"]; ?>&from=results" class="btn btn-outline-light btn-lg">Written responses</a>
              <a href="dashboard.php" class="btn btn-outline-light btn-lg">Back to the dashboard</a>
            </div>
          </div>

        </div>
      </div>

    <?php } ?>

<?php
include "../includes/footer.php";
?>
