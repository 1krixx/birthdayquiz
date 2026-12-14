<?php
/*
   game.php  (goes in the host folder)  -  Phase 7: the host's game screen

   The host controls the game from here:
     Next question  - shows the next question and opens it for answers
     Close question - shuts the answers early (it also closes by itself when every
                      connected player has answered)
     End game       - finishes the game

   PHP handles the button clicks and builds the frame. assets/js/hostgame.js asks
   api/host_game_state.php every 2 seconds and fills in the question and the progress.
*/

include "../includes/host_check.php";
include "../includes/db.php";

$admin_id = $_SESSION["admin_id"];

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

    // NEXT QUESTION
    if ($action == "next") {

        // Read where the game is up to. The room must be this host's own, and playing.
        $stmt = mysqli_prepare($conn, "SELECT CurrentPosition, QuestionState FROM rooms
                                       WHERE RoomID = ? AND AdminID = ? AND Status = 'playing'");
        mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($stmt);
        $info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        // Only when no question is open (before the first one, or after one has closed)
        if ($info && ($info["QuestionState"] == "ready" || $info["QuestionState"] == "closed")) {

            // Which question comes next? The one with the smallest Position above the current one.
            $next_stmt = mysqli_prepare($conn, "SELECT Position FROM questions WHERE Position > ? ORDER BY Position LIMIT 1");
            mysqli_stmt_bind_param($next_stmt, "i", $info["CurrentPosition"]);
            mysqli_stmt_execute($next_stmt);
            $next = mysqli_fetch_assoc(mysqli_stmt_get_result($next_stmt));

            if ($next) {
                // Open it. The WHERE part repeats the checks, so a double click cannot skip
                // a question: the second click finds the question already open and changes nothing.
                $open = mysqli_prepare($conn, "UPDATE rooms
                                               SET CurrentPosition = ?, QuestionState = 'open', QuestionOpenedAt = NOW()
                                               WHERE RoomID = ? AND AdminID = ? AND Status = 'playing'
                                               AND QuestionState IN ('ready', 'closed') AND CurrentPosition = ?");
                mysqli_stmt_bind_param($open, "iiii", $next["Position"], $room_id, $admin_id, $info["CurrentPosition"]);
                mysqli_stmt_execute($open);
            }
        }
    }

    // CLOSE THE QUESTION (stop accepting answers)
    if ($action == "close") {
        $close = mysqli_prepare($conn, "UPDATE rooms SET QuestionState = 'closed'
                                        WHERE RoomID = ? AND AdminID = ? AND Status = 'playing' AND QuestionState = 'open'");
        mysqli_stmt_bind_param($close, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($close);
    }

    // END THE GAME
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
        <h1>Room <?php echo htmlspecialchars($room["RoomCode"]); ?></h1>
        <p class="lead"><strong id="player-count">0</strong> players in the game</p>
      </div>

      <!-- data-api tells hostgame.js which page to ask for the live information -->
      <div id="host-game" data-api="../api/host_game_state.php?room=<?php echo $room["RoomID"]; ?>">

        <div class="party-card">

          <p id="game-section" class="text-uppercase fw-bold small text-muted mb-1"></p>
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
          <p id="waiting-title" class="small mb-1 d-none">Still to answer:</p>
          <div id="waiting-list"></div>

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

          <form action="game.php" method="post" onsubmit="return confirm('End the game now?');">
            <input type="hidden" name="action" value="endgame">
            <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
            <button type="submit" class="btn btn-outline-light btn-lg">End game</button>
          </form>

        </div>

        <p id="last-note" class="text-center d-none">That was the last question. The winners' reveal is added in Phase 9. For now, press End game.</p>

      </div>

    <?php } else { ?>

      <div class="party-card text-center">
        <h2>The game has ended</h2>
        <p>The final results screen is added in Phase 9.</p>
        <a href="dashboard.php" class="btn-party d-block text-decoration-none">Back to the dashboard</a>
      </div>

    <?php } ?>

<?php
include "../includes/footer.php";
?>