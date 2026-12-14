<?php
/*
   functions.php  (goes in the includes folder)  -  Phase 7 version

   Small helper functions that several pages share.

   A FUNCTION is a named set of instructions. You write it once, then "call" it by name
   whenever you need it. It can receive values (inside the brackets) and give one back
   with return.
*/


/*
   make_room_code($conn)

   Makes a new 6-character room code that no other room is using, and gives it back.
   Gives back "" (nothing) if it could not find a free code, which is very unlikely.
*/
function make_room_code($conn) {

    // The letters and numbers a code may use. I left out 0, O, 1, I and L,
    // because they look alike and are easy to mix up when typing a code from a screen.
    $characters = "ABCDEFGHJKMNPQRSTUVWXYZ23456789";
    $last_position = strlen($characters) - 1;      // the last position in the text

    // Try up to 20 times to find a code that is not already taken
    for ($try = 0; $try < 20; $try++) {

        // Build a code one character at a time
        $code = "";
        for ($i = 0; $i < 6; $i++) {
            // random_int(0, $last_position) picks a secure random position.
            // $characters[5] means "the character at position 5" of the text.
            $code = $code . $characters[random_int(0, $last_position)];
        }

        // Is any room already using this code?
        $check = mysqli_prepare($conn, "SELECT RoomID FROM rooms WHERE RoomCode = ?");
        mysqli_stmt_bind_param($check, "s", $code);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) == 0) {
            return $code;       // not used by anyone: hand it back and stop
        }
    }

    return "";                  // could not find a free code
}


/*
   text_length($text)

   Counts the CHARACTERS in a piece of text. (strlen() counts bytes, and an emoji or an
   accented letter takes more than one byte, so strlen() would count them wrongly.)
   Gives back -1 if the text is not valid.
*/
function text_length($text) {
    // preg_match_all counts how many times the pattern matches.
    // "." matches any one character and the "u" at the end means "treat the text as UTF-8".
    $count = preg_match_all('/./us', $text, $matches);

    if ($count === false) {
        return -1;
    }
    return $count;
}


/*
   get_current_player($conn)

   Works out WHICH PLAYER is making this request, with no password and no account.

   When a player joins, we give their browser a long random secret (a "token") in a cookie,
   and we save the same token in the players table. On every later request the browser
   sends the cookie back, and this function looks the token up.

   It gives back the player's row (with their room's code and status), or null if the
   visitor is not a player.
*/
function get_current_player($conn) {

    // No cookie at all: not a player
    if (!isset($_COOKIE["playertoken"])) {
        return null;
    }

    $token = $_COOKIE["playertoken"];

    // A real token is exactly 64 characters made of a-f and 0-9. Anything else is rejected
    // straight away, without even asking the database.
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }

    $stmt = mysqli_prepare($conn, "SELECT players.PlayerID, players.RoomID, players.DisplayName,
                                          rooms.RoomCode, rooms.Status
                                   FROM players
                                   JOIN rooms ON players.RoomID = rooms.RoomID
                                   WHERE players.PlayerToken = ?");
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result);      // the row, or null if the token is not in the database
}


/*
   clear_player_cookie()

   Removes the player's cookie from the browser (by giving it a date in the past).
*/
function clear_player_cookie() {
    setcookie("playertoken", "", array(
        "expires" => time() - 3600,
        "path" => "/"
    ));
}


/*
   send_json($data)

   Used by the pages in the api folder. Sends $data to the browser as JSON and stops.

   JSON is a plain-text way of writing data that JavaScript can read easily,
   for example:  {"ok":true,"count":3,"players":["Ann","Ben","Cy"]}
   json_encode() turns a PHP array into JSON text.
*/
function send_json($data) {
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store");      // tell the browser never to reuse an old answer
    echo json_encode($data);
    exit;
}


/*
   split_options($text)

   The options of a question are stored in ONE piece of text, one option per line.
   This turns that text into a list (an array), skipping empty lines.
   Example: "Red\nBlue\nGreen" becomes the list ["Red", "Blue", "Green"].
*/
function split_options($text) {
    // preg_split cuts the text at every line break (Windows, Mac or Linux style)
    $lines = preg_split('/\r\n|\r|\n/', trim((string)$text));
    $options = array();

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line != "") {
            $options[] = $line;       // add it to the end of the list
        }
    }
    return $options;
}


/*
   count_active_players($conn, $room_id)

   How many players are connected right now? That means: seen in the last 30 seconds.
*/
function count_active_players($conn, $room_id) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM players
                                   WHERE RoomID = ? AND LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)");
    mysqli_stmt_bind_param($stmt, "i", $room_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return (int)$row["total"];
}


/*
   count_answered_active($conn, $room_id, $question_id)

   Of the players connected right now, how many have already answered this question?
*/
function count_answered_active($conn, $room_id, $question_id) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total
                                   FROM players
                                   JOIN answers ON answers.PlayerID = players.PlayerID AND answers.QuestionID = ?
                                   WHERE players.RoomID = ? AND players.LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)");
    mysqli_stmt_bind_param($stmt, "ii", $question_id, $room_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return (int)$row["total"];
}