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
if ($player && $player["Status"] == "lobby") {
    $delete = mysqli_prepare($conn, "DELETE FROM players WHERE PlayerID = ?");
    mysqli_stmt_bind_param($delete, "i", $player["PlayerID"]);
    mysqli_stmt_execute($delete);
}

clear_player_cookie();

// The "game over" popup sends ended=1, so the join page says "The game has finished"
if (isset($_POST["ended"])) {
    header("Location: index.php?ended=1");
} else {
    header("Location: index.php?left=1");
}
exit;
