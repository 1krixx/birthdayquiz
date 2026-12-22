<?php
/*
   play.php  (Phase 7)  -  the player's screen DURING the game

   PHP only builds the empty frame. assets/js/play.js asks api/game_state.php every
   2 seconds and fills the frame: the question, the answer buttons, or a waiting message.
*/

include "includes/db.php";
include "includes/functions.php";

// WHO IS THIS? The secret token in the cookie tells us.
$player = get_current_player($conn);

if (!$player) {
    header("Location: index.php");
    exit;
}

// The game has not started: this player belongs in the waiting room
if ($player["Status"] == "lobby") {
    header("Location: lobby.php");
    exit;
}

// A player who joined a running game and is still waiting for the host's answer (Phase 14)
if ($player["Status"] == "pending" || $player["Status"] == "declined") {
    header("Location: waiting.php");
    exit;
}

// The winners' reveal has started
if ($player["Status"] == "results") {
    header("Location: results.php");
    exit;
}

// The game is over or the room was closed: forget this player and go to the join page
if ($player["Status"] != "playing") {
    clear_player_cookie();
    header("Location: index.php?" . ($player["Status"] == "finished" ? "ended=1" : "closed=1"));
    exit;
}

// Note that this player is still here
$seen = mysqli_prepare($conn, "UPDATE players SET LastSeen = NOW() WHERE PlayerID = ?");
mysqli_stmt_bind_param($seen, "i", $player["PlayerID"]);
mysqli_stmt_execute($seen);

$page_title = "Game";
$screen = "player";
$base = "";
$page_script = "assets/js/play.js";
include "includes/header.php";
?>

    <!-- The "sheet" heading, like the printed game sheets: a boxed stencil title,
         the instructions in capitals, and a double line. play.js fills these in. -->
    <div class="sheet-head text-center mb-3">
      <h1 id="play-head" class="sheet-title">Get ready!</h1>
      <p id="play-instructions" class="sheet-instructions mb-1"></p>
      <p id="play-progress" class="sheet-progress mb-0"></p>
      <div class="double-rule"></div>
    </div>

    <!-- data-api tells play.js which page to ask for the live information -->
    <div id="play" class="party-card text-center" data-api="api/game_state.php">

      <!-- THE CLOCK: a big number and a bar that empties (play.js fills it in) -->
      <div id="play-clock" class="clock-wrap d-none">
        <div id="play-clock-number" class="clock-number"></div>
        <div class="clock-track"><div id="play-clock-bar" class="clock-bar"></div></div>
      </div>

      <!-- The question -->
      <h2 id="play-question" class="h3 question-text"></h2>

      <!-- The answer buttons or the typing box. play.js builds them. -->
      <div id="play-answers"></div>

      <!-- Waiting messages -->
      <p id="play-message" class="fs-5 mb-1">The first question is coming up...</p>
      <p id="play-result" class="fs-3 fw-bold mb-1"></p>
      <p id="play-correct" class="fs-5 fw-bold mb-1 correct-answer"></p>
      <p id="play-yours" class="your-answer mb-1"></p>
      <div id="play-dots" class="waiting-dots" aria-hidden="true"><span>&bull;</span><span>&bull;</span><span>&bull;</span></div>

    </div>

    <!-- The written activities never block the game: the player can pop over and come back -->
    <p class="text-center mt-3">
      <a href="written.php" class="btn btn-outline-light">&#9997;&#65039; Wishes and Guest Book</a>
    </p>

<?php
include "includes/footer.php";
?>
