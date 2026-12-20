<?php
/*
   written.php  (goes in the main folder)  -  Phase 10: the written activities menu

   Two activities that are NOT part of the quiz and NEVER change anyone's score:
     Wishes for the Birthday Honoree, and the Guest Book.
   Players can write them at any time: while waiting, between games, or after the quiz.
*/

include "includes/db.php";
include "includes/functions.php";

$player = written_player($conn);

// Which ones has this player already sent?
$w = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM wishes WHERE PlayerID = ?");
mysqli_stmt_bind_param($w, "i", $player["PlayerID"]);
mysqli_stmt_execute($w);
$wish_done = mysqli_fetch_assoc(mysqli_stmt_get_result($w))["total"] > 0;

$g = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM guestbook WHERE PlayerID = ?");
mysqli_stmt_bind_param($g, "i", $player["PlayerID"]);
mysqli_stmt_execute($g);
$guest_done = mysqli_fetch_assoc(mysqli_stmt_get_result($g))["total"] > 0;

$page_title = "Written activities";
$screen = "player";
$base = "";
include "includes/header.php";
?>

    <div class="sheet-head text-center mb-3">
      <h1 class="sheet-title">Write something</h1>
      <p class="sheet-instructions mb-1">These do not count for points</p>
      <div class="double-rule"></div>
    </div>

    <div class="party-card text-center">

      <a href="wishes.php" class="btn-party d-block text-decoration-none mb-3">
        &#127873; Wishes for the Birthday Honoree
        <?php if ($wish_done) { ?><br><small>&#10003; sent (you can change it)</small><?php } ?>
      </a>

      <a href="guestbook.php" class="btn-party d-block text-decoration-none mb-3">
        &#128214; Guest Book
        <?php if ($guest_done) { ?><br><small>&#10003; sent (you can change it)</small><?php } ?>
      </a>

      <hr>
      <a href="play.php" class="btn btn-outline-secondary">&larr; Back to the game</a>
    </div>

<?php
include "includes/footer.php";
?>
