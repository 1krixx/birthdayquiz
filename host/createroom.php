<?php
/*
   createroom.php  (goes in the host folder)  -  Phase 3

   Shows nothing. The "Create a room" button on the dashboard sends the host here.
   It makes a new room with a fresh code, then sends the host to the room page.
   (Phase 14: the host chooses how long the code lasts with the slider on the dashboard:
    from 15 minutes up to 5 hours.)
*/

include "../includes/host_check.php";     // only a signed-in host
include "../includes/db.php";
include "../includes/functions.php";

// This page only does its job when the button was clicked (a POST request).
// If someone just types its address, send them to the dashboard.
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: dashboard.php");
    exit;
}

$admin_id = $_SESSION["admin_id"];

// A host can only have ONE open room at a time. If they already have one, go to it
// instead of making a second one.
$existing = mysqli_prepare($conn, "SELECT RoomID FROM rooms
                                   WHERE AdminID = ? AND (Status = 'playing' OR (Status = 'lobby' AND ExpiresAt > NOW()))
                                   ORDER BY RoomID DESC LIMIT 1");
mysqli_stmt_bind_param($existing, "i", $admin_id);
mysqli_stmt_execute($existing);
$existing_result = mysqli_stmt_get_result($existing);
$existing_room = mysqli_fetch_assoc($existing_result);

if ($existing_room) {
    header("Location: room.php?id=" . $existing_room["RoomID"]);
    exit;
}

// PHASE 16: the "Open the party room" button sends party=1. The party room always uses the SAME code
// (PARTY_ROOM_CODE in gamerules.php), so the printed QR code keeps working party after party.
$is_party = (isset($_POST["party"]) && $_POST["party"] === "1");

if ($is_party) {
    $code = PARTY_ROOM_CODE;

    // A code can only belong to ONE room (the database insists). So the room that used the party code
    // last time (finished, closed or expired) is given a normal random code. Its players and results stay.
    // We never touch a room that is still running.
    $old = mysqli_prepare($conn, "SELECT RoomID, Status FROM rooms WHERE RoomCode = ?");
    mysqli_stmt_bind_param($old, "s", $code);
    mysqli_stmt_execute($old);
    $old_room = mysqli_fetch_assoc(mysqli_stmt_get_result($old));

    if ($old_room) {
        if ($old_room["Status"] == "playing") {
            header("Location: dashboard.php?error=1");      // somebody's game is still running with this code
            exit;
        }
        $spare_code = make_room_code($conn);
        if ($spare_code == "") {
            header("Location: dashboard.php?error=1");
            exit;
        }
        // An old lobby that is still waiting is closed, so it can not be joined by its new code
        $archive = mysqli_prepare($conn, "UPDATE rooms SET RoomCode = ?,
                                          Status = IF(Status = 'lobby', 'closed', Status) WHERE RoomID = ?");
        mysqli_stmt_bind_param($archive, "si", $spare_code, $old_room["RoomID"]);
        mysqli_stmt_execute($archive);
    }

} else {
    // Ask the helper function (functions.php) for a free code
    $code = make_room_code($conn);
}

if ($code == "") {
    header("Location: dashboard.php?error=1");
    exit;
}

// How many minutes should the code last? The slider sends a number; this keeps it between
// the shortest and longest time allowed (15 minutes to 5 hours).
$minutes = code_minutes_from_post();

// Save the room. NOW() and DATE_ADD(NOW(), INTERVAL ? MINUTE) are worked out by the
// DATABASE's own clock, so the expiry time is always right, whatever time zone PHP uses.
$insert = mysqli_prepare($conn, "INSERT INTO rooms (AdminID, RoomCode, Status, CreatedAt, ExpiresAt)
                                 VALUES (?, ?, 'lobby', NOW(), DATE_ADD(NOW(), INTERVAL ? MINUTE))");
mysqli_stmt_bind_param($insert, "isi", $admin_id, $code, $minutes);
mysqli_stmt_execute($insert);

// The database gave the new room its number. Ask for it, then go to the room page.
$room_id = mysqli_insert_id($conn);
header("Location: room.php?id=" . $room_id);
exit;
