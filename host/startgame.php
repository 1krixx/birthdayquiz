<?php
/*
   startgame.php  (goes in the host folder)  -  Phase 6

   Shows nothing. The "Start game" button on the room page sends the host here.
   The server checks everything again (hiding or showing a button is NOT security),
   and only then changes the room from "lobby" to "playing".
*/

include "../includes/host_check.php";     // only a signed-in host
include "../includes/db.php";

// Only the button (a POST request) does anything
if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["room_id"])) {
    header("Location: dashboard.php");
    exit;
}

$admin_id = $_SESSION["admin_id"];
$room_id = (int)$_POST["room_id"];

// 1) Is this the host's OWN room?
$stmt = mysqli_prepare($conn, "SELECT Status FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$room = mysqli_fetch_assoc($result);

if (!$room) {
    header("Location: dashboard.php");
    exit;
}

// 2) Is it still waiting for the game to start? If not (already started, or closed),
//    just go to the room page, which sends the host to the right place.
if ($room["Status"] != "lobby") {
    header("Location: room.php?id=" . $room_id);
    exit;
}

// 3) Is anybody here? Count the players seen in the last 30 seconds.
$count_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM players
                                     WHERE RoomID = ? AND LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)");
mysqli_stmt_bind_param($count_stmt, "i", $room_id);
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$count_row = mysqli_fetch_assoc($count_result);

if ($count_row["total"] == 0) {
    header("Location: room.php?id=" . $room_id . "&error=noplayers");
    exit;
}

// 4) START THE GAME.
// "AND Status = 'lobby'" makes the change happen only once, even if the host double-clicks:
// the second click finds the room already "playing" and changes nothing.
// From now on index.php refuses new players, because it only lets people into a "lobby" room.
$start = mysqli_prepare($conn, "UPDATE rooms SET Status = 'playing', StartedAt = NOW()
                                WHERE RoomID = ? AND AdminID = ? AND Status = 'lobby'");
mysqli_stmt_bind_param($start, "ii", $room_id, $admin_id);
mysqli_stmt_execute($start);

header("Location: game.php?id=" . $room_id);
exit;
