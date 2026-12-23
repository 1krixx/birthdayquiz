<?php
/*
   host_game_state.php  (goes in the api folder)  -  Phase 11: what the HOST's game screen asks for

   Only the signed-in host who OWNS the room gets an answer.
   The correct answer is NOT sent while the question is open or closed. It is sent only after
   the host presses "Reveal answer", so a screen shared with the room cannot spoil it.
*/

include "../includes/session.php";
include "../includes/db.php";
include "../includes/functions.php";

if (!isset($_SESSION["admin_id"])) {
    send_json(array("ok" => false, "reason" => "not_signed_in"));
}
$admin_id = $_SESSION["admin_id"];
session_write_close();      // finished with the session: let the host's other clicks through

$room_id = 0;
if (isset($_GET["room"])) {
    $room_id = (int)$_GET["room"];
}

// The room must exist AND belong to this host
$stmt = mysqli_prepare($conn, "SELECT Status FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
    send_json(array("ok" => false, "reason" => "no_room"));
}

// If the time has run out, close the question first
close_if_time_up($conn, $room_id);

// ---------------------------------------------------------------------
// LONG POLLING (Phase 15)
// The fingerprint is a short code that changes whenever anything the host screen shows changes:
// the room's stage, the number of answers, who is connected, who is waiting to join.
// The page sends back the fingerprint it already has (since=...). If nothing changed we do NOT
// answer yet: we look again every 0.15 seconds and answer the moment the fingerprint is different
// (or after HOST_WAIT_SECONDS, so the page still hears from us regularly).
// ---------------------------------------------------------------------
function host_fingerprint($conn, $room_id) {
    $stmt = mysqli_prepare($conn, "SELECT r.Status, r.QuestionState, r.CurrentPosition, r.RevealStep, r.SkippedFrom,
        (SELECT COUNT(*) FROM answers a WHERE a.RoomID = r.RoomID
            AND a.QuestionID = (SELECT q.QuestionID FROM questions q WHERE q.Position = r.CurrentPosition)) AS Answered,
        (SELECT COUNT(*) FROM players p WHERE p.RoomID = r.RoomID AND p.JoinStatus = 'approved'
            AND p.LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)) AS Active,
        (SELECT GROUP_CONCAT(p2.PlayerID ORDER BY p2.PlayerID) FROM players p2 WHERE p2.RoomID = r.RoomID
            AND p2.JoinStatus = 'pending' AND p2.LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)) AS Pending
        FROM rooms r WHERE r.RoomID = ?");
    mysqli_stmt_bind_param($stmt, "i", $room_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $row ? md5(implode("|", $row)) : "";
}

$fp = host_fingerprint($conn, $room_id);

$since = (isset($_GET["since"]) && is_string($_GET["since"])) ? $_GET["since"] : "";
if (isset($_GET["wait"]) && $_GET["wait"] === "1" && $since !== "" && $since === $fp) {

    // Normally HOST_WAIT_SECONDS. (?max=2 lets a test use a shorter wait.)
    $max_wait = HOST_WAIT_SECONDS;
    if (isset($_GET["max"]) && ctype_digit((string)$_GET["max"]) && (int)$_GET["max"] >= 1 && (int)$_GET["max"] < HOST_WAIT_SECONDS) {
        $max_wait = (int)$_GET["max"];
    }
    set_time_limit($max_wait + 15);       // PHP normally stops a page after 30 seconds

    $deadline = microtime(true) + $max_wait;
    while ($since === $fp && microtime(true) < $deadline) {
        usleep(150000);                              // 0.15 seconds
        close_if_time_up($conn, $room_id);           // a time-out must be noticed straight away too
        $fp = host_fingerprint($conn, $room_id);
    }
}

// Read the room again (it may have just changed)
$stmt = mysqli_prepare($conn, "SELECT Status, CurrentPosition, QuestionState, SkippedFrom, RoomCode,
                                      TIMESTAMPDIFF(SECOND, NOW(), ExpiresAt) AS CodeSecondsLeft
                               FROM rooms WHERE RoomID = ?");
mysqli_stmt_bind_param($stmt, "i", $room_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$total_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM questions WHERE Position IS NOT NULL"));
$position = (int)$room["CurrentPosition"];

$data = array(
    "ok" => true,
    "fp" => $fp,                           // the fingerprint (Phase 15): the page sends it back as since=
    "status" => $room["Status"],
    "state" => $room["QuestionState"],     // ready, open, closed or revealed
    "position" => $position,
    "total" => (int)$total_row["total"],
    "question" => null,
    "hasNext" => false,
    "skippedFrom" => (($room["SkippedFrom"] !== null && $room["QuestionState"] == "open") ? (int)$room["SkippedFrom"] : null),
    "timeLimit" => 0,
    "msLeft" => 0,
    "startsInMs" => 0,
    "leaderboard" => null,
    "counts" => null,
    "activeCount" => count_active_players($conn, $room_id),
    "answeredCount" => 0,
    "waitingOn" => array(),
    "roomCode" => $room["RoomCode"],                          // Phase 14: shown on the game screen
    "codeSecondsLeft" => max(0, (int)$room["CodeSecondsLeft"]),   // how long new players can still join
    "pending" => array()                                      // Phase 14: people asking to join (see below)
);

// PHASE 14: PEOPLE WAITING FOR THE HOST'S ANSWER (they joined while the game was running).
// Only people still on their waiting page (seen in the last 30 seconds) are listed.
if ($room["Status"] == "playing") {
    $p_stmt = mysqli_prepare($conn, "SELECT PlayerID, DisplayName FROM players
                                     WHERE RoomID = ? AND JoinStatus = 'pending'
                                     AND LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)
                                     ORDER BY JoinedAt, PlayerID");
    mysqli_stmt_bind_param($p_stmt, "i", $room_id);
    mysqli_stmt_execute($p_stmt);
    $p_result = mysqli_stmt_get_result($p_stmt);
    while ($p_row = mysqli_fetch_assoc($p_result)) {
        $data["pending"][] = array("id" => (int)$p_row["PlayerID"], "name" => $p_row["DisplayName"]);
    }
}

// Is there a question after the current one?
$next_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM questions WHERE Position > ?");
mysqli_stmt_bind_param($next_stmt, "i", $position);
mysqli_stmt_execute($next_stmt);
$next_row = mysqli_fetch_assoc(mysqli_stmt_get_result($next_stmt));
$data["hasNext"] = ($next_row["total"] > 0);

if ($position > 0) {

    $q_stmt = mysqli_prepare($conn, "SELECT questions.QuestionID, questions.QuestionType, questions.QuestionText,
                                            questions.Options, questions.CorrectAnswer, questions.SectionID,
                                            questions.TimeLimit, sections.Title, sections.Instructions
                                     FROM questions
                                     JOIN sections ON questions.SectionID = sections.SectionID
                                     WHERE questions.Position = ?");
    mysqli_stmt_bind_param($q_stmt, "i", $position);
    mysqli_stmt_execute($q_stmt);
    $question = mysqli_fetch_assoc(mysqli_stmt_get_result($q_stmt));

    if ($question) {
        $options = split_options($question["Options"]);

        $data["question"] = array(
            "id" => (int)$question["QuestionID"],
            "type" => $question["QuestionType"],
            "text" => $question["QuestionText"],
            "section" => $question["Title"],
            "instructions" => (string)$question["Instructions"],
            "options" => $options,
            "correct" => ""         // filled in below, ONLY after the reveal
        );

        // "7 of 12" inside the section
        $progress = section_progress($conn, $question["SectionID"], $position);
        $data["item"] = $progress["item"];
        $data["itemCount"] = $progress["count"];

        // THE CLOCK
        $data["timeLimit"] = (int)$question["TimeLimit"];
        $clock = question_clock($conn, $room_id);
        if ($clock && $room["QuestionState"] == "open") {
            if ($clock["elapsedMs"] < 0) {
                $data["startsInMs"] = -$clock["elapsedMs"];
                $data["msLeft"] = $clock["timeLimit"] * 1000;
            } else {
                $data["msLeft"] = max(0, $clock["timeLimit"] * 1000 - $clock["elapsedMs"]);
            }
        }

        $data["answeredCount"] = count_answered_active($conn, $room_id, $question["QuestionID"]);

        // AFTER THE REVEAL: the correct answer, how many chose each option, and the leaderboard
        if ($room["QuestionState"] == "revealed") {

            $correct = (string)$question["CorrectAnswer"];
            if ($question["QuestionType"] == "choice" && ctype_digit($correct) && $correct >= 1 && $correct <= count($options)) {
                $correct = $options[(int)$correct - 1];
            }
            $data["question"]["correct"] = $correct;

            // How many players chose each option (choice questions only)
            if ($question["QuestionType"] == "choice") {
                $counts = array();
                for ($i = 0; $i < count($options); $i++) {
                    $counts[] = 0;
                }
                $c_stmt = mysqli_prepare($conn, "SELECT AnswerText, COUNT(*) AS total FROM answers
                                                 WHERE RoomID = ? AND QuestionID = ? GROUP BY AnswerText");
                mysqli_stmt_bind_param($c_stmt, "ii", $room_id, $question["QuestionID"]);
                mysqli_stmt_execute($c_stmt);
                $c_result = mysqli_stmt_get_result($c_stmt);
                while ($c_row = mysqli_fetch_assoc($c_result)) {
                    $index = (int)$c_row["AnswerText"] - 1;
                    if ($index >= 0 && $index < count($counts)) {
                        $counts[$index] = (int)$c_row["total"];
                    }
                }
                $data["counts"] = $counts;
            }

            // The leaderboard for the host's screen (top 10, in descending order of points)
            $board = get_leaderboard($conn, $room_id, 0, $question["QuestionID"]);
            $data["leaderboard"] = board_for_screen($board, 10);
            $data["playerTotal"] = count($board);
        }

        // WHO HAS NOT ANSWERED YET? Connected players with no answer to this question.
        $w_stmt = mysqli_prepare($conn, "SELECT DisplayName FROM players
                                         WHERE RoomID = ? AND JoinStatus = 'approved' AND LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)
                                         AND NOT EXISTS (SELECT 1 FROM answers
                                                         WHERE answers.PlayerID = players.PlayerID AND answers.QuestionID = ?)
                                         ORDER BY JoinedAt, PlayerID");
        mysqli_stmt_bind_param($w_stmt, "ii", $room_id, $question["QuestionID"]);
        mysqli_stmt_execute($w_stmt);
        $w_result = mysqli_stmt_get_result($w_stmt);
        while ($w_row = mysqli_fetch_assoc($w_result)) {
            $data["waitingOn"][] = $w_row["DisplayName"];
        }
    }
}

send_json($data);
