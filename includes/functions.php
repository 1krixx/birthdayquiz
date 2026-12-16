<?php
/*
   functions.php  (goes in the includes folder)  -  Phase 8 and 9 version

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


// =====================================================================
// SCORING AND RANKING (Phases 8 and 9)
// The scoring RULES are all in this one section, so they are easy to change
// when the final rules are confirmed.
// =====================================================================

/*
   normalise_text($text)

   Makes two pieces of typed text easy to compare: removes extra spaces and ignores
   capital letters, so "  Birthday   CAKE " matches "birthday cake".
*/
function normalise_text($text) {
    $text = preg_replace('/\s+/u', ' ', (string)$text);
    if ($text === null) {
        $text = "";
    }
    $text = trim($text);

    if (function_exists("mb_strtolower")) {
        return mb_strtolower($text, "UTF-8");
    }
    return strtolower($text);
}


/*
   score_answer($question, $answer)

   THE SCORING RULE (placeholder). Gives back an array with three values:
     scorable = false if the question has no fixed correct answer (it earns nothing automatically)
     correct  = true if the answer is right
     points   = the points earned (the question's Points if right, otherwise 0)

   Not used yet, because the rules are not decided: speed bonuses and partial credit.
   (answers.AnsweredAt and rooms.QuestionOpenedAt already record the times needed for a speed rule.)
*/
function score_answer($question, $answer) {

    $correct_answer = trim((string)$question["CorrectAnswer"]);

    // No fixed correct answer: nothing to mark
    if ($correct_answer == "") {
        return array("scorable" => false, "correct" => false, "points" => 0);
    }

    $is_correct = false;

    if ($question["QuestionType"] == "choice") {
        // Both are option numbers, for example "2" and "2"
        $is_correct = (trim($answer) === $correct_answer);

    } else {
        // Typed answers: "cake|birthday cake" means either one is right.
        // explode() cuts the text into a list at every | sign.
        foreach (explode("|", $correct_answer) as $possible) {
            if (normalise_text($possible) === normalise_text($answer)) {
                $is_correct = true;
            }
        }
    }

    $points = 0;
    if ($is_correct) {
        $points = (int)$question["Points"];
    }

    return array("scorable" => true, "correct" => $is_correct, "points" => $points);
}


/*
   get_leaderboard($conn, $room_id, $section_id)

   Every player in the room with their total points, best first.
   $section_id = the section whose points should be shown as "+N this section" (0 for none).

   THE TIE RULE (placeholder): players with the same score share the same position,
   and the next position is skipped (1, 2, 2, 4). Tied players are listed A to Z.
*/
function get_leaderboard($conn, $room_id, $section_id) {

    // Total points for each player. LEFT JOIN keeps players who have no answers yet (0 points).
    $stmt = mysqli_prepare($conn, "SELECT players.PlayerID, players.DisplayName, COALESCE(SUM(answers.PointsAwarded), 0) AS Points
                                   FROM players
                                   LEFT JOIN answers ON answers.PlayerID = players.PlayerID
                                   WHERE players.RoomID = ?
                                   GROUP BY players.PlayerID, players.DisplayName
                                   ORDER BY Points DESC, players.DisplayName ASC");
    mysqli_stmt_bind_param($stmt, "i", $room_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // Points earned in just this section
    $section_points = array();
    if ($section_id > 0) {
        $s_stmt = mysqli_prepare($conn, "SELECT answers.PlayerID, SUM(answers.PointsAwarded) AS Points
                                         FROM answers
                                         JOIN questions ON questions.QuestionID = answers.QuestionID
                                         WHERE answers.RoomID = ? AND questions.SectionID = ?
                                         GROUP BY answers.PlayerID");
        mysqli_stmt_bind_param($s_stmt, "ii", $room_id, $section_id);
        mysqli_stmt_execute($s_stmt);
        $s_result = mysqli_stmt_get_result($s_stmt);
        while ($s_row = mysqli_fetch_assoc($s_result)) {
            $section_points[$s_row["PlayerID"]] = (int)$s_row["Points"];
        }
    }

    // Work out each player's position
    $board = array();
    $place = 0;          // 1, 2, 3 ... counting every player
    $rank = 0;           // the position shown (tied players share one)
    $last_points = null;

    while ($row = mysqli_fetch_assoc($result)) {
        $place = $place + 1;
        $points = (int)$row["Points"];

        if ($points !== $last_points) {
            $rank = $place;               // a new score: this player's position is their place
            $last_points = $points;
        }

        $board[] = array(
            "id" => (int)$row["PlayerID"],
            "name" => $row["DisplayName"],
            "points" => $points,
            "rank" => $rank,
            "sectionPoints" => isset($section_points[$row["PlayerID"]]) ? $section_points[$row["PlayerID"]] : 0
        );
    }

    return $board;
}


/*
   board_for_screen($board)

   Prepares a leaderboard to send to a screen: the top 10, without the internal ids.
*/
function board_for_screen($board) {
    $top = array();
    foreach (array_slice($board, 0, 10) as $entry) {
        $top[] = array(
            "rank" => $entry["rank"],
            "name" => $entry["name"],
            "points" => $entry["points"],
            "sectionPoints" => $entry["sectionPoints"]
        );
    }
    return $top;
}


/*
   podium_groups($board)

   Splits the final standings into the PODIUM and everyone else.
   The podium is every player whose position is 1, 2 or 3. Tied players are grouped,
   and a position nobody holds is skipped (if two players tie for 2nd, there is no 3rd).
   The groups come back in REVEAL ORDER: third place first, winner last.
*/
function podium_groups($board) {

    $by_rank = array();
    $others = array();

    foreach ($board as $entry) {
        $person = array("name" => $entry["name"], "points" => $entry["points"]);
        if ($entry["rank"] <= 3) {
            $by_rank[$entry["rank"]][] = $person;     // add to the group for that position
        } else {
            $others[] = array("rank" => $entry["rank"], "name" => $entry["name"], "points" => $entry["points"]);
        }
    }

    krsort($by_rank);          // sort by position, highest number first (3, 2, 1)

    $groups = array();
    foreach ($by_rank as $rank => $people) {
        $groups[] = array("rank" => $rank, "players" => $people);
    }

    return array("groups" => $groups, "others" => $others);
}


/*
   podium_total_steps($parts)

   How many times the host presses "reveal": one for each podium group, plus one to show
   everyone else (only if there is anyone else).
*/
function podium_total_steps($parts) {
    $steps = count($parts["groups"]);
    if (count($parts["others"]) > 0) {
        $steps = $steps + 1;
    }
    return $steps;
}


/*
   ordinal_place($rank)

   1 becomes "1st", 2 becomes "2nd", 3 becomes "3rd".
*/
function ordinal_place($rank) {
    if ($rank == 1) { return "1st"; }
    if ($rank == 2) { return "2nd"; }
    if ($rank == 3) { return "3rd"; }
    return $rank . "th";
}


/*
   results_for_screen($board, $step, $for_host)

   Builds what a screen needs for the winners' reveal. IMPORTANT: for players this contains
   ONLY the places already revealed. The names of places not revealed yet are never sent,
   so nobody can peek at the winner by looking at the data in their browser.
*/
function results_for_screen($board, $step, $for_host) {

    $parts = podium_groups($board);
    $total = podium_total_steps($parts);
    $group_count = count($parts["groups"]);

    $data = array(
        "step" => $step,
        "totalSteps" => $total,
        "groups" => array_slice($parts["groups"], 0, min($step, $group_count)),    // only the revealed ones
        "others" => null,
        "done" => ($step >= $total)
    );

    // "Everyone else" appears on the last step
    if (count($parts["others"]) > 0 && $step >= $group_count + 1) {
        $data["others"] = $parts["others"];
    }

    // The host gets a hint about what the next button will reveal
    if ($for_host) {
        $data["nextLabel"] = "";
        $data["nextNames"] = array();

        if ($step < $group_count) {
            $next = $parts["groups"][$step];
            $data["nextLabel"] = ($next["rank"] == 1) ? "Reveal the winner!" : "Reveal " . ordinal_place($next["rank"]) . " place";
            foreach ($next["players"] as $person) {
                $data["nextNames"][] = $person["name"];
            }
        } elseif ($step < $total) {
            $data["nextLabel"] = "Show everyone else";
        }
    }

    return $data;
}