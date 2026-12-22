<?php
/*
   review.php  (goes in the host folder)  -  Phase 10: the host REVIEWS the typed answers

   Used for the "Who Knows Best" game. Players type their answers; the computer does NOT
   mark them (spelling, nicknames and wording differ). Here the host sees, for each item:
     the prompt, the key (a private note, if you typed one), and every player's answer,
   and presses Correct or Incorrect for each. Correct = 100 points, Incorrect = 0.

   Rules:
     - The leaderboard for this section stays hidden until the host presses "Confirm results".
     - Confirm only works when every submitted answer has been marked AND the section is finished.
     - After confirming, the scores are LOCKED. "Reopen" unlocks them if you must fix something.
     - Players never see other players' typed answers.
*/

include "../includes/host_check.php";
include "../includes/db.php";
include "../includes/functions.php";

$admin_id = $_SESSION["admin_id"];

$room_id = 0;
if (isset($_REQUEST["id"])) {
    $room_id = (int)$_REQUEST["id"];
}

// The room must belong to this host
$stmt = mysqli_prepare($conn, "SELECT RoomID, RoomCode, Status, CurrentPosition, QuestionState FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$room) {
    header("Location: dashboard.php");
    exit;
}

// Which section? The one in the address, or else the first section that needs reviewing.
$section_id = 0;
if (isset($_REQUEST["section"])) {
    $section_id = (int)$_REQUEST["section"];
}
if ($section_id == 0) {
    $first = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SectionID FROM sections WHERE NeedsReview = 1 AND Active = 1 ORDER BY SortOrder LIMIT 1"));
    if ($first) {
        $section_id = (int)$first["SectionID"];
    }
}

$s_stmt = mysqli_prepare($conn, "SELECT SectionID, Title FROM sections WHERE SectionID = ? AND NeedsReview = 1");
mysqli_stmt_bind_param($s_stmt, "i", $section_id);
mysqli_stmt_execute($s_stmt);
$section = mysqli_fetch_assoc(mysqli_stmt_get_result($s_stmt));

if (!$section) {
    header("Location: game.php?id=" . $room_id);
    exit;
}

// Can the host change marks in this room? Only while the game is playing or in its results.
$can_edit = in_array($room["Status"], array("playing", "results"));

// Is the section FINISHED? (Every one of its questions has been shown and closed.)
$last = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(Position) AS LastPosition FROM questions WHERE SectionID = " . (int)$section_id));
$section_finished = false;
if ($room["Status"] == "results") {
    $section_finished = true;
} elseif ($last["LastPosition"] !== null) {
    if ($room["CurrentPosition"] > $last["LastPosition"]) {
        $section_finished = true;
    } elseif ($room["CurrentPosition"] == $last["LastPosition"] && $room["QuestionState"] != "open") {
        $section_finished = true;
    }
}

$confirmed = section_is_confirmed($conn, $room_id, $section_id);

// How many answers are still waiting?
function count_pending($conn, $room_id, $section_id) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total
                                   FROM answers JOIN questions ON questions.QuestionID = answers.QuestionID
                                   WHERE answers.RoomID = ? AND questions.SectionID = ? AND answers.ReviewStatus = 'pending'");
    mysqli_stmt_bind_param($stmt, "ii", $room_id, $section_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return (int)$row["total"];
}

// Mark one answer Correct or Incorrect. Returns nothing. Every check is in the WHERE part.
function mark_answer($conn, $room_id, $section_id, $answer_id, $mark) {
    $correct = ($mark == "correct") ? 1 : 0;
    $stmt = mysqli_prepare($conn, "UPDATE answers JOIN questions ON questions.QuestionID = answers.QuestionID
                                   SET answers.IsCorrect = ?, answers.ReviewStatus = ?,
                                       answers.PointsAwarded = CASE WHEN ? = 1 THEN questions.Points ELSE 0 END
                                   WHERE answers.AnswerID = ? AND answers.RoomID = ? AND questions.SectionID = ?
                                   AND answers.ReviewStatus <> 'auto'");
    $status = ($correct == 1) ? "correct" : "incorrect";
    mysqli_stmt_bind_param($stmt, "isiiii", $correct, $status, $correct, $answer_id, $room_id, $section_id);
    mysqli_stmt_execute($stmt);
}

// ---------------------------------------------------------------------
// A BUTTON WAS CLICKED
// ---------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && $can_edit) {

    $action = $_POST["action"];
    $anchor = "";

    // MARK ONE ANSWER (not allowed once the section is confirmed)
    if ($action == "mark" && !$confirmed && isset($_POST["answer_id"]) && isset($_POST["mark"])
        && ($_POST["mark"] == "correct" || $_POST["mark"] == "incorrect")) {

        $answer_id = (int)$_POST["answer_id"];
        $anchor = "#a" . $answer_id;
        mark_answer($conn, $room_id, $section_id, $answer_id, $_POST["mark"]);

        // "Accept this wording for everyone": mark every OTHER answer to the same question
        // that has the same text (ignoring capitals and extra spaces) the same way.
        if (isset($_POST["accept_same"])) {
            $find = mysqli_prepare($conn, "SELECT AnswerText, QuestionID FROM answers WHERE AnswerID = ? AND RoomID = ?");
            mysqli_stmt_bind_param($find, "ii", $answer_id, $room_id);
            mysqli_stmt_execute($find);
            $this_answer = mysqli_fetch_assoc(mysqli_stmt_get_result($find));

            if ($this_answer) {
                $others = mysqli_prepare($conn, "SELECT AnswerID, AnswerText FROM answers
                                                 WHERE RoomID = ? AND QuestionID = ? AND ReviewStatus = 'pending'");
                mysqli_stmt_bind_param($others, "ii", $room_id, $this_answer["QuestionID"]);
                mysqli_stmt_execute($others);
                $others_result = mysqli_stmt_get_result($others);
                while ($other = mysqli_fetch_assoc($others_result)) {
                    if (normalise_text($other["AnswerText"]) === normalise_text($this_answer["AnswerText"])) {
                        mark_answer($conn, $room_id, $section_id, (int)$other["AnswerID"], $_POST["mark"]);
                    }
                }
            }
        }
    }

    // MARK EVERY WAITING ANSWER THAT MATCHES THE KEY AS CORRECT (a time saver; you can still change them)
    if ($action == "automark" && !$confirmed) {
        $waiting = mysqli_prepare($conn, "SELECT answers.AnswerID, answers.AnswerText, questions.CorrectAnswer
                                          FROM answers JOIN questions ON questions.QuestionID = answers.QuestionID
                                          WHERE answers.RoomID = ? AND questions.SectionID = ? AND answers.ReviewStatus = 'pending'");
        mysqli_stmt_bind_param($waiting, "ii", $room_id, $section_id);
        mysqli_stmt_execute($waiting);
        $waiting_result = mysqli_stmt_get_result($waiting);
        while ($w = mysqli_fetch_assoc($waiting_result)) {
            if (trim((string)$w["CorrectAnswer"]) == "") {
                continue;
            }
            foreach (explode("|", $w["CorrectAnswer"]) as $possible) {
                if (normalise_text($possible) === normalise_text($w["AnswerText"])) {
                    mark_answer($conn, $room_id, $section_id, (int)$w["AnswerID"], "correct");
                    break;
                }
            }
        }
    }

    // CONFIRM THE RESULTS (locks the scores). Needs: finished section and nothing waiting.
    if ($action == "confirm" && !$confirmed && $section_finished && count_pending($conn, $room_id, $section_id) == 0) {
        $lock = mysqli_prepare($conn, "INSERT IGNORE INTO sectionreviews (RoomID, SectionID, ConfirmedAt) VALUES (?, ?, NOW())");
        mysqli_stmt_bind_param($lock, "ii", $room_id, $section_id);
        mysqli_stmt_execute($lock);
    }

    // REOPEN (unlock the scores so marks can be changed)
    if ($action == "reopen" && $confirmed) {
        $unlock = mysqli_prepare($conn, "DELETE FROM sectionreviews WHERE RoomID = ? AND SectionID = ?");
        mysqli_stmt_bind_param($unlock, "ii", $room_id, $section_id);
        mysqli_stmt_execute($unlock);
    }

    header("Location: review.php?id=" . $room_id . "&section=" . $section_id . $anchor);
    exit;
}

$pending = count_pending($conn, $room_id, $section_id);

$page_title = "Review answers";
$screen = "host";
$base = "../";
include "../includes/header.php";
?>

    <div class="text-center mb-4">
      <h1>Review: <?php echo htmlspecialchars($section["Title"]); ?></h1>
      <p class="lead mb-1">Room <?php echo htmlspecialchars($room["RoomCode"]); ?></p>
      <a href="<?php echo ($room["Status"] == "results") ? "results.php" : "game.php"; ?>?id=<?php echo $room_id; ?>" class="btn btn-outline-light">&larr; Back to the game</a>
    </div>

    <!-- THE STATUS BOX: what is left to do, and the Confirm button -->
    <div class="party-card mb-4 text-center">
      <?php if ($confirmed) { ?>
        <p class="fs-5 fw-bold text-success mb-2">&#128274; Results confirmed. The scores are locked.</p>
        <?php if ($can_edit) { ?>
          <form action="review.php" method="post" onsubmit="return confirm('Unlock these scores so you can change the marks?');">
            <input type="hidden" name="id" value="<?php echo $room_id; ?>">
            <input type="hidden" name="section" value="<?php echo $section_id; ?>">
            <input type="hidden" name="action" value="reopen">
            <button type="submit" class="btn btn-outline-secondary">Reopen to change marks</button>
          </form>
        <?php } ?>
      <?php } else { ?>
        <p class="fs-5 mb-2">
          <strong><?php echo $pending; ?></strong> answer<?php echo $pending == 1 ? "" : "s"; ?> still need marking.
        </p>
        <?php if (!$section_finished) { ?>
          <p class="small text-muted">The game has not finished this section yet. You can mark now and confirm after the last item.</p>
        <?php } ?>

        <?php if ($can_edit) { ?>
          <div class="d-flex flex-wrap justify-content-center gap-2">
            <form action="review.php" method="post">
              <input type="hidden" name="id" value="<?php echo $room_id; ?>">
              <input type="hidden" name="section" value="<?php echo $section_id; ?>">
              <input type="hidden" name="action" value="automark">
              <button type="submit" class="btn btn-outline-primary">Mark answers that match my key as Correct</button>
            </form>

            <form action="review.php" method="post" onsubmit="return confirm('Confirm these results? The scores will be locked.');">
              <input type="hidden" name="id" value="<?php echo $room_id; ?>">
              <input type="hidden" name="section" value="<?php echo $section_id; ?>">
              <input type="hidden" name="action" value="confirm">
              <button type="submit" class="btn btn-success" <?php if ($pending > 0 || !$section_finished) { echo "disabled"; } ?>>Confirm results</button>
            </form>
          </div>
        <?php } ?>
      <?php } ?>
    </div>

    <?php
    // THE ITEMS OF THIS SECTION, one card each
    $q_stmt = mysqli_prepare($conn, "SELECT QuestionID, QuestionText, CorrectAnswer, Position FROM questions
                                     WHERE SectionID = ? ORDER BY Position, QuestionID");
    mysqli_stmt_bind_param($q_stmt, "i", $section_id);
    mysqli_stmt_execute($q_stmt);
    $q_result = mysqli_stmt_get_result($q_stmt);

    while ($q = mysqli_fetch_assoc($q_result)) {

        // Every player in the room, with their answer to this item (if any)
        $a_stmt = mysqli_prepare($conn, "SELECT players.DisplayName, answers.AnswerID, answers.AnswerText, answers.ReviewStatus
                                         FROM players
                                         LEFT JOIN answers ON answers.PlayerID = players.PlayerID AND answers.QuestionID = ?
                                         WHERE players.RoomID = ? AND players.JoinStatus = 'approved'
                                         ORDER BY players.DisplayName");
        mysqli_stmt_bind_param($a_stmt, "ii", $q["QuestionID"], $room_id);
        mysqli_stmt_execute($a_stmt);
        $a_result = mysqli_stmt_get_result($a_stmt);

        $no_answer = array();
        $given = array();
        while ($a = mysqli_fetch_assoc($a_result)) {
            if ($a["AnswerID"] === null) {
                $no_answer[] = $a["DisplayName"];
            } else {
                $given[] = $a;
            }
        }
    ?>

      <div class="party-card mb-3">
        <h2 class="h5 mb-1"><?php echo htmlspecialchars($q["QuestionText"]); ?></h2>
        <?php if (trim((string)$q["CorrectAnswer"]) != "") { ?>
          <p class="small text-muted mb-2">Your note (only you see this): <strong><?php echo htmlspecialchars($q["CorrectAnswer"]); ?></strong></p>
        <?php } ?>

        <?php if (count($given) == 0) { ?>
          <p class="small text-muted mb-0">No answers yet.</p>
        <?php } ?>

        <?php foreach ($given as $a) { ?>
          <form action="review.php" method="post" class="review-row" id="a<?php echo $a["AnswerID"]; ?>">
            <input type="hidden" name="id" value="<?php echo $room_id; ?>">
            <input type="hidden" name="section" value="<?php echo $section_id; ?>">
            <input type="hidden" name="action" value="mark">
            <input type="hidden" name="answer_id" value="<?php echo $a["AnswerID"]; ?>">

            <div class="review-who">
              <strong><?php echo htmlspecialchars($a["DisplayName"]); ?></strong>
              <?php if ($a["ReviewStatus"] == "correct") { ?><span class="badge bg-success">Correct +100</span><?php } ?>
              <?php if ($a["ReviewStatus"] == "incorrect") { ?><span class="badge bg-danger">Incorrect</span><?php } ?>
              <?php if ($a["ReviewStatus"] == "pending") { ?><span class="badge bg-warning text-dark">Needs review</span><?php } ?>
            </div>

            <div class="review-answer"><?php echo htmlspecialchars($a["AnswerText"]); ?></div>

            <?php if ($can_edit && !$confirmed) { ?>
              <div class="review-buttons">
                <button type="submit" name="mark" value="correct" class="btn btn-sm btn-success">Correct</button>
                <button type="submit" name="mark" value="incorrect" class="btn btn-sm btn-danger">Incorrect</button>
                <label class="small ms-2">
                  <input type="checkbox" name="accept_same"> same wording, everyone
                </label>
              </div>
            <?php } ?>
          </form>
        <?php } ?>

        <?php if (count($no_answer) > 0) { ?>
          <p class="small text-muted mt-2 mb-0">Did not answer: <?php echo htmlspecialchars(implode(", ", $no_answer)); ?></p>
        <?php } ?>
      </div>

    <?php } ?>

<?php
include "../includes/footer.php";
?>
