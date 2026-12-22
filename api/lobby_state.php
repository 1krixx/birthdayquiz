<?php
/*
   lobby_state.php  (goes in the api folder)  -  Phase 5: what a PLAYER's lobby asks for

   Not a page people look at. The player's lobby page asks this file "what is happening
   in my room?" every 2 seconds, and gets the answer as JSON.

   It also records that the player is still here (the "heartbeat").
*/

include "../includes/db.php";
include "../includes/functions.php";

// WHO IS ASKING? The secret token in the cookie tells us.
$player = get_current_player($conn);

if (!$player) {
    // Not in any room (or removed). The page reacts to ok = false by going back to the join page.
    send_json(array("ok" => false, "reason" => "not_joined"));
}

// HEARTBEAT: note that this player is still here right now
$beat = mysqli_prepare($conn, "UPDATE players SET LastSeen = NOW() WHERE PlayerID = ?");
mysqli_stmt_bind_param($beat, "i", $player["PlayerID"]);
mysqli_stmt_execute($beat);

// WHO IS IN THE ROOM? Only players seen in the last 30 seconds count as "here".
// A player who closes the page drops off the list about 30 seconds later,
// and comes straight back if they reopen the page (their row is never deleted).
$stmt = mysqli_prepare($conn, "SELECT DisplayName FROM players
                               WHERE RoomID = ? AND LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)
                               ORDER BY JoinedAt, PlayerID");
mysqli_stmt_bind_param($stmt, "i", $player["RoomID"]);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$names = array();
while ($row = mysqli_fetch_assoc($result)) {
    $names[] = $row["DisplayName"];       // add the name to the end of the list
}

send_json(array(
    "ok" => true,
    "you" => $player["DisplayName"],
    "roomCode" => $player["RoomCode"],
    "status" => $player["Status"],
    "count" => count($names),
    "players" => $names
));
