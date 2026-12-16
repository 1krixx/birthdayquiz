<?php
/*
   results_state.php  (goes in the api folder)  -  Phase 9: the PLAYER's winners' reveal

   Sends ONLY the places the host has already revealed. The names of the places still
   hidden are never sent, so nobody can peek at the winner in their browser.
*/

include "../includes/db.php";
include "../includes/functions.php";

$player = get_current_player($conn);
if (!$player) {
    send_json(array("ok" => false, "reason" => "not_joined"));
}

// HEARTBEAT
$beat = mysqli_prepare($conn, "UPDATE players SET LastSeen = NOW() WHERE PlayerID = ?");
mysqli_stmt_bind_param($beat, "i", $player["PlayerID"]);
mysqli_stmt_execute($beat);

$data = array("ok" => true, "status" => $player["Status"]);

// Only a room in its results stage has anything to reveal
if ($player["Status"] != "results") {
    send_json($data);
}

$stmt = mysqli_prepare($conn, "SELECT RevealStep FROM rooms WHERE RoomID = ?");
mysqli_stmt_bind_param($stmt, "i", $player["RoomID"]);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$board = get_leaderboard($conn, $player["RoomID"], 0);
$data = array_merge($data, results_for_screen($board, (int)$room["RevealStep"], false));

// A player's own final position is shown only when EVERYTHING has been revealed
$data["you"] = null;
if ($data["done"]) {
    foreach ($board as $entry) {
        if ($entry["id"] == $player["PlayerID"]) {
            $data["you"] = array("name" => $entry["name"], "rank" => $entry["rank"], "points" => $entry["points"]);
        }
    }
}

send_json($data);
