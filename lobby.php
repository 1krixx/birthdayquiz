<?php
/*
   lobby.php  (Phase 4)  -  the waiting room a player sees after joining

   For now it only says "you are in". In Phase 5 the list of players appears here and
   updates by itself, and in Phase 6 the game starts from here.
*/

include "includes/db.php";
include "includes/functions.php";

// WHO IS THIS? Read the secret token from the cookie and look the player up.
$player = get_current_player($conn);

// Not a player, or the room is over: back to the join page
if (!$player || ($player["Status"] != "lobby" && $player["Status"] != "playing")) {
    if ($player) {
        clear_player_cookie();
    }
    header("Location: index.php");
    exit;
}

// Note the time this player was last seen (Phase 5 uses this to spot players who left)
$seen = mysqli_prepare($conn, "UPDATE players SET LastSeen = NOW() WHERE PlayerID = ?");
mysqli_stmt_bind_param($seen, "i", $player["PlayerID"]);
mysqli_stmt_execute($seen);

$page_title = "Waiting Room";
$screen = "player";
$base = "";
include "includes/header.php";
?>

    <div class="text-center text-white mb-4">
      <h1>You're in, <?php echo htmlspecialchars($player["DisplayName"]); ?>! &#127881;</h1>
      <p class="lead mb-0">Room <strong><?php echo htmlspecialchars($player["RoomCode"]); ?></strong></p>
    </div>

    <div class="party-card text-center">
      <p class="fs-5 mb-1">Waiting for the host to start the game</p>
      <div class="waiting-dots" aria-hidden="true"><span>&bull;</span><span>&bull;</span><span>&bull;</span></div>
      <p class="small text-muted mt-3">Keep this page open. You can refresh it and you will stay in the game.</p>

      <form action="leave.php" method="post" onsubmit="return confirm('Leave the game?');">
        <button type="submit" class="btn btn-outline-secondary">Leave game</button>
      </form>
    </div>

<?php
include "includes/footer.php";
?>
