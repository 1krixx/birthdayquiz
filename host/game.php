<?php
/*
   game.php  (goes in the host folder)  -  Phases 7 to 10: the host's game screen

   The host controls the game from here:
     Next question   - shows the next question and opens it for answers
     Close question  - shuts the answers early (it also closes by itself when every
                       connected player has answered)
     Review answers  - (typed sections only) opens review.php, where you mark each answer
                       Correct or Incorrect and confirm. The leaderboard waits for that.
     Show leaderboard - after the LAST question of a section, shows everyone's scores
     Finish game     - after the last leaderboard, starts the winners' reveal
     End game        - ends the game at once, with no reveal

   PHP handles the button clicks and builds the frame. assets/js/hostgame.js asks
   api/host_game_state.php every 2 seconds and fills in the question and the progress.
*/

include "../includes/host_check.php";
include "../includes/db.php";
include "../includes/functions.php";

$admin_id = $_SESSION["admin_id"];

// Two small helper functions used by the buttons below.
// Which section does the question at this Position belong to? (0 if there is none)
function section_of($conn, $position) {
    $stmt = mysqli_prepare($conn, "SELECT SectionID FROM questions WHERE Position = ?");
    mysqli_stmt_bind_param($stmt, "i", $position);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $row ? (int)$row["SectionID"] : 0;
}
// The question that comes after this Position (its Position and SectionID), or nothing if it was the last
function question_after($conn, $position) {
    $stmt = mysqli_prepare($conn, "SELECT Position, SectionID FROM questions WHERE Position > ? ORDER BY Position LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $position);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$room_id = 0;
if (isset($_GET["id"])) {
    $room_id = (int)$_GET["id"];
}

// ---------------------------------------------------------------------
// A BUTTON WAS CLICKED
// ---------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && isset($_POST["room_id"])) {

    $room_id = (int)$_POST["room_id"];
    $action = $_POST["action"];

    // Read where the game is up to. The room must be this host's own, and playing.
    $stmt = mysqli_prepare($conn, "SELECT CurrentPosition, QuestionState FROM rooms
                                   WHERE RoomID = ? AND AdminID = ? AND Status = 'playing'");
    mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
    mysqli_stmt_execute($stmt);
    $info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    // NEXT QUESTION
    if ($action == "next" && $info && in_array($info["QuestionState"], array("ready", "closed", "leaderboard"))) {

        $next = question_after($conn, $info["CurrentPosition"]);

        // A finished section must show its leaderboard before the next section starts.
        // So from "closed" the host may only carry on INSIDE the same section.
        $crosses_section = ($next && $info["CurrentPosition"] > 0
                            && $next["SectionID"] != section_of($conn, $info["CurrentPosition"]));

        if ($next && !($info["QuestionState"] == "closed" && $crosses_section)) {
            // Open it. The WHERE part repeats the checks, so a double click cannot skip a question.
            $open = mysqli_prepare($conn, "UPDATE rooms
                                           SET CurrentPosition = ?, QuestionState = 'open', QuestionOpenedAt = NOW()
                                           WHERE RoomID = ? AND AdminID = ? AND Status = 'playing'
                                           AND QuestionState IN ('ready', 'closed', 'leaderboard') AND CurrentPosition = ?");
            mysqli_stmt_bind_param($open, "iiii", $next["Position"], $room_id, $admin_id, $info["CurrentPosition"]);
            mysqli_stmt_execute($open);
        }
    }

    // CLOSE THE QUESTION (stop accepting answers)
    if ($action == "close") {
        $close = mysqli_prepare($conn, "UPDATE rooms SET QuestionState = 'closed'
                                        WHERE RoomID = ? AND AdminID = ? AND Status = 'playing' AND QuestionState = 'open'");
        mysqli_stmt_bind_param($close, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($close);
    }

    // SHOW THE SECTION LEADERBOARD: only when a question has closed AND it was the last of its section
    if ($action == "leaderboard" && $info && $info["QuestionState"] == "closed" && $info["CurrentPosition"] > 0) {

        $next = question_after($conn, $info["CurrentPosition"]);

        $this_section = section_of($conn, $info["CurrentPosition"]);

        // A section the host marks by hand cannot show its leaderboard until the host has CONFIRMED the review
        $review_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT NeedsReview FROM sections WHERE SectionID = " . (int)$this_section));
        $review_done = true;
        if ($review_row && $review_row["NeedsReview"] == 1) {
            $review_done = section_is_confirmed($conn, $room_id, $this_section);
        }

        if ($review_done && (!$next || $next["SectionID"] != $this_section)) {
            $show = mysqli_prepare($conn, "UPDATE rooms SET QuestionState = 'leaderboard'
                                           WHERE RoomID = ? AND AdminID = ? AND Status = 'playing'
                                           AND QuestionState = 'closed' AND CurrentPosition = ?");
            mysqli_stmt_bind_param($show, "iii", $room_id, $admin_id, $info["CurrentPosition"]);
            mysqli_stmt_execute($show);
        }
    }

    // FINISH THE GAME AND START THE WINNERS' REVEAL: only from the last leaderboard
    if ($action == "finish" && $info && $info["QuestionState"] == "leaderboard"
        && !question_after($conn, $info["CurrentPosition"])) {

        $finish = mysqli_prepare($conn, "UPDATE rooms SET Status = 'results', RevealStep = 0
                                         WHERE RoomID = ? AND AdminID = ? AND Status = 'playing' AND QuestionState = 'leaderboard'");
        mysqli_stmt_bind_param($finish, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($finish);
    }

    // END THE GAME AT ONCE (no reveal)
    if ($action == "endgame") {
        $end = mysqli_prepare($conn, "UPDATE rooms SET Status = 'finished'
                                      WHERE RoomID = ? AND AdminID = ? AND Status = 'playing'");
        mysqli_stmt_bind_param($end, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($end);
    }

    // Reload the page so a refresh does not repeat the click
    header("Location: game.php?id=" . $room_id);
    exit;
}

// ---------------------------------------------------------------------
// LOAD THE ROOM (it must belong to this host)
// ---------------------------------------------------------------------
$stmt = mysqli_prepare($conn, "SELECT RoomID, RoomCode, Status FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$room) {
    header("Location: dashboard.php");
    exit;
}

// The winners' reveal has started: the host belongs on the results screen
if ($room["Status"] == "results") {
    header("Location: results.php?id=" . $room_id);
    exit;
}

// The game has not started: this is not the right page
if ($room["Status"] == "lobby") {
    header("Location: room.php?id=" . $room_id);
    exit;
}

$is_playing = ($room["Status"] == "playing");

$page_title = "Game in progress";
$screen = "host";
$base = "../";
$page_script = "assets/js/hostgame.js";
include "../includes/header.php";
?>

    <?php if ($is_playing) { ?>

      <div class="text-center">
        <h1>Room <span class="code-font"><?php echo htmlspecialchars($room["RoomCode"]); ?></span></h1>
        <p class="lead"><strong id="player-count">0</strong> players in the game</p>
      </div>

      <!-- data-api tells hostgame.js which page to ask for the live information -->
      <div id="host-game" data-api="../api/host_game_state.php?room=<?php echo $room["RoomID"]; ?>">

        <div class="party-card">

          <!-- The question and the progress. Hidden while the leaderboard shows. -->
          <div id="question-block">

          <p id="game-section" class="text-uppercase fw-bold small text-muted mb-1"></p>
          <p id="game-instructions" class="small text-muted mb-1"></p>
          <h2 id="game-question" class="h3 question-text">Loading...</h2>

          <!-- The options (for tap-to-answer questions). The right one is highlighted for the host. -->
          <ol id="game-options" class="text-start d-none"></ol>
          <p id="game-correct" class="small text-muted d-none"></p>

          <hr>

          <!-- How many have answered -->
          <p class="mb-1"><strong id="answered-count">0</strong> of <strong id="active-count">0</strong> players have answered</p>
          <div class="progress mb-2" role="progressbar" aria-label="Players who have answered">
            <div id="answer-bar" class="progress-bar" style="width: 0%"></div>
          </div>

          <!-- The players who still have not answered -->
          <p id="review-note" class="alert alert-warning small d-none"></p>

          <p id="waiting-title" class="small mb-1 d-none">Still to answer:</p>
          <div id="waiting-list"></div>

          </div>

          <!-- THE SECTION LEADERBOARD (hostgame.js fills it in and shows it at the right moment) -->
          <div id="game-board" class="d-none">
            <h2 id="board-title" class="h3 question-text text-center"></h2>
            <div id="board-list"></div>
            <p id="board-more" class="small text-muted text-center mt-2 mb-0"></p>
          </div>

        </div>

        <!-- THE HOST'S BUTTONS. hostgame.js shows the ones that make sense right now. -->
        <div class="d-flex flex-wrap justify-content-center gap-3 my-4">

          <form id="next-form" action="game.php" method="post" class="d-none">
            <input type="hidden" name="action" value="next">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button id="next-button" type="submit" class="btn btn-success btn-lg">Next question</button>
          </form>

          <form id="close-form" action="game.php" method="post" class="d-none">
            <input type="hidden" name="action" value="close">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button type="submit" class="btn btn-warning btn-lg">Close question</button>
          </form>

          <!-- Only for typed sections: the host marks the answers on review.php -->
          <a id="review-link" href="review.php?id=<?php echo $room["RoomID"]; ?>" class="btn btn-primary btn-lg d-none">Review answers</a>

          <form id="board-form" action="game.php" method="post" class="d-none">
            <input type="hidden" name="action" value="leaderboard">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button type="submit" class="btn btn-info btn-lg">Show leaderboard</button>
          </form>

          <form id="finish-form" action="game.php" method="post" class="d-none">
            <input type="hidden" name="action" value="finish">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button type="submit" class="btn btn-success btn-lg">Finish game and reveal the winners</button>
          </form>

          <a href="responses.php?id=<?php echo $room["RoomID"]; ?>" target="_blank" class="btn btn-outline-light btn-lg">Written responses</a>

          <form action="game.php" method="post" onsubmit="return confirm('End the game now, without the winners\' reveal?');">
            <input type="hidden" name="action" value="endgame">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button type="submit" class="btn btn-outline-light btn-lg">End game</button>
          </form>

        </div>

      </div>

    <?php } else { ?>

      <div class="party-card text-center">
        <h2>The game has ended</h2>
        <p>The game was ended without the winners' reveal.</p>
        <a href="dashboard.php" class="btn-party d-block text-decoration-none">Back to the dashboard</a>
      </div>

    <?php } ?>

<?php
include "../includes/footer.php";
?>
