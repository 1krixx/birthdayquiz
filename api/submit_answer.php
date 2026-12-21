<?php
/*
   submit_answer.php  (goes in the api folder)  -  Phase 7: a player sends an answer

   The server checks EVERYTHING here. A browser can be tricked or edited, so nothing it
   says is trusted: who the player is, whether the question is open, and whether the
   answer is allowed.
*/

include "../includes/db.php";
include "../includes/functions.php";

// Only a form-style request (POST) is accepted
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    send_json(array("ok" => false, "reason" => "bad_request"));
}

// 1) WHO IS THIS? A real player, found by the secret token.
$player = get_current_player($conn);
if (!$player) {
    send_json(array("ok" => false, "reason" => "not_joined"));
}

// 2) IS THE GAME RUNNING?
if ($player["Status"] != "playing") {
    send_json(array("ok" => false, "reason" => "not_playing"));
}

$room_id = $player["RoomID"];

// 3) ARE ANSWERS OPEN RIGHT NOW? And which question is showing?
// First: if the time has run out, close the question (this is how it closes by itself).
close_if_time_up($conn, $room_id);
$stmt = mysqli_prepare($conn, "SELECT CurrentPosition, QuestionState FROM rooms WHERE RoomID = ?");
mysqli_stmt_bind_param($stmt, "i", $room_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($room["QuestionState"] != "open") {
    send_json(array("ok" => false, "reason" => "closed"));
}

// (NeedsReview comes from the section: 1 means the host marks the typed answers by hand)
$q_stmt = mysqli_prepare($conn, "SELECT questions.QuestionID, questions.QuestionType, questions.Options, questions.CorrectAnswer,
                                        questions.Points, questions.TimeLimit, sections.NeedsReview
                                 FROM questions
                                 JOIN sections ON sections.SectionID = questions.SectionID
                                 WHERE questions.Position = ?");
mysqli_stmt_bind_param($q_stmt, "i", $room["CurrentPosition"]);
mysqli_stmt_execute($q_stmt);
$question = mysqli_fetch_assoc(mysqli_stmt_get_result($q_stmt));

if (!$question) {
    send_json(array("ok" => false, "reason" => "closed"));
}

// 4) IS THIS ANSWER FOR THE QUESTION THAT IS SHOWING NOW?
// (A slow phone could send an answer for the PREVIOUS question. We refuse it.)
$posted_question = 0;
if (isset($_POST["question"])) {
    $posted_question = (int)$_POST["question"];
}
if ($posted_question != $question["QuestionID"]) {
    send_json(array("ok" => false, "reason" => "wrong_question"));
}

// 4b) THE CLOCK. The server measures the time itself, using the database clock.
// Before the start (still counting 3, 2, 1) no answer is accepted. After the time and the
// short grace time, no answer is accepted either.
$clock = question_clock($conn, $room_id);
if (!$clock) {
    send_json(array("ok" => false, "reason" => "closed"));
}
if ($clock["elapsedMs"] < 0) {
    send_json(array("ok" => false, "reason" => "not_started"));
}
if ($clock["elapsedMs"] >= ($clock["timeLimit"] + ANSWER_GRACE_SECONDS) * 1000) {
    send_json(array("ok" => false, "reason" => "closed"));
}

// 5) IS THE ANSWER ALLOWED?
$answer = "";
if (isset($_POST["answer"])) {
    $answer = trim($_POST["answer"]);
}

if ($question["QuestionType"] == "choice") {
    // The answer must be the NUMBER of one of the options: 1, 2, 3 ...
    $options = split_options($question["Options"]);
    if (!preg_match('/^[0-9]{1,2}$/', $answer) || $answer < 1 || $answer > count($options)) {
        send_json(array("ok" => false, "reason" => "invalid_answer"));
    }
    $answer = (string)(int)$answer;      // "02" becomes "2"

} else {
    // A typed answer: clean up the spaces, then check the length (1 to 200 characters)
    $answer = preg_replace('/\s+/u', ' ', $answer);
    if ($answer === null) {
        $answer = "";
    }
    $length = text_length($answer);
    if ($length < 1 || $length > 200) {
        send_json(array("ok" => false, "reason" => "invalid_answer"));
    }
}

// 6) MARK IT. score_answer() (in functions.php) holds the scoring rule: it says whether the
// answer is right and how many points it earns.
// A question from a section the HOST reviews is not marked by the computer: it is saved as
// "pending" with 0 points until the host marks it Correct or Incorrect (Phase 10).
$review_status = "auto";
if ($question["NeedsReview"] == 1) {
    $review_status = "pending";
    $is_correct = 0;
    $points = 0;
} else {
    $score = score_answer($question, $answer, $clock["elapsedMs"]);      // faster = more points
    $is_correct = $score["correct"] ? 1 : 0;
    $points = $score["points"];
}

// 7) SAVE IT. The database refuses a second answer from the same player to the same question
// (UNIQUE rule). try / catch turns that refusal into a friendly reply instead of a crash.
try {
    $insert = mysqli_prepare($conn, "INSERT INTO answers (RoomID, PlayerID, QuestionID, AnswerText, AnsweredAt, IsCorrect, PointsAwarded, ReviewStatus)
                                     VALUES (?, ?, ?, ?, NOW(3), ?, ?, ?)");
    mysqli_stmt_bind_param($insert, "iiisiis", $room_id, $player["PlayerID"], $question["QuestionID"], $answer, $is_correct, $points, $review_status);
    mysqli_stmt_execute($insert);
} catch (mysqli_sql_exception $e) {
    send_json(array("ok" => false, "reason" => "already_answered"));
}

// 8) EVERYONE ANSWERED? If every connected player has answered, close the question
// automatically (unless CLOSE_WHEN_ALL_ANSWERED is false in gamerules.php).
// "AND QuestionState = 'open'" and "AND CurrentPosition = ?" make sure
// we only close THIS question, and only once.
$active = count_active_players($conn, $room_id);
$answered = count_answered_active($conn, $room_id, $question["QuestionID"]);

if (CLOSE_WHEN_ALL_ANSWERED && $active > 0 && $answered >= $active) {
    $close = mysqli_prepare($conn, "UPDATE rooms SET QuestionState = 'closed'
                                    WHERE RoomID = ? AND CurrentPosition = ? AND QuestionState = 'open'");
    mysqli_stmt_bind_param($close, "ii", $room_id, $room["CurrentPosition"]);
    mysqli_stmt_execute($close);
}

send_json(array("ok" => true));
