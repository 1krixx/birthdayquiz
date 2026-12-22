<?php
/*
   game.php  (goes in the host folder)  -  Phase 11: the host's game screen (timed questions)

   HOW ONE QUESTION GOES
     1. Next question  - a short 3, 2, 1 countdown, then every player sees the question and the
                         clock runs. Faster correct answers earn more points.
     2. The time runs out (or every player has answered, or you press "Close now").
     3. Reveal answer  - YOU press it. Players then see if they were right, their points,
                         the correct answer and the leaderboard of all players.
     4. Next question  - and so on. After the last question: Finish game (the winners' reveal).
     Skip question     - skips the question showing (or the next one) and goes on to the one after it.
     Skip ahead        - jumps forward to any later question (for example from question 3 to 15).
                         Players are told what was skipped and the new question starts after 5 seconds.
     Emergency finish  - stops at any moment and shows the winners from the points so far.
     End game          - ends the game at once, with no reveal.

   PHP handles the button clicks and builds the frame. assets/js/hostgame.js asks
   api/host_game_state.php every 2 seconds and fills in the question and the progress.
*/

include "../includes/host_check.php";
include "../includes/db.php";
include "../includes/functions.php";

$admin_id = $_SESSION["admin_id"];

// A small helper: the question that comes after this Position (its Position), or nothing if it was the last
function question_after($conn, $position) {
    $stmt = mysqli_prepare($conn, "SELECT Position FROM questions WHERE Position > ? ORDER BY Position LIMIT 1");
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

    // NEXT QUESTION (only at the very start, or after an answer was revealed)
    if ($action == "next" && $info && in_array($info["QuestionState"], array("ready", "revealed"))) {

        $next = question_after($conn, $info["CurrentPosition"]);

        if ($next) {
            // The question starts LEAD_IN_SECONDS from now (the 3, 2, 1 countdown).
            // The time is worked out by the database, in thousandths of a second.
            // The WHERE part repeats the checks, so a double click cannot skip a question.
            $lead_in = LEAD_IN_SECONDS * 1000000;
            $open = mysqli_prepare($conn, "UPDATE rooms
                                           SET CurrentPosition = ?, QuestionState = 'open',
                                               QuestionOpenedAt = DATE_ADD(NOW(3), INTERVAL ? MICROSECOND), SkippedFrom = NULL
                                           WHERE RoomID = ? AND AdminID = ? AND Status = 'playing'
                                           AND QuestionState IN ('ready', 'revealed') AND CurrentPosition = ?");
            mysqli_stmt_bind_param($open, "iiiii", $next["Position"], $lead_in, $room_id, $admin_id, $info["CurrentPosition"]);
            mysqli_stmt_execute($open);
        }
    }

    // SKIP QUESTION / SKIP AHEAD
    //   "skip" = skip just one question.   "jump" = go to the question number the host chose.
    // The question showing now (if it is still open or closed) is skipped too, and its answers
    // are thrown away, because the players never saw its result.
    if (($action == "skip" || $action == "jump") && $info) {

        $position = (int)$info["CurrentPosition"];
        $state = $info["QuestionState"];

        if ($state == "open" || $state == "closed") {
            $first_skipped = $position;           // the question on screen is skipped
            $lowest_target = $position + 1;
        } else {
            $first_skipped = $position + 1;       // the next question is skipped
            $lowest_target = $position + 2;       // (landing on position + 1 would just be "Next")
        }

        if ($action == "skip") {
            $target = $lowest_target;
        } else {
            $target = isset($_POST["target"]) ? (int)$_POST["target"] : 0;
        }

        // The target must be a real question, further on than the lowest allowed one
        $exists = mysqli_prepare($conn, "SELECT Position FROM questions WHERE Position = ?");
        mysqli_stmt_bind_param($exists, "i", $target);
        mysqli_stmt_execute($exists);
        $target_row = mysqli_fetch_assoc(mysqli_stmt_get_result($exists));

        if ($target_row && $target >= $lowest_target) {

            // The new question starts after the short "Redirecting you..." countdown.
            // "AND QuestionState = ? AND CurrentPosition = ?" means a double click works only once.
            $lead_in = SKIP_LEAD_IN_SECONDS * 1000000;
            $jump = mysqli_prepare($conn, "UPDATE rooms
                                           SET CurrentPosition = ?, QuestionState = 'open', SkippedFrom = ?,
                                               QuestionOpenedAt = DATE_ADD(NOW(3), INTERVAL ? MICROSECOND)
                                           WHERE RoomID = ? AND AdminID = ? AND Status = 'playing'
                                           AND QuestionState = ? AND CurrentPosition = ?");
            mysqli_stmt_bind_param($jump, "iiiiisi", $target, $first_skipped, $lead_in, $room_id, $admin_id, $state, $position);
            mysqli_stmt_execute($jump);

            // If it worked and the old question was not revealed yet, forget the answers to it
            if (mysqli_stmt_affected_rows($jump) == 1 && ($state == "open" || $state == "closed")) {
                $forget = mysqli_prepare($conn, "DELETE answers FROM answers
                                                 JOIN questions ON questions.QuestionID = answers.QuestionID
                                                 WHERE answers.RoomID = ? AND questions.Position = ?");
                mysqli_stmt_bind_param($forget, "ii", $room_id, $position);
                mysqli_stmt_execute($forget);
            }
        }
    }

    // CLOSE NOW (stop accepting answers before the time is up)
    if ($action == "close") {
        $close = mysqli_prepare($conn, "UPDATE rooms SET QuestionState = 'closed'
                                        WHERE RoomID = ? AND AdminID = ? AND Status = 'playing' AND QuestionState = 'open'");
        mysqli_stmt_bind_param($close, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($close);
    }

    // REVEAL THE ANSWER: allowed once the question is closed, or once the full time has passed.
    // (The 1 second of grace time for slow phones is skipped: after the reveal no answer is accepted.)
    if ($action == "reveal") {
        $reveal = mysqli_prepare($conn, "UPDATE rooms
                                         JOIN questions ON questions.Position = rooms.CurrentPosition
                                         SET rooms.QuestionState = 'revealed'
                                         WHERE rooms.RoomID = ? AND rooms.AdminID = ? AND rooms.Status = 'playing'
                                         AND (rooms.QuestionState = 'closed'
                                              OR (rooms.QuestionState = 'open'
                                                  AND TIMESTAMPDIFF(MICROSECOND, rooms.QuestionOpenedAt, NOW(3)) >= questions.TimeLimit * 1000000))");
        mysqli_stmt_bind_param($reveal, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($reveal);
    }

    // FINISH THE GAME AND START THE WINNERS' REVEAL: only after the last answer was revealed
    if ($action == "finish" && $info && $info["QuestionState"] == "revealed"
        && !question_after($conn, $info["CurrentPosition"])) {

        $finish = mysqli_prepare($conn, "UPDATE rooms SET Status = 'results', RevealStep = 0
                                         WHERE RoomID = ? AND AdminID = ? AND Status = 'playing' AND QuestionState = 'revealed'");
        mysqli_stmt_bind_param($finish, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($finish);
    }

    // EMERGENCY FINISH: stop now and show the winners from the points so far.
    // A question that was not revealed yet does not count (players never saw its result),
    // so its answers are removed first. Needs at least one question to have been shown.
    if ($action == "endwinners" && $info && $info["CurrentPosition"] > 0) {

        if ($info["QuestionState"] != "revealed") {
            $drop = mysqli_prepare($conn, "DELETE answers FROM answers
                                           JOIN questions ON questions.QuestionID = answers.QuestionID
                                           WHERE answers.RoomID = ? AND questions.Position = ?");
            mysqli_stmt_bind_param($drop, "ii", $room_id, $info["CurrentPosition"]);
            mysqli_stmt_execute($drop);
        }

        $winners = mysqli_prepare($conn, "UPDATE rooms SET Status = 'results', RevealStep = 0
                                          WHERE RoomID = ? AND AdminID = ? AND Status = 'playing'");
        mysqli_stmt_bind_param($winners, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($winners);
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

// Every question in the game, for the "Skip ahead" list
$all_questions = array();
if ($is_playing) {
    $q_result = mysqli_query($conn, "SELECT questions.Position, questions.QuestionText, sections.Title
                                     FROM questions JOIN sections ON questions.SectionID = sections.SectionID
                                     WHERE questions.Position IS NOT NULL ORDER BY questions.Position");
    while ($q_row = mysqli_fetch_assoc($q_result)) {
        $all_questions[] = $q_row;
    }
}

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
        <!-- Phase 14: how long people can still join (the code's time). hostgame.js fills it in. -->
        <p id="code-line" class="small mb-0 d-none">New players can join for another <strong id="code-left"></strong></p>
      </div>

      <!-- Phase 14: the popup for people who joined while the game is running. hostgame.js fills it in.
           data-room says which room the Accept / Decline buttons are about. -->
      <div id="late-join" class="late-join d-none" data-room="<?php echo $room["RoomID"]; ?>"></div>

      <!-- data-api tells hostgame.js which page to ask for the live information -->
      <div id="host-game" data-api="../api/host_game_state.php?room=<?php echo $room["RoomID"]; ?>">

        <div class="party-card">

          <!-- The question, the clock and the progress. Hidden while the leaderboard shows. -->
          <div id="question-block">

          <p id="game-section" class="text-uppercase fw-bold small text-muted mb-1"></p>
          <p id="game-instructions" class="small text-muted mb-1"></p>

          <!-- THE CLOCK: a big number and a bar that empties -->
          <div class="clock-wrap text-center">
            <div id="clock-number" class="clock-number">-</div>
            <div class="clock-track"><div id="clock-bar" class="clock-bar"></div></div>
          </div>

          <!-- Shown during the countdown after a skip -->
          <p id="skip-note" class="fw-bold text-center d-none"></p>

          <h2 id="game-question" class="h3 question-text">Loading...</h2>

          <!-- The options. After the reveal the right one is ticked and each shows how many chose it. -->
          <ol id="game-options" class="text-start d-none"></ol>
          <p id="game-correct" class="fs-5 fw-bold d-none"></p>

          <hr>

          <!-- How many have answered -->
          <p class="mb-1"><strong id="answered-count">0</strong> of <strong id="active-count">0</strong> players have answered</p>
          <div class="progress mb-2" role="progressbar" aria-label="Players who have answered">
            <div id="answer-bar" class="progress-bar" style="width: 0%"></div>
          </div>

          <!-- The players who still have not answered -->
          <p id="waiting-title" class="small mb-1 d-none">Still to answer:</p>
          <div id="waiting-list"></div>

          </div>

          <!-- THE LEADERBOARD (hostgame.js fills it in after the reveal) -->
          <div id="game-board" class="d-none">
            <hr>
            <h2 id="board-title" class="h3 question-text text-center">Leaderboard</h2>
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
            <button type="submit" class="btn btn-warning btn-lg">Close now</button>
          </form>

          <form id="reveal-form" action="game.php" method="post" class="d-none">
            <input type="hidden" name="action" value="reveal">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button type="submit" class="btn btn-info btn-lg">Reveal answer</button>
          </form>

          <form id="finish-form" action="game.php" method="post" class="d-none">
            <input type="hidden" name="action" value="finish">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button type="submit" class="btn btn-success btn-lg">Finish game and reveal the winners</button>
          </form>

          <form id="skip-form" action="game.php" method="post" class="d-none"
                onsubmit="return confirm(this.getAttribute('data-confirm'));">
            <input type="hidden" name="action" value="skip">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button id="skip-button" type="submit" class="btn btn-outline-light btn-lg">Skip question</button>
          </form>

          <a href="responses.php?id=<?php echo $room["RoomID"]; ?>" target="_blank" class="btn btn-outline-light btn-lg">Written responses</a>

          <form action="game.php" method="post" onsubmit="return confirm('Stop the game now and show the winners, using the points so far?');">
            <input type="hidden" name="action" value="endwinners">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button type="submit" class="btn btn-danger btn-lg">Emergency finish: show winners</button>
          </form>

          <form action="game.php" method="post" onsubmit="return confirm('End the game now, without the winners\' reveal?');">
            <input type="hidden" name="action" value="endgame">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button type="submit" class="btn btn-outline-light btn-lg">End game</button>
          </form>

        </div>

        <!-- SKIP AHEAD: choose a later question and jump straight to it (hostgame.js hides this when there is nothing left to skip to) -->
        <form id="jump-form" action="game.php" method="post" class="party-card text-center d-none"
              onsubmit="return confirm(this.getAttribute('data-confirm'));">
          <input type="hidden" name="action" value="jump">
          <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
          <label for="jump-target" class="fw-bold mb-2">Skip ahead to question:</label>
          <div class="d-flex flex-wrap justify-content-center gap-2">
            <select id="jump-target" name="target" class="form-select" style="max-width: 520px;">
              <?php foreach ($all_questions as $q) { ?>
                <option value="<?php echo (int)$q["Position"]; ?>">
                  <?php echo (int)$q["Position"] . ". " . htmlspecialchars($q["Title"]) . ": " . htmlspecialchars(mb_strimwidth($q["QuestionText"], 0, 60, "...")); ?>
                </option>
              <?php } ?>
            </select>
            <button type="submit" class="btn btn-warning">Skip ahead</button>
          </div>
          <p class="small text-muted mt-2 mb-0">Everything in between is skipped. Players are told, and the new question starts after <?php echo SKIP_LEAD_IN_SECONDS; ?> seconds.</p>
        </form>

      </div>

    <?php } else { ?>

      <!-- Tells app.js to show the "Redirecting you..." popup and then go to the dashboard -->
      <div id="auto-redirect" data-url="dashboard.php" data-seconds="5"
           data-title="The game has ended"
           data-text="You are being taken back to the dashboard"></div>

      <div class="party-card text-center">
        <h2>The game has ended</h2>
        <p>The game was ended without the winners' reveal.</p>
        <a href="dashboard.php" class="btn-party d-block text-decoration-none">Back to the dashboard</a>
      </div>

    <?php } ?>

<?php
include "../includes/footer.php";
?>
