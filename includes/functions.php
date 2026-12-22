<?php
/*
   functions.php  (goes in the includes folder)  -  Phase 8 and 9 version

   Small helper functions that several pages share.

   A FUNCTION is a named set of instructions. You write it once, then "call" it by name
   whenever you need it. It can receive values (inside the brackets) and give one back
   with return.
*/

// The timing rules (Phase 11): LEAD_IN_SECONDS and so on
include_once __DIR__ . "/gamerules.php";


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
   code_minutes_from_post()   (Phase 14)

   The host chooses how long a room code lasts with a slider named "minutes".
   This reads that number from the form and keeps it between the shortest and longest time
   allowed (see gamerules.php). If the number is missing or is not a number, the default is used.
   Never trust the browser: somebody could send any number, so we check it here on the server.
*/
function code_minutes_from_post() {
    $minutes = CODE_MINUTES_DEFAULT;
    if (isset($_POST["minutes"]) && is_string($_POST["minutes"]) && ctype_digit($_POST["minutes"])) {
        $minutes = (int)$_POST["minutes"];
    }
    if ($minutes < CODE_MINUTES_MIN) {
        $minutes = CODE_MINUTES_MIN;
    }
    if ($minutes > CODE_MINUTES_MAX) {
        $minutes = CODE_MINUTES_MAX;
    }
    return $minutes;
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

    $stmt = mysqli_prepare($conn, "SELECT players.PlayerID, players.RoomID, players.DisplayName, players.JoinStatus,
                                          rooms.RoomCode, rooms.Status
                                   FROM players
                                   JOIN rooms ON players.RoomID = rooms.RoomID
                                   WHERE players.PlayerToken = ?");
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $row = mysqli_fetch_assoc($result);      // the row, or null if the token is not in the database

    // PHASE 14: A player who joined a game that was already running must be accepted by the host.
    // Until then (JoinStatus is "pending"), or after the host said no ("declined"), we change the
    // Status we hand back to the pages. Every page already knows what to do with a Status, so the
    // waiting player is never let into the game by accident:
    //   room is playing + player pending/declined -> Status becomes "pending" / "declined"
    //   room is not playing any more              -> Status becomes "closed" (the request is moot)
    if ($row && $row["JoinStatus"] != "approved") {
        if ($row["Status"] == "playing") {
            $row["Status"] = $row["JoinStatus"];
        } else {
            $row["Status"] = "closed";
        }
    }

    return $row;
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
                                   WHERE RoomID = ? AND JoinStatus = 'approved' AND LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)");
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
                                   WHERE players.RoomID = ? AND players.JoinStatus = 'approved' AND players.LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)");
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
   speed_points($max_points, $time_limit, $elapsed_ms)

   THE SPEED RULE. The sooner a correct answer comes, the more points it earns.
     $max_points = the most the question can give (for example 1000)
     $time_limit = the seconds players have (for example 20)
     $elapsed_ms = how many thousandths of a second passed since the question started

   Whole seconds are counted. In the 1st second the player gets all the points.
   Each second that passes takes away (max_points / time_limit) points.
   With 1000 points and 20 seconds: 1st second 1000, 2nd 950, 3rd 900 ... 20th second 50.
*/
function speed_points($max_points, $time_limit, $elapsed_ms) {

    if ($time_limit < 1) {
        $time_limit = 1;
    }
    if ($elapsed_ms < 0) {
        $elapsed_ms = 0;
    }

    // floor() drops the decimals: 3.7 seconds counts as "the 4th second" (3 seconds used up)
    $seconds_used = (int)floor($elapsed_ms / 1000);

    // Never go below the last second's points (an answer in the grace time counts as the last second)
    if ($seconds_used > $time_limit - 1) {
        $seconds_used = $time_limit - 1;
    }

    return (int)round($max_points * ($time_limit - $seconds_used) / $time_limit);
}


/*
   score_answer($question, $answer, $elapsed_ms)

   THE SCORING RULE. Gives back an array with three values:
     scorable = false if the question has no fixed correct answer (it earns nothing automatically)
     correct  = true if the answer is right
     points   = the points earned: 0 if wrong, otherwise the speed points
   $elapsed_ms is how long the player took. If it is left out (null), a right answer
   earns the full Points of the question.
*/
function score_answer($question, $answer, $elapsed_ms = null) {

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
        foreach (explode("|", $correct_answer) as $possible) {
            if (normalise_text($possible) === normalise_text($answer)) {
                $is_correct = true;
            }
        }
    }

    $points = 0;
    if ($is_correct) {
        if ($elapsed_ms === null || !isset($question["TimeLimit"])) {
            $points = (int)$question["Points"];
        } else {
            $points = speed_points((int)$question["Points"], (int)$question["TimeLimit"], $elapsed_ms);
        }
    }

    return array("scorable" => true, "correct" => $is_correct, "points" => $points);
}


/*
   question_clock($conn, $room_id)

   Reads the clock of the question that is showing. The DATABASE's clock is used (never the
   player's phone), so everyone is measured the same way. Gives back:
     elapsedMs = thousandths of a second since the question started (negative during the countdown)
     timeLimit = seconds allowed
   or null if no question is showing.
*/
function question_clock($conn, $room_id) {
    $stmt = mysqli_prepare($conn, "SELECT TIMESTAMPDIFF(MICROSECOND, rooms.QuestionOpenedAt, NOW(3)) AS Micro, questions.TimeLimit
                                   FROM rooms
                                   JOIN questions ON questions.Position = rooms.CurrentPosition
                                   WHERE rooms.RoomID = ? AND rooms.QuestionOpenedAt IS NOT NULL");
    mysqli_stmt_bind_param($stmt, "i", $room_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$row) {
        return null;
    }
    return array("elapsedMs" => (int)floor($row["Micro"] / 1000), "timeLimit" => (int)$row["TimeLimit"]);
}


/*
   close_if_time_up($conn, $room_id)

   If the question is open and its time (plus the short grace time) has run out, close it.
   Called every time somebody asks for the game state, so no timer is needed on the server.
   "AND QuestionState = 'open'" means it only ever closes a question that is open.
*/
function close_if_time_up($conn, $room_id) {
    $stmt = mysqli_prepare($conn, "UPDATE rooms
                                   JOIN questions ON questions.Position = rooms.CurrentPosition
                                   SET rooms.QuestionState = 'closed'
                                   WHERE rooms.RoomID = ? AND rooms.QuestionState = 'open'
                                   AND TIMESTAMPDIFF(MICROSECOND, rooms.QuestionOpenedAt, NOW(3)) >= (questions.TimeLimit + ?) * 1000000");
    $grace = ANSWER_GRACE_SECONDS;
    mysqli_stmt_bind_param($stmt, "ii", $room_id, $grace);
    mysqli_stmt_execute($stmt);
}


/*
   get_leaderboard($conn, $room_id, $section_id)

   Every player in the room with their total points, best first.
   $section_id = the section whose points should be shown as "+N this section" (0 for none).
   $question_id = the question whose points should be shown as "+N" (the "gain"), 0 for none.

   THE TIE RULE (placeholder): players with the same score share the same position,
   and the next position is skipped (1, 2, 2, 4). Tied players are listed A to Z.
*/
function get_leaderboard($conn, $room_id, $section_id, $question_id = 0) {

    // Total points for each player. LEFT JOIN keeps players who have no answers yet (0 points).
    $stmt = mysqli_prepare($conn, "SELECT players.PlayerID, players.DisplayName, COALESCE(SUM(answers.PointsAwarded), 0) AS Points
                                   FROM players
                                   LEFT JOIN answers ON answers.PlayerID = players.PlayerID
                                   WHERE players.RoomID = ? AND players.JoinStatus = 'approved'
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

    // Points earned on just ONE question (shown as "+N" next to each name)
    $question_points = array();
    if ($question_id > 0) {
        $q_stmt = mysqli_prepare($conn, "SELECT PlayerID, PointsAwarded FROM answers WHERE RoomID = ? AND QuestionID = ?");
        mysqli_stmt_bind_param($q_stmt, "ii", $room_id, $question_id);
        mysqli_stmt_execute($q_stmt);
        $q_result = mysqli_stmt_get_result($q_stmt);
        while ($q_row = mysqli_fetch_assoc($q_result)) {
            $question_points[$q_row["PlayerID"]] = (int)$q_row["PointsAwarded"];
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
            "sectionPoints" => isset($section_points[$row["PlayerID"]]) ? $section_points[$row["PlayerID"]] : 0,
            "gain" => isset($question_points[$row["PlayerID"]]) ? $question_points[$row["PlayerID"]] : 0
        );
    }

    return $board;
}


/*
   board_for_screen($board)

   Prepares a leaderboard to send to a screen: the top $limit players (10 if not said), without the internal ids.
*/
function board_for_screen($board, $limit = 10) {
    $top = array();
    foreach (array_slice($board, 0, $limit) as $entry) {
        $top[] = array(
            "rank" => $entry["rank"],
            "name" => $entry["name"],
            "points" => $entry["points"],
            "sectionPoints" => $entry["sectionPoints"],
            "gain" => $entry["gain"]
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


// =====================================================================
// PHASE 10: THE GAMES, THE ANSWER KEY, HOST REVIEW AND WRITTEN ACTIVITIES
// =====================================================================

/*
   renumber_questions($conn)

   Gives every question its Position (1, 2, 3 ...) again, following the sections' order.
   Questions of a skipped section get no Position (NULL), so the game never reaches them.
   Call it after the host changes the order of the sections or skips one.
*/
function renumber_questions($conn) {

    // Step 1: clear every Position (otherwise two questions could briefly share a number)
    mysqli_query($conn, "UPDATE questions SET Position = NULL");

    // Step 2: the questions of the ACTIVE sections, in the right order
    $result = mysqli_query($conn, "SELECT questions.QuestionID
                                   FROM questions
                                   JOIN sections ON sections.SectionID = questions.SectionID
                                   WHERE sections.Active = 1
                                   ORDER BY sections.SortOrder, sections.SectionID, questions.QuestionID");

    $set = mysqli_prepare($conn, "UPDATE questions SET Position = ? WHERE QuestionID = ?");
    $position = 0;
    while ($row = mysqli_fetch_assoc($result)) {
        $position = $position + 1;
        $question_id = (int)$row["QuestionID"];
        mysqli_stmt_bind_param($set, "ii", $position, $question_id);
        mysqli_stmt_execute($set);
    }
}


/*
   any_room_playing($conn)

   True if a game is running right now. The answer key and the section order cannot be
   changed then, because players are answering from them.
*/
function any_room_playing($conn) {
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM rooms WHERE Status = 'playing'"));
    return ($row["total"] > 0);
}


/*
   over_under_key($stated, $actual, $allow_equal)

   Works out the correct button for an Over or Under statement from the REAL number.
   Buttons: 1 = Under, 2 = Over, 3 = Exactly equal (only if the host switched it on).
   Gives back the option number as text, or "" if there is no valid answer
   (no real number yet, or the real number EQUALS the stated one and "Exactly equal" is off).
   Neither Over nor Under is ever silently accepted for an equal number.
*/
function over_under_key($stated, $actual, $allow_equal) {
    if ($actual === null || $actual === "") {
        return "";
    }
    if ($actual < $stated) {
        return "1";
    }
    if ($actual > $stated) {
        return "2";
    }
    return $allow_equal ? "3" : "";
}


/*
   key_problems($conn)

   Checks the answer key of every ACTIVE section. Gives back a list of problems as
   sentences (an empty list means the game is ready to start).
   Typed sections that are reviewed by the host need no key, so they are not checked.
*/
function key_problems($conn) {
    $problems = array();

    $result = mysqli_query($conn, "SELECT questions.QuestionText, questions.CorrectAnswer, questions.StatedNumber,
                                          questions.ActualNumber, questions.AllowEqual, sections.Title, sections.NeedsReview
                                   FROM questions
                                   JOIN sections ON sections.SectionID = questions.SectionID
                                   WHERE sections.Active = 1
                                   ORDER BY sections.SortOrder, questions.QuestionID");

    while ($row = mysqli_fetch_assoc($result)) {
        if ($row["NeedsReview"] == 1) {
            continue;                       // the host marks these by hand
        }
        $answer = trim((string)$row["CorrectAnswer"]);
        if ($answer == "") {
            if ($row["StatedNumber"] !== null && $row["ActualNumber"] !== null && $row["ActualNumber"] == $row["StatedNumber"]) {
                $problems[] = $row["Title"] . ": \"" . $row["QuestionText"] . "\" - the real number equals the number in the statement. Change the number or switch on \"Exactly equal\".";
            } else {
                $problems[] = $row["Title"] . ": \"" . $row["QuestionText"] . "\" has no answer yet.";
            }
        }
    }
    return $problems;
}


/*
   section_is_confirmed($conn, $room_id, $section_id)

   True if the host has confirmed the review of this section in this room (its scores are locked).
*/
function section_is_confirmed($conn, $room_id, $section_id) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM sectionreviews WHERE RoomID = ? AND SectionID = ?");
    mysqli_stmt_bind_param($stmt, "ii", $room_id, $section_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return ($row["total"] > 0);
}


/*
   section_progress($conn, $section_id, $position)

   Where is this question inside its section? Gives back item (1, 2, 3 ...) and count (how many in the section).
   This is what shows "7 of 12".
*/
function section_progress($conn, $section_id, $position) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total,
                                          SUM(CASE WHEN Position <= ? THEN 1 ELSE 0 END) AS item
                                   FROM questions WHERE SectionID = ? AND Position IS NOT NULL");
    mysqli_stmt_bind_param($stmt, "ii", $position, $section_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return array("item" => (int)$row["item"], "count" => (int)$row["total"]);
}


/*
   send_to_formspree($fields)   (sends to the administrator's form AND the birthday person's form)

   Sends a copy of a written entry to Formspree, which emails it to the host.
   $fields is a list like array("activity" => "Wishes", "name" => "Sam", ...).
   Gives back true if Formspree accepted it, false if not (or if Formspree is switched off).
   A failure NEVER stops the entry being saved: the database copy is the real one.
*/
function send_to_formspree($fields) {

    // The form addresses from config.php. Any that are left empty ("") are skipped.
    $urls = array();
    if (FORMSPREE_URL_ADMIN != "") {
        $urls[] = FORMSPREE_URL_ADMIN;
    }
    if (FORMSPREE_URL_CELEBRATEE != "") {
        $urls[] = FORMSPREE_URL_CELEBRATEE;
    }

    if (count($urls) == 0 || !function_exists("curl_init")) {
        return false;
    }

    // Send the same message to each form, one after the other.
    // One that fails does not stop the other from being tried.
    $any_sent = false;

    foreach ($urls as $url) {

        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($fields));
        curl_setopt($curl, CURLOPT_HTTPHEADER, array("Content-Type: application/json", "Accept: application/json"));
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 3);      // give up quickly: a slow Formspree must not freeze the page
        curl_setopt($curl, CURLOPT_TIMEOUT, 6);
        curl_exec($curl);
        $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($code >= 200 && $code < 300) {
            $any_sent = true;
        }
    }

    // true if at least one of them accepted the message
    return $any_sent;
}


/*
   clean_line($text, $max)

   Cleans a short written answer: trims spaces, joins it onto one line and cuts it to $max characters.
*/
function clean_line($text, $max) {
    $text = preg_replace('/\s+/u', ' ', (string)$text);
    if ($text === null) {
        $text = "";
    }
    $text = trim($text);
    if (function_exists("mb_substr")) {
        return mb_substr($text, 0, $max, "UTF-8");
    }
    return substr($text, 0, $max);
}

/*
   clean_paragraph($text, $max)

   Cleans a longer written answer: keeps the line breaks but trims the ends and cuts it to $max characters.
*/
function clean_paragraph($text, $max) {
    $text = str_replace("\r\n", "\n", (string)$text);
    $text = trim($text);
    if (function_exists("mb_substr")) {
        return mb_substr($text, 0, $max, "UTF-8");
    }
    return substr($text, 0, $max);
}


/*
   written_player($conn)

   Used by the three written-activity pages (written.php, wishes.php, guestbook.php).
   Finds the player from the cookie. A player who is not in a room, or whose room is over,
   is sent back to the join page. Gives back the player's row.
*/
function written_player($conn) {
    $player = get_current_player($conn);

    if (!$player) {
        header("Location: index.php");
        exit;
    }
    // Written activities are open while the room waits, plays, or shows the results
    if (!in_array($player["Status"], array("lobby", "playing", "results"))) {
        header("Location: play.php");        // play.php knows where an ended player belongs
        exit;
    }
    return $player;
}
