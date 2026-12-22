<?php
/*
   leave.php  (Phase 4)

   Shows nothing. A player who clicks "Leave game" is sent here.
   It removes them from the room (only while the room is still waiting to start),
   deletes their cookie, and sends them back to the join page.
*/

include "includes/db.php";
include "includes/functions.php";

// Only the Leave button (a POST request) does anything
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit;
}

$player = get_current_player($conn);

// Remove the player's row, but only while the game has not started.
// (Once a game is running, their score must stay for the results.)
// Phase 14: somebody who is still waiting for the host's answer ("pending"), or was declined,
// has no score to keep, so their row goes too.
if ($player && ($player["Status"] == "lobby" || $player["Status"] == "pending" || $player["Status"] == "declined")) {
    $delete = mysqli_prepare($conn, "DELETE FROM players WHERE PlayerID = ?");
    mysqli_stmt_bind_param($delete, "i", $player["PlayerID"]);
    mysqli_stmt_execute($delete);
}

clear_player_cookie();

// The "game over" popup sends ended=1, so the join page says "The game has finished".
// The waiting screen (Phase 14) can also send declined=1 or closed=1.
if (isset($_POST["ended"])) {
    header("Location: index.php?ended=1");
} elseif (isset($_POST["declined"])) {
    header("Location: index.php?declined=1");
} elseif (isset($_POST["closed"])) {
    header("Location: index.php?closed=1");
} else {
    header("Location: index.php?left=1");
}
exit;
