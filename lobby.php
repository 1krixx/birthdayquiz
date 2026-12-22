<?php
/*
   lobby.php  (Phase 5)  -  the waiting room a player sees after joining

   The page is built once by PHP. After that, assets/js/lobby.js asks api/lobby_state.php
   every 2 seconds and updates the list of players by itself.
*/

include "includes/db.php";
include "includes/functions.php";

// WHO IS THIS? Read the secret token from the cookie and look the player up.
$player = get_current_player($conn);

// Waiting for the host's answer after joining a running game (Phase 14)
if ($player && ($player["Status"] == "pending" || $player["Status"] == "declined")) {
    header("Location: waiting.php");
    exit;
}

// The winners' reveal has started
if ($player && $player["Status"] == "results") {
    header("Location: results.php");
    exit;
}

// Not a player, or the room is over: back to the join page
if (!$player || ($player["Status"] != "lobby" && $player["Status"] != "playing")) {
    if ($player) {
        clear_player_cookie();
    }
    header("Location: index.php");
    exit;
}

// The game has already started: this player belongs on the game screen
if ($player["Status"] == "playing") {
    header("Location: play.php");
    exit;
}

// Note the time this player was last seen
$seen = mysqli_prepare($conn, "UPDATE players SET LastSeen = NOW() WHERE PlayerID = ?");
mysqli_stmt_bind_param($seen, "i", $player["PlayerID"]);
mysqli_stmt_execute($seen);

$page_title = "Waiting Room";
$screen = "player";
$base = "";
$page_script = "assets/js/lobby.js";      // footer.php will load this extra script
include "includes/header.php";
?>

    <div class="text-center text-white mb-4">
      <h1>You're in, <?php echo htmlspecialchars($player["DisplayName"]); ?>! &#10022;</h1>
      <p class="lead mb-0">Room <strong><?php echo htmlspecialchars($player["RoomCode"]); ?></strong></p>
    </div>

    <!-- data-api tells lobby.js which page to ask for the live information -->
    <div id="lobby" class="party-card text-center" data-api="api/lobby_state.php">

      <p id="lobby-message" class="fs-5 mb-1">Waiting for the host to start the game</p>
      <div class="waiting-dots" aria-hidden="true"><span>&bull;</span><span>&bull;</span><span>&bull;</span></div>

      <hr>

      <p class="mb-2"><strong id="player-count">1</strong> in the room</p>
      <!-- lobby.js fills this box with name tags -->
      <div id="player-list"></div>

      <p class="small text-muted mt-3">Keep this page open. If you refresh it, you stay in the game.</p>

      <form action="leave.php" method="post" onsubmit="return confirm('Leave the game?');">
        <button type="submit" class="btn btn-outline-secondary">Leave game</button>
      </form>
    </div>

    <!-- While waiting, guests can already write their wishes (this never affects the score) -->
    <p class="text-center mt-3">
      <a href="written.php" class="btn btn-outline-light">&#9997;&#65039; Wishes and Guest Book</a>
    </p>

<?php
include "includes/footer.php";
?>
