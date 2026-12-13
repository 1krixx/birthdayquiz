<?php
/*
   createroom.php  (goes in the host folder)  -  Phase 3

   Shows nothing. The "Create a room" button on the dashboard sends the host here.
   It makes a new room with a fresh code that lasts 15 minutes, then sends the host
   to the room page.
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

// Ask the helper function (functions.php) for a free code
$code = make_room_code($conn);

if ($code == "") {
    header("Location: dashboard.php?error=1");
    exit;
}

// Save the room. NOW() and DATE_ADD(NOW(), INTERVAL 15 MINUTE) are worked out by the
// DATABASE's own clock, so the expiry time is always right, whatever time zone PHP uses.
$insert = mysqli_prepare($conn, "INSERT INTO rooms (AdminID, RoomCode, Status, CreatedAt, ExpiresAt)
                                 VALUES (?, ?, 'lobby', NOW(), DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
mysqli_stmt_bind_param($insert, "is", $admin_id, $code);
mysqli_stmt_execute($insert);

// The database gave the new room its number. Ask for it, then go to the room page.
$room_id = mysqli_insert_id($conn);
header("Location: room.php?id=" . $room_id);
exit;