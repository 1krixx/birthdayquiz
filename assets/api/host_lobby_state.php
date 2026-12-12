<?php
/*
   host_lobby_state.php  (goes in the api folder)  -  Phase 5: what the HOST's room page asks for

   The host's room page asks this file every 2 seconds:
   "who is in my room, and what is the room's status?"
   Only the signed-in host who OWNS the room gets an answer.
*/

include "../includes/session.php";
include "../includes/db.php";
include "../includes/functions.php";

// Host-only: the session must hold a signed-in host
if (!isset($_SESSION["admin_id"])) {
    send_json(array("ok" => false, "reason" => "not_signed_in"));
}
$admin_id = $_SESSION["admin_id"];

// A session file is locked while a page uses it, so other requests from the same host
// would have to wait in line. We are finished reading it, so release it straight away.
session_write_close();

// Which room? It comes in the address: host_lobby_state.php?room=3
$room_id = 0;
if (isset($_GET["room"])) {
    $room_id = (int)$_GET["room"];
}

// Does this room exist AND belong to this host?
$stmt = mysqli_prepare($conn, "SELECT Status, TIMESTAMPDIFF(SECOND, NOW(), ExpiresAt) AS SecondsLeft
                               FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$room = mysqli_fetch_assoc($result);

if (!$room) {
    send_json(array("ok" => false, "reason" => "no_room"));
}

// The players who are here right now (seen in the last 30 seconds)
$players_stmt = mysqli_prepare($conn, "SELECT DisplayName FROM players
                                       WHERE RoomID = ? AND LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)
                                       ORDER BY JoinedAt, PlayerID");
mysqli_stmt_bind_param($players_stmt, "i", $room_id);
mysqli_stmt_execute($players_stmt);
$players_result = mysqli_stmt_get_result($players_stmt);

$names = array();
while ($row = mysqli_fetch_assoc($players_result)) {
    $names[] = $row["DisplayName"];
}

send_json(array(
    "ok" => true,
    "status" => $room["Status"],
    "secondsLeft" => (int)$room["SecondsLeft"],
    "count" => count($names),
    "players" => $names
));
