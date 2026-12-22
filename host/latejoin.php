<?php
/*
   latejoin.php  (goes in the host folder)  -  Phase 14

   The host's Accept / Decline buttons for a player who joined while the game was running.
   The buttons are in the popup on the host's game screen (assets/js/hostgame.js sends the choice here).
   It answers with JSON:  {"ok":true}  or  {"ok":false,"reason":"..."}

   Only the signed-in host who OWNS the room can do this, and only to a player in THAT room who is
   still waiting ("pending").
*/

include "../includes/session.php";
include "../includes/db.php";
include "../includes/functions.php";

if (!isset($_SESSION["admin_id"])) {
    send_json(array("ok" => false, "reason" => "not_signed_in"));
}
$admin_id = $_SESSION["admin_id"];
session_write_close();

// Only buttons (POST requests) do anything
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    send_json(array("ok" => false, "reason" => "bad_request"));
}

$room_id = isset($_POST["room_id"]) ? (int)$_POST["room_id"] : 0;
$player_id = isset($_POST["player_id"]) ? (int)$_POST["player_id"] : 0;
$action = isset($_POST["action"]) ? $_POST["action"] : "";

if ($action != "accept" && $action != "decline") {
    send_json(array("ok" => false, "reason" => "bad_request"));
}

// The room must belong to this host and must be running
$stmt = mysqli_prepare($conn, "SELECT Status FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$room) {
    send_json(array("ok" => false, "reason" => "no_room"));
}
if ($room["Status"] != "playing") {
    send_json(array("ok" => false, "reason" => "not_playing"));
}

// "accept" lets the player in. "decline" marks them declined: the player's screen notices it,
// tells them, and removes them (leave.php).
$new_status = ($action == "accept") ? "approved" : "declined";

// AND JoinStatus = 'pending' means a player who is already in can never be thrown out by this page.
$update = mysqli_prepare($conn, "UPDATE players SET JoinStatus = ?
                                 WHERE PlayerID = ? AND RoomID = ? AND JoinStatus = 'pending'");
mysqli_stmt_bind_param($update, "sii", $new_status, $player_id, $room_id);
mysqli_stmt_execute($update);

if (mysqli_stmt_affected_rows($update) < 1) {
    // Somebody (maybe this host in another tab) already answered, or the player left
    send_json(array("ok" => false, "reason" => "not_waiting"));
}

send_json(array("ok" => true));
