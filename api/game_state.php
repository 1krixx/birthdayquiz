<?php
/*
   game_state.php  (goes in the api folder)  -  Phase 7: what a PLAYER's game screen asks for

   Answers the question "what is the game doing right now?" as JSON.
   IMPORTANT: this file never sends the correct answer. Players must not be able to read it.
*/

include "../includes/db.php";
include "../includes/functions.php";
include_once "../includes/config.php";

// WHO IS ASKING? The secret token in the cookie tells us.
$player = get_current_player($conn);

if (!$player) {
    send_json(array("ok" => false, "reason" => "not_joined"));
}

// HEARTBEAT: this player is still here
$beat = mysqli_prepare($conn, "UPDATE players SET LastSeen = NOW() WHERE PlayerID = ?");
mysqli_stmt_bind_param($beat, "i", $player["PlayerID"]);
mysqli_stmt_execute($beat);

$room_id = $player["RoomID"];

// The basic answer. If the game is not running, this is all the page needs
// (play.js moves the player to the right page when the status is not "playing").
$data = array(
    "ok" => true,
    "status" => $player["Status"],
    "you" => $player["DisplayName"]
);

if ($player["Status"] != "playing") {
    send_json($data);
}

// If the time has run out, close the question first (so everybody sees the same state)
close_if_time_up($conn, $room_id);

// WHERE IS THE GAME UP TO?
$stmt = mysqli_prepare($conn, "SELECT CurrentPosition, QuestionState, SkippedFrom FROM rooms WHERE RoomID = ?");
mysqli_stmt_bind_param($stmt, "i", $room_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Only questions that have a Position are in the game (a skipped section has none)
$total_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM questions WHERE Position IS NOT NULL"));

$data["state"] = $room["QuestionState"];           // ready, open, closed or revealed
$data["position"] = (int)$room["CurrentPosition"];  // 0 = no question yet
$data["total"] = (int)$total_row["total"];
$data["question"] = null;
$data["skip"] = null;           // set while the countdown after a "skip" is running
if ($room["SkippedFrom"] !== null && $room["QuestionState"] == "open") {
    $data["skip"] = array("from" => (int)$room["SkippedFrom"], "to" => (int)$room["CurrentPosition"]);
}
$data["answered"] = false;
$data["yourAnswer"] = "";
$data["activeCount"] = count_active_players($conn, $room_id);
$data["answeredCount"] = 0;
$data["feedback"] = null;       // was the answer right? (only after the question closes)
$data["leaderboard"] = null;    // everyone's points (only after the host reveals the answer)
$data["standing"] = null;       // this player's own position (only after the reveal)
$data["correctAnswer"] = null;  // the right answer in words (only after the reveal)
$data["timeLimit"] = 0;         // seconds allowed for this question
$data["msLeft"] = 0;            // thousandths of a second left (counted from the moment this answer was made)
$data["startsInMs"] = 0;        // above 0 = the 3, 2, 1 countdown is still running

// IS A QUESTION SHOWING? Then include it (but NOT its CorrectAnswer).
if ($data["position"] > 0) {

    $q_stmt = mysqli_prepare($conn, "SELECT questions.QuestionID, questions.QuestionType, questions.QuestionText,
                                            questions.Options, questions.SectionID, questions.CorrectAnswer, questions.TimeLimit, sections.Title,
                                            sections.Instructions, sections.NeedsReview
                                     FROM questions
                                     JOIN sections ON questions.SectionID = sections.SectionID
                                     WHERE questions.Position = ?");
    mysqli_stmt_bind_param($q_stmt, "i", $data["position"]);
    mysqli_stmt_execute($q_stmt);
    $question = mysqli_fetch_assoc(mysqli_stmt_get_result($q_stmt));

    if ($question) {
        $data["question"] = array(
            "id" => (int)$question["QuestionID"],
            "type" => $question["QuestionType"],
            "text" => $question["QuestionText"],
            "section" => $question["Title"],
            "instructions" => (string)$question["Instructions"],
            "options" => split_options($question["Options"])
        );

        // THE CLOCK. The server works out the time left; the phone only counts down from it.
        $data["timeLimit"] = (int)$question["TimeLimit"];
        $clock = question_clock($conn, $room_id);
        if ($clock && $data["state"] == "open") {
            if ($clock["elapsedMs"] < 0) {
                $data["startsInMs"] = -$clock["elapsedMs"];
                $data["msLeft"] = $clock["timeLimit"] * 1000;
            } else {
                $data["msLeft"] = max(0, $clock["timeLimit"] * 1000 - $clock["elapsedMs"]);
            }
        }

        // "7 of 12": where this item is inside its section
        $progress = section_progress($conn, $question["SectionID"], $data["position"]);
        $data["item"] = $progress["item"];
        $data["itemCount"] = $progress["count"];

        // A section the host marks by hand: nothing about right or wrong is shown until the
        // host has CONFIRMED the review (then the scores are locked).
        $data["awaitingReview"] = false;      // (the hand-marked sections are not used in the timed game)

        // Has THIS player already answered it?
        $a_stmt = mysqli_prepare($conn, "SELECT AnswerText, IsCorrect, PointsAwarded FROM answers WHERE PlayerID = ? AND QuestionID = ?");
        mysqli_stmt_bind_param($a_stmt, "ii", $player["PlayerID"], $question["QuestionID"]);
        mysqli_stmt_execute($a_stmt);
        $mine = mysqli_fetch_assoc(mysqli_stmt_get_result($a_stmt));

        if ($mine) {
            $data["answered"] = true;
            $data["yourAnswer"] = $mine["AnswerText"];
        }

        $data["answeredCount"] = count_answered_active($conn, $room_id, $question["QuestionID"]);

        // AFTER THE HOST REVEALS THE ANSWER (and only then): right or wrong, the points,
        // the correct answer and the leaderboard of ALL players.
        // Before this, nobody can learn the result and pass it to a friend.
        if ($data["state"] == "revealed") {

            $scorable = (trim((string)$question["CorrectAnswer"]) != "");

            if (SHOW_FEEDBACK) {
                $data["feedback"] = array(
                    "scorable" => $scorable,
                    "answered" => ($mine ? true : false),
                    "correct" => ($mine && $mine["IsCorrect"] == 1),
                    "points" => ($mine ? (int)$mine["PointsAwarded"] : 0)
                );
            }

            if (SHOW_CORRECT_TO_PLAYERS && $scorable) {
                $correct = (string)$question["CorrectAnswer"];
                $options = split_options($question["Options"]);
                if ($question["QuestionType"] == "choice" && ctype_digit($correct) && $correct >= 1 && $correct <= count($options)) {
                    $correct = $options[(int)$correct - 1];
                }
                $data["correctAnswer"] = $correct;
            }

            $board = get_leaderboard($conn, $room_id, 0, $question["QuestionID"]);
            $data["leaderboard"] = board_for_screen($board, 1000);      // everybody
            $data["playerTotal"] = count($board);

            foreach ($board as $entry) {
                if ($entry["id"] == $player["PlayerID"]) {
                    $data["standing"] = array("rank" => $entry["rank"], "points" => $entry["points"], "gain" => $entry["gain"]);
                }
            }
        }
    }
}

send_json($data);
