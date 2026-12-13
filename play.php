<?php
/*
   play.php  (Phase 6)  -  the player's screen DURING the game

   For now it is a placeholder. In Phase 7 the questions appear here, one at a time.
*/

include "includes/db.php";
include "includes/functions.php";

// WHO IS THIS? The secret token in the cookie tells us.
$player = get_current_player($conn);

if (!$player) {
    header("Location: index.php");
    exit;
}

// The game has not started: this player belongs in the waiting room
if ($player["Status"] == "lobby") {
    header("Location: lobby.php");
    exit;
}

// The game is over or the room was closed: forget this player and go to the join page
if ($player["Status"] != "playing") {
    clear_player_cookie();
    header("Location: index.php?" . ($player["Status"] == "finished" ? "ended=1" : "closed=1"));
    exit;
}

// Note that this player is still here
$seen = mysqli_prepare($conn, "UPDATE players SET LastSeen = NOW() WHERE PlayerID = ?");
mysqli_stmt_bind_param($seen, "i", $player["PlayerID"]);
mysqli_stmt_execute($seen);

$page_title = "Game";
$screen = "player";
$base = "";
$page_script = "assets/js/play.js";
include "includes/header.php";
?>

    <div class="text-center text-white mb-4">
      <h1>The game has started! &#127881;</h1>
      <p class="lead mb-0">Good luck, <?php echo htmlspecialchars($player["DisplayName"]); ?>!</p>
    </div>

    <!-- data-api tells play.js which page to ask for the live information -->
    <div id="play" class="party-card text-center" data-api="api/lobby_state.php">
      <p class="fs-5 mb-1">Get ready for the first question</p>
      <div class="waiting-dots" aria-hidden="true"><span>&bull;</span><span>&bull;</span><span>&bull;</span></div>
      <p class="small text-muted mt-3 mb-0">Placeholder screen. The questions arrive in Phase 7.
        If you refresh this page, you stay in the game.</p>
    </div>

<?php
include "includes/footer.php";
?>
