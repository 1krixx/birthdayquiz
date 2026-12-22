<?php
/*
   waiting.php  (Phase 14)  -  the screen of a player who joined a game that was ALREADY RUNNING

   The host sees a popup with this player's name and chooses Accept or Decline.
   Until then the player waits here. assets/js/waiting.js asks api/game_state.php every 2 seconds:
     "pending"  -> keep waiting
     "playing"  -> the host accepted: go to the game (the question the game is on right now)
     "declined" -> the host said no: tell the player, then back to the join page
*/

include "includes/db.php";
include "includes/functions.php";

$player = get_current_player($conn);

if (!$player) {
    header("Location: index.php");
    exit;
}

// Somebody who is already in goes where they belong
if ($player["Status"] == "lobby") {
    header("Location: lobby.php");
    exit;
}
if ($player["Status"] == "playing") {
    header("Location: play.php");
    exit;
}
if ($player["Status"] == "results") {
    header("Location: results.php");
    exit;
}

// Anything except "pending" and "declined" means the game is over or the room was closed
if ($player["Status"] != "pending" && $player["Status"] != "declined") {
    clear_player_cookie();
    header("Location: index.php?" . ($player["Status"] == "finished" ? "ended=1" : "closed=1"));
    exit;
}

// Note that this player is still here (the host only sees people who are still on this page)
$seen = mysqli_prepare($conn, "UPDATE players SET LastSeen = NOW() WHERE PlayerID = ?");
mysqli_stmt_bind_param($seen, "i", $player["PlayerID"]);
mysqli_stmt_execute($seen);

$page_title = "Waiting for the host";
$screen = "player";
$base = "";
$page_script = "assets/js/waiting.js";
include "includes/header.php";
?>

    <div class="text-center text-white mb-4">
      <h1>Almost there, <?php echo htmlspecialchars($player["DisplayName"]); ?>! &#10022;</h1>
      <p class="lead mb-0">Room <strong><?php echo htmlspecialchars($player["RoomCode"]); ?></strong></p>
    </div>

    <!-- data-api tells waiting.js which page to ask. The hidden form logs the player out when it is over. -->
    <div id="waiting" class="party-card text-center" data-api="api/game_state.php">

      <p id="waiting-message" class="fs-5 mb-1">The game has already started. Waiting for the host to let you in</p>
      <div class="waiting-dots" aria-hidden="true"><span>&bull;</span><span>&bull;</span><span>&bull;</span></div>

      <hr>

      <p class="small text-muted">Keep this page open. When the host accepts you, the game opens by itself
        at the question the game is on. You start with 0 points.</p>

      <form id="leave-form" action="leave.php" method="post" onsubmit="return confirm('Stop waiting and leave?');">
        <input type="hidden" id="leave-reason" name="left" value="1">
        <button type="submit" class="btn btn-outline-secondary">Cancel</button>
      </form>
    </div>

<?php
include "includes/footer.php";
?>
