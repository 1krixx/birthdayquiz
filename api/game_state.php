<?php
/*
   game_state.php  (goes in the api folder)  -  Phase 7: what a PLAYER's game screen asks for

   Answers the question "what is the game doing right now?" as JSON.
   IMPORTANT: this file never sends the correct answer. Players must not be able to read it.
*/

include "../includes/db.php";
include "../includes/functions.php";
include "../includes/config.php";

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

// WHERE IS THE GAME UP TO?
$stmt = mysqli_prepare($conn, "SELECT CurrentPosition, QuestionState FROM rooms WHERE RoomID = ?");
mysqli_stmt_bind_param($stmt, "i", $room_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Only questions that have a Position are in the game (a skipped section has none)
$total_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM questions WHERE Position IS NOT NULL"));

$data["state"] = $room["QuestionState"];           // ready, open or closed
$data["position"] = (int)$room["CurrentPosition"];  // 0 = no question yet
$data["total"] = (int)$total_row["total"];
$data["question"] = null;
$data["answered"] = false;
$data["yourAnswer"] = "";
$data["activeCount"] = count_active_players($conn, $room_id);
$data["answeredCount"] = 0;
$data["feedback"] = null;       // was the answer right? (only after the question closes)
$data["leaderboard"] = null;    // the section leaderboard (only while it is showing)
$data["standing"] = null;       // this player's own position (only while the leaderboard shows)

// IS A QUESTION SHOWING? Then include it (but NOT its CorrectAnswer).
if ($data["position"] > 0) {

    $q_stmt = mysqli_prepare($conn, "SELECT questions.QuestionID, questions.QuestionType, questions.QuestionText,
                                            questions.Options, questions.SectionID, questions.CorrectAnswer, sections.Title,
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

        // "7 of 12": where this item is inside its section
        $progress = section_progress($conn, $question["SectionID"], $data["position"]);
        $data["item"] = $progress["item"];
        $data["itemCount"] = $progress["count"];

        // A section the host marks by hand: nothing about right or wrong is shown until the
        // host has CONFIRMED the review (then the scores are locked).
        $hidden_for_review = ($question["NeedsReview"] == 1 && !section_is_confirmed($conn, $room_id, $question["SectionID"]));
        $data["awaitingReview"] = ($hidden_for_review && $data["state"] != "open");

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

        // FEEDBACK: right or wrong, and the points. Only AFTER the question has closed.
        // While it is open this stays empty, so nobody can learn if they were right
        // and pass the answer to a friend.
        if (SHOW_FEEDBACK && $mine && !$hidden_for_review && ($data["state"] == "closed" || $data["state"] == "leaderboard")) {
            $data["feedback"] = array(
                "scorable" => ($question["NeedsReview"] == 1 || trim((string)$question["CorrectAnswer"]) != ""),
                "correct" => ($mine["IsCorrect"] == 1),
                "points" => (int)$mine["PointsAwarded"]
            );
        }

        // THE SECTION LEADERBOARD: only while the host is showing it
        if ($data["state"] == "leaderboard") {
            $board = get_leaderboard($conn, $room_id, $question["SectionID"]);
            $data["leaderboard"] = board_for_screen($board);
            $data["playerTotal"] = count($board);

            foreach ($board as $entry) {
                if ($entry["id"] == $player["PlayerID"]) {
                    $data["standing"] = array("rank" => $entry["rank"], "points" => $entry["points"], "sectionPoints" => $entry["sectionPoints"]);
                }
            }
        }
    }
}

send_json($data);
