<?php
/*
   answerkey.php  (goes in the host folder)  -  Phase 10: the ANSWER KEY

   Here the host tells the app the birthday honoree's real answers:
     Younger or Older  - pick Younger or Older for each invention
     Ever or Never     - pick Yes or No
     This or That      - pick the option the honoree prefers
     Over or Under     - type the REAL number. The app works out Over or Under by itself.
   (Who Knows Best has no key to fill in: you mark those answers yourself during the game.
    You may type an optional note for each one to help you while reviewing.)

   Nothing here is ever sent to players. The key stays in the database and on the server.
   It cannot be changed while a game is running.
*/

include "../includes/host_check.php";
include "../includes/db.php";
include "../includes/functions.php";

$message = "";
$error = "";

// ---------------------------------------------------------------------
// SAVING (a form was sent)
// ---------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["section_id"])) {

    $section_id = (int)$_POST["section_id"];

    if (any_room_playing($conn)) {
        $error = "A game is running right now, so the answer key is locked. Change it after the game.";
    } else {

        // Load this section's questions (the form only changes questions that belong to the section)
        $stmt = mysqli_prepare($conn, "SELECT QuestionID, QuestionText, Options, StatedNumber FROM questions WHERE SectionID = ?");
        mysqli_stmt_bind_param($stmt, "i", $section_id);
        mysqli_stmt_execute($stmt);
        $questions = mysqli_stmt_get_result($stmt);

        $saved = 0;
        while ($q = mysqli_fetch_assoc($questions)) {
            $id = (int)$q["QuestionID"];

            if ($q["StatedNumber"] !== null) {
                // ----- OVER OR UNDER: the host types the real number -----
                $actual = null;
                $typed = isset($_POST["actual"][$id]) ? trim($_POST["actual"][$id]) : "";
                if ($typed != "" && preg_match('/^[0-9]{1,6}$/', $typed)) {
                    $actual = (int)$typed;
                }
                $allow_equal = isset($_POST["equal"][$id]) ? 1 : 0;

                // The buttons: Under, Over and (if switched on) Exactly equal
                $options = "Under\nOver";
                if ($allow_equal == 1) {
                    $options = "Under\nOver\nExactly equal";
                }
                $key = over_under_key((int)$q["StatedNumber"], $actual, $allow_equal);

                $update = mysqli_prepare($conn, "UPDATE questions SET ActualNumber = ?, AllowEqual = ?, Options = ?, CorrectAnswer = ? WHERE QuestionID = ?");
                mysqli_stmt_bind_param($update, "iissi", $actual, $allow_equal, $options, $key, $id);
                mysqli_stmt_execute($update);
                $saved = $saved + 1;

            } elseif (isset($_POST["answer"][$id])) {
                // ----- EVERYTHING ELSE: a chosen option number, or a typed note -----
                $value = trim($_POST["answer"][$id]);
                $options = split_options($q["Options"]);

                if (count($options) > 0) {
                    // Must be "" (not chosen yet) or the NUMBER of one of the options
                    if ($value != "" && (!preg_match('/^[0-9]{1,2}$/', $value) || $value < 1 || $value > count($options))) {
                        continue;
                    }
                } else {
                    $value = clean_line($value, 200);       // a typed answer (an optional note)
                }

                $update = mysqli_prepare($conn, "UPDATE questions SET CorrectAnswer = ? WHERE QuestionID = ?");
                mysqli_stmt_bind_param($update, "si", $value, $id);
                mysqli_stmt_execute($update);
                $saved = $saved + 1;
            }
        }
        $message = "Saved.";
    }
}

// ---------------------------------------------------------------------
// LOAD EVERYTHING TO SHOW
// ---------------------------------------------------------------------
$sections = array();
$result = mysqli_query($conn, "SELECT SectionID, Title, Instructions, Active, NeedsReview FROM sections ORDER BY SortOrder, SectionID");
while ($row = mysqli_fetch_assoc($result)) {
    $sections[] = $row;
}

$problems = key_problems($conn);
$locked = any_room_playing($conn);

$page_title = "Answer key";
$screen = "host";
$base = "../";
include "../includes/header.php";
?>

    <div class="text-center mb-4">
      <h1>Answer key</h1>
      <p class="lead">Only you can see this. Players never receive these answers.</p>
    </div>

    <?php if ($message != "") { ?><div class="alert alert-success text-center"><?php echo htmlspecialchars($message); ?></div><?php } ?>
    <?php if ($error != "") { ?><div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div><?php } ?>
    <?php if ($locked) { ?><div class="alert alert-warning text-center">A game is running, so you can look but not change anything.</div><?php } ?>

    <!-- The checklist: what still has to be filled in before a game can start -->
    <div class="party-card mb-4">
      <?php if (count($problems) == 0) { ?>
        <p class="mb-0 fw-bold text-success">&#10003; The answer key is complete. You can start a game.</p>
      <?php } else { ?>
        <p class="fw-bold mb-2">Still to do before you can start a game (<?php echo count($problems); ?>):</p>
        <ul class="small mb-0">
          <?php foreach (array_slice($problems, 0, 12) as $problem) { ?>
            <li><?php echo htmlspecialchars($problem); ?></li>
          <?php } ?>
          <?php if (count($problems) > 12) { ?><li>...and <?php echo count($problems) - 12; ?> more</li><?php } ?>
        </ul>
      <?php } ?>
    </div>

    <?php foreach ($sections as $section) {

        // This section's questions
        $q_stmt = mysqli_prepare($conn, "SELECT QuestionID, QuestionText, Options, CorrectAnswer, StatedNumber, ActualNumber, AllowEqual
                                         FROM questions WHERE SectionID = ? ORDER BY QuestionID");
        mysqli_stmt_bind_param($q_stmt, "i", $section["SectionID"]);
        mysqli_stmt_execute($q_stmt);
        $q_result = mysqli_stmt_get_result($q_stmt);
    ?>

      <form action="answerkey.php" method="post" class="party-card mb-4">
        <input type="hidden" name="section_id" value="<?php echo $section["SectionID"]; ?>">

        <h2 class="h4 sheet-title-small"><?php echo htmlspecialchars($section["Title"]); ?>
          <?php if ($section["Active"] == 0) { ?><span class="badge bg-secondary">skipped</span><?php } ?>
        </h2>
        <p class="small text-muted"><?php echo htmlspecialchars((string)$section["Instructions"]); ?></p>

        <?php if ($section["NeedsReview"] == 1) { ?>
          <p class="small">You mark these answers yourself while the game runs. A note here is optional: it only helps you when you review.</p>
        <?php } ?>

        <?php while ($q = mysqli_fetch_assoc($q_result)) {
            $id = $q["QuestionID"];
            $options = split_options($q["Options"]);
        ?>
          <div class="key-row">
            <div class="key-label"><?php echo htmlspecialchars($q["QuestionText"]); ?></div>

            <?php if ($q["StatedNumber"] !== null) { ?>

              <!-- OVER OR UNDER: the real number -->
              <div class="key-input">
                <label class="small">Real number (the statement says <?php echo (int)$q["StatedNumber"]; ?>)</label>
                <input type="number" min="0" max="999999" name="actual[<?php echo $id; ?>]" class="form-control"
                       value="<?php echo $q["ActualNumber"] === null ? "" : (int)$q["ActualNumber"]; ?>" <?php if ($locked) { echo "disabled"; } ?>>
                <label class="small d-block mt-1">
                  <input type="checkbox" name="equal[<?php echo $id; ?>]" <?php if ($q["AllowEqual"] == 1) { echo "checked"; } ?> <?php if ($locked) { echo "disabled"; } ?>>
                  Add an "Exactly equal" button
                </label>
                <?php
                  if ($q["ActualNumber"] !== null) {
                      if ($q["ActualNumber"] > $q["StatedNumber"]) { echo '<span class="small text-success">So the right answer is Over.</span>'; }
                      elseif ($q["ActualNumber"] < $q["StatedNumber"]) { echo '<span class="small text-success">So the right answer is Under.</span>'; }
                      elseif ($q["AllowEqual"] == 1) { echo '<span class="small text-success">So the right answer is Exactly equal.</span>'; }
                      else { echo '<span class="small text-danger fw-bold">&#9888; The real number equals the statement. Neither Over nor Under is right: change the number or tick "Exactly equal".</span>'; }
                  }
                ?>
              </div>

            <?php } elseif (count($options) > 0) { ?>

              <!-- A CHOICE: pick the right option -->
              <div class="key-input">
                <select name="answer[<?php echo $id; ?>]" class="form-select" <?php if ($locked) { echo "disabled"; } ?>>
                  <option value="">- choose -</option>
                  <?php foreach ($options as $i => $option) { ?>
                    <option value="<?php echo $i + 1; ?>" <?php if ((string)$q["CorrectAnswer"] === (string)($i + 1)) { echo "selected"; } ?>>
                      <?php echo htmlspecialchars($option); ?>
                    </option>
                  <?php } ?>
                </select>
              </div>

            <?php } else { ?>

              <!-- A TYPED question: an optional note for the host -->
              <div class="key-input">
                <input type="text" name="answer[<?php echo $id; ?>]" maxlength="200" class="form-control"
                       placeholder="Optional: the right answer, to help you review"
                       value="<?php echo htmlspecialchars((string)$q["CorrectAnswer"]); ?>" <?php if ($locked) { echo "disabled"; } ?>>
              </div>

            <?php } ?>
          </div>
        <?php } ?>

        <?php if (!$locked) { ?>
          <button type="submit" class="btn-party mt-3">Save <?php echo htmlspecialchars($section["Title"]); ?></button>
        <?php } ?>
      </form>

    <?php } ?>

    <p class="text-center">
      <a href="gameorder.php" class="btn btn-outline-light">Order of the games</a>
      <a href="dashboard.php" class="btn btn-outline-light">Back to the dashboard</a>
    </p>

<?php
include "../includes/footer.php";
?>
