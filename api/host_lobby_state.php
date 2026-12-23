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
function lobby_names($conn, $room_id) {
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
    return $names;
}

$names = lobby_names($conn, $room_id);

// LONG POLLING (Phase 15): the page sends the fingerprint it already has (since=...).
// If nothing changed, we wait (up to HOST_WAIT_SECONDS) and answer the moment somebody joins or leaves,
// or the room's stage changes. This is why the host sees a new player straight away.
$fp = md5($room["Status"] . "|" . implode("\n", $names));
$since = (isset($_GET["since"]) && is_string($_GET["since"])) ? $_GET["since"] : "";

if (isset($_GET["wait"]) && $_GET["wait"] === "1" && $since !== "" && $since === $fp) {

    $max_wait = HOST_WAIT_SECONDS;
    if (isset($_GET["max"]) && ctype_digit((string)$_GET["max"]) && (int)$_GET["max"] >= 1 && (int)$_GET["max"] < HOST_WAIT_SECONDS) {
        $max_wait = (int)$_GET["max"];
    }
    set_time_limit($max_wait + 15);

    $deadline = microtime(true) + $max_wait;
    while ($since === $fp && microtime(true) < $deadline) {
        usleep(150000);
        $status_stmt = mysqli_prepare($conn, "SELECT Status, TIMESTAMPDIFF(SECOND, NOW(), ExpiresAt) AS SecondsLeft FROM rooms WHERE RoomID = ?");
        mysqli_stmt_bind_param($status_stmt, "i", $room_id);
        mysqli_stmt_execute($status_stmt);
        $fresh = mysqli_fetch_assoc(mysqli_stmt_get_result($status_stmt));
        if ($fresh) {
            $room = $fresh;
        }
        $names = lobby_names($conn, $room_id);
        $fp = md5($room["Status"] . "|" . implode("\n", $names));
    }
}

send_json(array(
    "ok" => true,
    "fp" => $fp,
    "status" => $room["Status"],
    "secondsLeft" => (int)$room["SecondsLeft"],
    "count" => count($names),
    "players" => $names
));
