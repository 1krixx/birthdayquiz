<?php
/*
   results.php  (Phase 9)  -  the player's winners' reveal

   PHP builds the frame. assets/js/results.js asks api/results_state.php every 2 seconds
   and draws the places as the host reveals them.
*/

include "includes/db.php";
include "includes/functions.php";

$player = get_current_player($conn);

if (!$player) {
    header("Location: index.php");
    exit;
}
if ($player["Status"] == "lobby") {
    header("Location: lobby.php");
    exit;
}
if ($player["Status"] == "pending" || $player["Status"] == "declined") {
    header("Location: waiting.php");
    exit;
}
if ($player["Status"] == "playing") {
    header("Location: play.php");
    exit;
}
if ($player["Status"] != "results") {
    clear_player_cookie();
    header("Location: index.php?" . ($player["Status"] == "finished" ? "ended=1" : "closed=1"));
    exit;
}

$seen = mysqli_prepare($conn, "UPDATE players SET LastSeen = NOW() WHERE PlayerID = ?");
mysqli_stmt_bind_param($seen, "i", $player["PlayerID"]);
mysqli_stmt_execute($seen);

$page_title = "Results";
$screen = "player";
$base = "";
$page_script = "assets/js/results.js";
include "includes/header.php";
?>

    <div class="text-center text-white mb-4">
      <h1>And the winners are... &#10022;</h1>
      <p id="results-wait" class="lead mb-0">Watch the host's screen!</p>
    </div>

    <!-- data-api tells results.js which page to ask for the live information -->
    <div id="results" data-api="api/results_state.php">

      <div id="podium" class="podium"></div>

      <!-- Shown at the very end, with this player's own result -->
      <div id="final-note" class="party-card text-center mt-4 d-none">
        <p id="final-text" class="fs-4 fw-bold mb-3"></p>
        <form id="leave-form" action="leave.php" method="post">
          <input type="hidden" name="ended" value="1">
          <button type="submit" class="btn btn-outline-secondary">Back to the join page</button>
        </form>
      </div>

    </div>

    <p class="text-center mt-3">
      <a href="written.php" class="btn btn-outline-light">&#9997;&#65039; Wishes and Guest Book</a>
    </p>

    <!-- Always available, so a player is never stuck on this page (for example if the host leaves the winners' reveal unfinished) -->
    <form action="leave.php" method="post" class="text-center mt-2" onsubmit="return confirm('Leave this game and go back to the join page?');">
      <input type="hidden" name="ended" value="1">
      <button type="submit" class="btn btn-link btn-sm text-muted">Leave this game</button>
    </form>

<?php
include "includes/footer.php";
?>
