<?php
/*
   host_results_state.php  (goes in the api folder)  -  Phase 9: the HOST's winners' reveal

   Same as the players' version (only revealed places), plus a hint for the host:
   what the next button will reveal.
*/

include "../includes/session.php";
include "../includes/db.php";
include "../includes/functions.php";

if (!isset($_SESSION["admin_id"])) {
    send_json(array("ok" => false, "reason" => "not_signed_in"));
}
$admin_id = $_SESSION["admin_id"];
session_write_close();

$room_id = 0;
if (isset($_GET["room"])) {
    $room_id = (int)$_GET["room"];
}

$stmt = mysqli_prepare($conn, "SELECT Status, RevealStep FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$room) {
    send_json(array("ok" => false, "reason" => "no_room"));
}

$data = array("ok" => true, "status" => $room["Status"]);

if ($room["Status"] != "results") {
    send_json($data);
}

$board = get_leaderboard($conn, $room_id, 0);
$data = array_merge($data, results_for_screen($board, (int)$room["RevealStep"], true));

send_json($data);
