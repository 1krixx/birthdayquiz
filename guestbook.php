<?php
/*
   guestbook.php  (goes in the main folder)  -  Phase 10: the GUEST BOOK

   Eight boxes from the printed Guest Book page. Like the wishes, it is saved in our
   database (always) and copied to Formspree (if a Formspree address is filled in in includes/config.php).
   It is NOT a quiz answer and never changes the score.
*/

include "includes/db.php";
include "includes/functions.php";
include "includes/config.php";

$player = written_player($conn);
$error = "";

// The boxes: the name in the form, the column in the database, the label on the page, and how long it may be
$fields = array(
    array("name",      "GuestName",       "Name",                                  60,   false),
    array("wherefrom", "WhereFrom",       "Where have you travelled from?",        1000, true),
    array("howknow",   "HowKnow",         "How do you know the birthday honoree?", 1000, true),
    array("remember",  "RememberWhen",    "Remember the time when",                1000, true),
    array("wishes",    "BirthdayWishes",  "Birthday wishes",                       1000, true),
    array("advice",    "Advice",          "Advice for the birthday honoree",       1000, true),
    array("bestpart",  "BestPart",        "The best part of today is",             1000, true),
    array("ways",      "WaysToCelebrate", "3 ways to celebrate",                   1000, true)
);

// ---------------------------------------------------------------------
// THE FORM WAS SENT
// ---------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Clean every box (the Name is one line, the others may have line breaks)
    $value = array();
    foreach ($fields as $field) {
        $raw = isset($_POST[$field[0]]) ? $_POST[$field[0]] : "";
        if ($field[4]) {
            $value[$field[0]] = clean_paragraph($raw, $field[3]);
        } else {
            $value[$field[0]] = clean_line($raw, $field[3]);
        }
    }
    if ($value["name"] == "") {
        $value["name"] = $player["DisplayName"];
    }

    // At least one of the writing boxes must have something in it
    $has_text = false;
    foreach ($fields as $field) {
        if ($field[4] && $value[$field[0]] != "") {
            $has_text = true;
        }
    }

    if (!$has_text) {
        $error = "Please write something in at least one box.";
    } else {

        // 1) SAVE IT (a second send replaces the first, because PlayerID is UNIQUE)
        $save = mysqli_prepare($conn, "INSERT INTO guestbook (RoomID, PlayerID, GuestName, WhereFrom, HowKnow, RememberWhen,
                                                              BirthdayWishes, Advice, BestPart, WaysToCelebrate, SubmittedAt)
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                                       ON DUPLICATE KEY UPDATE GuestName = VALUES(GuestName), WhereFrom = VALUES(WhereFrom),
                                           HowKnow = VALUES(HowKnow), RememberWhen = VALUES(RememberWhen),
                                           BirthdayWishes = VALUES(BirthdayWishes), Advice = VALUES(Advice),
                                           BestPart = VALUES(BestPart), WaysToCelebrate = VALUES(WaysToCelebrate),
                                           SubmittedAt = NOW(), FormspreeSent = 0");
        mysqli_stmt_bind_param($save, "iissssssss", $player["RoomID"], $player["PlayerID"],
            $value["name"], $value["wherefrom"], $value["howknow"], $value["remember"],
            $value["wishes"], $value["advice"], $value["bestpart"], $value["ways"]);
        mysqli_stmt_execute($save);

        // 2) SEND A COPY TO FORMSPREE
        $payload = array(
            "_subject" => "Guest book entry from " . $value["name"] . " (room " . $player["RoomCode"] . ")",
            "activity" => "Guest Book",
            "room" => $player["RoomCode"],
            "player" => $player["DisplayName"]
        );
        foreach ($fields as $field) {
            $payload[$field[2]] = $value[$field[0]];
        }

        if (send_to_formspree($payload)) {
            $mark = mysqli_prepare($conn, "UPDATE guestbook SET FormspreeSent = 1 WHERE PlayerID = ?");
            mysqli_stmt_bind_param($mark, "i", $player["PlayerID"]);
            mysqli_stmt_execute($mark);
        }

        header("Location: guestbook.php?saved=1");
        exit;
    }
}

// ---------------------------------------------------------------------
// SHOW THE FORM (with what the player already wrote, if anything)
// ---------------------------------------------------------------------
$old = array();
foreach ($fields as $field) {
    $old[$field[0]] = "";
}
$old["name"] = $player["DisplayName"];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $old = $value;                    // keep what the player typed
} else {
    $stmt = mysqli_prepare($conn, "SELECT GuestName, WhereFrom, HowKnow, RememberWhen, BirthdayWishes, Advice, BestPart, WaysToCelebrate
                                   FROM guestbook WHERE PlayerID = ?");
    mysqli_stmt_bind_param($stmt, "i", $player["PlayerID"]);
    mysqli_stmt_execute($stmt);
    $saved = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($saved) {
        foreach ($fields as $field) {
            $old[$field[0]] = (string)$saved[$field[1]];
        }
    }
}

$page_title = "Guest Book";
$screen = "player";
$base = "";
include "includes/header.php";
?>

    <div class="sheet-head text-center mb-3">
      <h1 class="sheet-title">Guest Book</h1>
      <div class="double-rule"></div>
    </div>

    <?php if (isset($_GET["saved"])) { ?>
      <div class="alert alert-success text-center">&#10003; Your guest book entry is saved. Thank you! You can still change it below.</div>
    <?php } ?>
    <?php if ($error != "") { ?>
      <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
    <?php } ?>

    <form action="guestbook.php" method="post" class="party-card">

      <?php foreach ($fields as $field) { ?>
        <label class="sheet-label" for="<?php echo $field[0]; ?>"><?php echo htmlspecialchars($field[2]); ?></label>

        <?php if ($field[4]) { ?>
          <textarea id="<?php echo $field[0]; ?>" name="<?php echo $field[0]; ?>" rows="3" maxlength="<?php echo $field[3]; ?>"
                    class="form-control sheet-box mb-3"><?php echo htmlspecialchars($old[$field[0]]); ?></textarea>
        <?php } else { ?>
          <input type="text" id="<?php echo $field[0]; ?>" name="<?php echo $field[0]; ?>" maxlength="<?php echo $field[3]; ?>"
                 class="form-control sheet-box mb-3" value="<?php echo htmlspecialchars($old[$field[0]]); ?>">
        <?php } ?>
      <?php } ?>

      <button type="submit" class="btn-party">Sign the guest book</button>
      <p class="small text-muted text-center mt-2 mb-0">This does not change your score.</p>
    </form>

    <p class="text-center mt-3">
      <a href="written.php" class="btn btn-outline-light">&larr; Back</a>
      <a href="play.php" class="btn btn-outline-light">Back to the game</a>
    </p>

<?php
include "includes/footer.php";
?>
