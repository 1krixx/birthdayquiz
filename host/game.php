<?php
/*
   game.php  (goes in the host folder)  -  Phase 6: the host's screen DURING the game

   For now it is a placeholder: it shows that the game has started and how many players
   are in. The questions, the leaderboards and the podium are added in Phases 7 to 9.
   Because it is already a page of its own, they will slot in here.
*/

include "../includes/host_check.php";
include "../includes/db.php";

$admin_id = $_SESSION["admin_id"];

$room_id = 0;
if (isset($_GET["id"])) {
    $room_id = (int)$_GET["id"];
}

// END THE GAME (the "End game" button)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && isset($_POST["room_id"])) {

    $room_id = (int)$_POST["room_id"];

    if ($_POST["action"] == "endgame") {
        // Only the host's own room, and only while it is playing
        $end = mysqli_prepare($conn, "UPDATE rooms SET Status = 'finished'
                                      WHERE RoomID = ? AND AdminID = ? AND Status = 'playing'");
        mysqli_stmt_bind_param($end, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($end);
    }

    header("Location: game.php?id=" . $room_id);
    exit;
}

// Load the room (it must belong to this host)
$stmt = mysqli_prepare($conn, "SELECT RoomID, RoomCode, Status FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$room = mysqli_fetch_assoc($result);

if (!$room) {
    header("Location: dashboard.php");
    exit;
}

// The game has not started yet: this is not the right page
if ($room["Status"] == "lobby") {
    header("Location: room.php?id=" . $room_id);
    exit;
}

$is_playing = ($room["Status"] == "playing");

// How many players are here right now?
$count_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM players
                                     WHERE RoomID = ? AND LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)");
mysqli_stmt_bind_param($count_stmt, "i", $room_id);
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$count_row = mysqli_fetch_assoc($count_result);

$page_title = "Game in progress";
$screen = "host";
$base = "../";
$page_script = "assets/js/hostgame.js";
include "../includes/header.php";
?>

    <?php if ($is_playing) { ?>

      <div class="text-center">
        <h1>The game is on! &#127881;</h1>
        <p class="lead">Room <strong><?php echo htmlspecialchars($room["RoomCode"]); ?></strong></p>
      </div>

      <!-- data-api tells hostgame.js which page to ask for the live information -->
      <div id="host-game" class="party-card text-center" data-api="../api/host_lobby_state.php?room=<?php echo $room["RoomID"]; ?>">
        <p class="fs-4 mb-1"><strong id="player-count"><?php echo $count_row["total"]; ?></strong> players in the game</p>
        <p class="text-muted">Placeholder screen. The questions, the leaderboards and the winner reveal are added in the next phases.</p>

        <form action="game.php" method="post" onsubmit="return confirm('End the game now?');">
          <input type="hidden" name="action" value="endgame">
          <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
          <button type="submit" class="btn btn-outline-danger">End game</button>
        </form>
      </div>

    <?php } else { ?>

      <div class="party-card text-center">
        <h2>The game has ended</h2>
        <p>The final results screen is added in Phase 9.</p>
        <a href="dashboard.php" class="btn-party d-block text-decoration-none">Back to the dashboard</a>
      </div>

    <?php } ?>

<?php
include "../includes/footer.php";
?>
