<?php
/*
   wishes.php  (goes in the main folder)  -  Phase 10: WISHES FOR THE BIRTHDAY HONOREE

   Five sentences to finish ("I hope you enjoy ...") and a "Love, <name>" line.
   This is NOT a quiz answer: it never changes the score.

   When the player presses Send:
     1) the wish is saved in OUR database (always),
     2) a copy is sent to Formspree (only if a Formspree address in includes/config.php is filled in).
   If Formspree is slow or down, the wish is still safely saved.
*/

include "includes/db.php";
include "includes/functions.php";
include "includes/config.php";

$player = written_player($conn);
$error = "";

// ---------------------------------------------------------------------
// THE FORM WAS SENT
// ---------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Clean each answer: one line, at most 255 characters
    $enjoy = clean_line(isset($_POST["enjoy"]) ? $_POST["enjoy"] : "", 255);
    $love = clean_line(isset($_POST["love"]) ? $_POST["love"] : "", 255);
    $never = clean_line(isset($_POST["never"]) ? $_POST["never"] : "", 255);
    $always = clean_line(isset($_POST["always"]) ? $_POST["always"] : "", 255);
    $remember = clean_line(isset($_POST["remember"]) ? $_POST["remember"] : "", 255);
    $from = clean_line(isset($_POST["from"]) ? $_POST["from"] : "", 60);

    if ($from == "") {
        $from = $player["DisplayName"];       // "Love, ..." falls back to the player's name
    }

    if ($enjoy == "" && $love == "" && $never == "" && $always == "" && $remember == "") {
        $error = "Please finish at least one sentence.";
    } else {

        // 1) SAVE IT. PlayerID is UNIQUE, so a second send REPLACES the first (ON DUPLICATE KEY UPDATE).
        $save = mysqli_prepare($conn, "INSERT INTO wishes (RoomID, PlayerID, HopeEnjoy, HopeLove, HopeNever, HopeAlways, HopeRemember, LoveFrom, SubmittedAt)
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                                       ON DUPLICATE KEY UPDATE HopeEnjoy = VALUES(HopeEnjoy), HopeLove = VALUES(HopeLove),
                                           HopeNever = VALUES(HopeNever), HopeAlways = VALUES(HopeAlways),
                                           HopeRemember = VALUES(HopeRemember), LoveFrom = VALUES(LoveFrom), SubmittedAt = NOW(),
                                           FormspreeSent = 0");
        mysqli_stmt_bind_param($save, "iissssss", $player["RoomID"], $player["PlayerID"], $enjoy, $love, $never, $always, $remember, $from);
        mysqli_stmt_execute($save);

        // 2) SEND A COPY TO FORMSPREE
        $sent = send_to_formspree(array(
            "_subject" => "Wishes from " . $player["DisplayName"] . " (room " . $player["RoomCode"] . ")",
            "activity" => "Wishes for the Birthday Honoree",
            "room" => $player["RoomCode"],
            "player" => $player["DisplayName"],
            "I hope you enjoy" => $enjoy,
            "I hope you love" => $love,
            "I hope you never" => $never,
            "I hope you always" => $always,
            "I hope you remember" => $remember,
            "Love" => $from
        ));

        if ($sent) {
            $mark = mysqli_prepare($conn, "UPDATE wishes SET FormspreeSent = 1 WHERE PlayerID = ?");
            mysqli_stmt_bind_param($mark, "i", $player["PlayerID"]);
            mysqli_stmt_execute($mark);
        }

        // Reload the page so a refresh does not send it twice
        header("Location: wishes.php?saved=1");
        exit;
    }
}

// ---------------------------------------------------------------------
// SHOW THE FORM (with what the player already wrote, if anything)
// ---------------------------------------------------------------------
$old = array("HopeEnjoy" => "", "HopeLove" => "", "HopeNever" => "", "HopeAlways" => "", "HopeRemember" => "", "LoveFrom" => $player["DisplayName"]);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // The form had a problem: keep what the player typed
    $old = array("HopeEnjoy" => $enjoy, "HopeLove" => $love, "HopeNever" => $never, "HopeAlways" => $always, "HopeRemember" => $remember, "LoveFrom" => $from);
} else {
    $stmt = mysqli_prepare($conn, "SELECT HopeEnjoy, HopeLove, HopeNever, HopeAlways, HopeRemember, LoveFrom FROM wishes WHERE PlayerID = ?");
    mysqli_stmt_bind_param($stmt, "i", $player["PlayerID"]);
    mysqli_stmt_execute($stmt);
    $saved = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($saved) {
        $old = $saved;
    }
}

$page_title = "Wishes";
$screen = "player";
$base = "";
include "includes/header.php";
?>

    <div class="sheet-head text-center mb-3">
      <h1 class="sheet-title sheet-title-small">Wishes for the Birthday Honoree</h1>
      <div class="double-rule"></div>
    </div>

    <?php if (isset($_GET["saved"])) { ?>
      <div class="alert alert-success text-center">&#10003; Your wishes are saved. Thank you! You can still change them below.</div>
    <?php } ?>
    <?php if ($error != "") { ?>
      <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
    <?php } ?>

    <form action="wishes.php" method="post" class="party-card">

      <label class="sheet-label" for="enjoy">I hope you enjoy</label>
      <input type="text" id="enjoy" name="enjoy" maxlength="255" class="form-control sheet-line mb-3" value="<?php echo htmlspecialchars($old["HopeEnjoy"]); ?>">

      <label class="sheet-label" for="love">I hope you love</label>
      <input type="text" id="love" name="love" maxlength="255" class="form-control sheet-line mb-3" value="<?php echo htmlspecialchars($old["HopeLove"]); ?>">

      <label class="sheet-label" for="never">I hope you never</label>
      <input type="text" id="never" name="never" maxlength="255" class="form-control sheet-line mb-3" value="<?php echo htmlspecialchars($old["HopeNever"]); ?>">

      <label class="sheet-label" for="always">I hope you always</label>
      <input type="text" id="always" name="always" maxlength="255" class="form-control sheet-line mb-3" value="<?php echo htmlspecialchars($old["HopeAlways"]); ?>">

      <label class="sheet-label" for="remember">I hope you remember</label>
      <input type="text" id="remember" name="remember" maxlength="255" class="form-control sheet-line mb-3" value="<?php echo htmlspecialchars($old["HopeRemember"]); ?>">

      <label class="sheet-label" for="from">Love,</label>
      <input type="text" id="from" name="from" maxlength="60" class="form-control sheet-line mb-4" value="<?php echo htmlspecialchars($old["LoveFrom"]); ?>">

      <button type="submit" class="btn-party">Send my wishes</button>
      <p class="small text-muted text-center mt-2 mb-0">This does not change your score.</p>
    </form>

    <p class="text-center mt-3">
      <a href="written.php" class="btn btn-outline-light">&larr; Back</a>
      <a href="play.php" class="btn btn-outline-light">Back to the game</a>
    </p>

<?php
include "includes/footer.php";
?>
