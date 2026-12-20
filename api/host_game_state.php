<?php
/*
   host_game_state.php  (goes in the api folder)  -  Phase 7: what the HOST's game screen asks for

   Only the signed-in host who OWNS the room gets an answer.
   Unlike the players' version, this one includes the correct answer, for the host to read.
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
$stmt = mysqli_prepare($conn, "SELECT Status, CurrentPosition, QuestionState FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$room) {
    send_json(array("ok" => false, "reason" => "no_room"));
}

$total_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM questions WHERE Position IS NOT NULL"));
$position = (int)$room["CurrentPosition"];

$data = array(
    "ok" => true,
    "status" => $room["Status"],
    "state" => $room["QuestionState"],
    "position" => $position,
    "total" => (int)$total_row["total"],
    "question" => null,
    "hasNext" => false,
    "sectionEnd" => false,
    "needsReview" => false,       // is this a section the host marks by hand?
    "confirmed" => false,         // has the host confirmed that review?
    "pendingReview" => 0,         // typed answers still waiting for the host
    "leaderboard" => null,
    "activeCount" => count_active_players($conn, $room_id),
    "answeredCount" => 0,
    "waitingOn" => array()
);

// Is there a question after the current one?
$next_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM questions WHERE Position > ?");
mysqli_stmt_bind_param($next_stmt, "i", $position);
mysqli_stmt_execute($next_stmt);
$next_row = mysqli_fetch_assoc(mysqli_stmt_get_result($next_stmt));
$data["hasNext"] = ($next_row["total"] > 0);

if ($position > 0) {

    $q_stmt = mysqli_prepare($conn, "SELECT questions.QuestionID, questions.QuestionType, questions.QuestionText,
                                            questions.Options, questions.CorrectAnswer, questions.SectionID, sections.Title,
                                            sections.NeedsReview
                                     FROM questions
                                     JOIN sections ON questions.SectionID = sections.SectionID
                                     WHERE questions.Position = ?");
    mysqli_stmt_bind_param($q_stmt, "i", $position);
    mysqli_stmt_execute($q_stmt);
    $question = mysqli_fetch_assoc(mysqli_stmt_get_result($q_stmt));

    if ($question) {
        $options = split_options($question["Options"]);

        // The correct answer as TEXT the host can read. For a "choice" question the stored
        // value is the option's number, so we look up that option's words.
        $correct = (string)$question["CorrectAnswer"];
        if ($question["QuestionType"] == "choice" && ctype_digit($correct) && $correct >= 1 && $correct <= count($options)) {
            $correct = $options[(int)$correct - 1];
        }

        $data["question"] = array(
            "id" => (int)$question["QuestionID"],
            "type" => $question["QuestionType"],
            "text" => $question["QuestionText"],
            "section" => $question["Title"],
            "options" => $options,
            "correct" => $correct
        );

        // "7 of 12" inside the section
        $progress = section_progress($conn, $question["SectionID"], $position);
        $data["item"] = $progress["item"];
        $data["itemCount"] = $progress["count"];
        $data["sectionId"] = (int)$question["SectionID"];

        // Is this a section the host must review? How many answers are still waiting?
        if ($question["NeedsReview"] == 1) {
            $data["needsReview"] = true;
            $data["confirmed"] = section_is_confirmed($conn, $room_id, $question["SectionID"]);

            $p_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total
                                             FROM answers JOIN questions ON questions.QuestionID = answers.QuestionID
                                             WHERE answers.RoomID = ? AND questions.SectionID = ? AND answers.ReviewStatus = 'pending'");
            mysqli_stmt_bind_param($p_stmt, "ii", $room_id, $question["SectionID"]);
            mysqli_stmt_execute($p_stmt);
            $p_row = mysqli_fetch_assoc(mysqli_stmt_get_result($p_stmt));
            $data["pendingReview"] = (int)$p_row["total"];
        }

        $data["answeredCount"] = count_answered_active($conn, $room_id, $question["QuestionID"]);

        // Is this the LAST question of its section? (Then the leaderboard comes next.)
        $sec_stmt = mysqli_prepare($conn, "SELECT SectionID FROM questions WHERE Position > ? ORDER BY Position LIMIT 1");
        mysqli_stmt_bind_param($sec_stmt, "i", $position);
        mysqli_stmt_execute($sec_stmt);
        $following = mysqli_fetch_assoc(mysqli_stmt_get_result($sec_stmt));
        $data["sectionEnd"] = (!$following || $following["SectionID"] != $question["SectionID"]);

        // The leaderboard for the host's screen (top 10)
        if ($room["QuestionState"] == "leaderboard") {
            $board = get_leaderboard($conn, $room_id, $question["SectionID"]);
            $data["leaderboard"] = board_for_screen($board);
            $data["playerTotal"] = count($board);
        }

        // WHO HAS NOT ANSWERED YET? Connected players with no answer to this question.
        $w_stmt = mysqli_prepare($conn, "SELECT DisplayName FROM players
                                         WHERE RoomID = ? AND LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)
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
