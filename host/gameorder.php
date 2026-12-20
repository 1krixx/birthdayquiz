<?php
/*
   gameorder.php  (goes in the host folder)  -  Phase 10: the ORDER of the games

   The host can move each game up or down, and skip a game (or put it back).
   After every change renumber_questions() (in functions.php) gives the questions
   their new places. This is locked while a game is running.
*/

include "../includes/host_check.php";
include "../includes/db.php";
include "../includes/functions.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["section_id"]) && isset($_POST["action"])) {

    $section_id = (int)$_POST["section_id"];
    $action = $_POST["action"];

    if (any_room_playing($conn)) {
        $error = "A game is running right now. Change the order after it ends.";
    } else {

        // First tidy the SortOrder numbers into 1, 2, 3 ... so moving is simple
        $all = mysqli_query($conn, "SELECT SectionID FROM sections ORDER BY SortOrder, SectionID");
        $ids = array();
        while ($row = mysqli_fetch_assoc($all)) {
            $ids[] = (int)$row["SectionID"];
        }

        $index = array_search($section_id, $ids);

        if ($index !== false) {
            if ($action == "up" && $index > 0) {
                // swap with the one above
                $temp = $ids[$index - 1]; $ids[$index - 1] = $ids[$index]; $ids[$index] = $temp;
            }
            if ($action == "down" && $index < count($ids) - 1) {
                $temp = $ids[$index + 1]; $ids[$index + 1] = $ids[$index]; $ids[$index] = $temp;
            }

            // Save the new order
            $set = mysqli_prepare($conn, "UPDATE sections SET SortOrder = ? WHERE SectionID = ?");
            foreach ($ids as $i => $id) {
                $order = $i + 1;
                mysqli_stmt_bind_param($set, "ii", $order, $id);
                mysqli_stmt_execute($set);
            }

            // Skip or include
            if ($action == "skip" || $action == "include") {
                $active = ($action == "include") ? 1 : 0;
                $flag = mysqli_prepare($conn, "UPDATE sections SET Active = ? WHERE SectionID = ?");
                mysqli_stmt_bind_param($flag, "ii", $active, $section_id);
                mysqli_stmt_execute($flag);
            }

            renumber_questions($conn);
        }

        header("Location: gameorder.php");
        exit;
    }
}

$sections = array();
$result = mysqli_query($conn, "SELECT sections.SectionID, sections.Title, sections.Active, sections.NeedsReview,
                                      (SELECT COUNT(*) FROM questions WHERE questions.SectionID = sections.SectionID) AS Items
                               FROM sections ORDER BY sections.SortOrder, sections.SectionID");
while ($row = mysqli_fetch_assoc($result)) {
    $sections[] = $row;
}

$page_title = "Order of the games";
$screen = "host";
$base = "../";
include "../includes/header.php";
?>

    <div class="text-center mb-4">
      <h1>Order of the games</h1>
      <p class="lead">The games are played from the top down. Skipped games are left out.</p>
    </div>

    <?php if ($error != "") { ?><div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div><?php } ?>

    <div class="party-card">
      <?php foreach ($sections as $number => $section) { ?>
        <div class="order-row <?php if ($section["Active"] == 0) { echo "order-skipped"; } ?>">
          <div class="order-title">
            <?php echo $number + 1; ?>. <?php echo htmlspecialchars($section["Title"]); ?>
            <span class="small text-muted">(<?php echo (int)$section["Items"]; ?> items<?php if ($section["NeedsReview"] == 1) { echo ", you mark the answers"; } ?>)</span>
            <?php if ($section["Active"] == 0) { ?><span class="badge bg-secondary">skipped</span><?php } ?>
          </div>

          <form action="gameorder.php" method="post" class="order-buttons">
            <input type="hidden" name="section_id" value="<?php echo $section["SectionID"]; ?>">
            <button type="submit" name="action" value="up" class="btn btn-sm btn-outline-secondary" <?php if ($number == 0) { echo "disabled"; } ?>>&uarr; Up</button>
            <button type="submit" name="action" value="down" class="btn btn-sm btn-outline-secondary" <?php if ($number == count($sections) - 1) { echo "disabled"; } ?>>&darr; Down</button>
            <?php if ($section["Active"] == 1) { ?>
              <button type="submit" name="action" value="skip" class="btn btn-sm btn-outline-danger">Skip</button>
            <?php } else { ?>
              <button type="submit" name="action" value="include" class="btn btn-sm btn-outline-success">Put back</button>
            <?php } ?>
          </form>
        </div>
      <?php } ?>
    </div>

    <p class="text-center mt-4">
      <a href="answerkey.php" class="btn btn-outline-light">Answer key</a>
      <a href="dashboard.php" class="btn btn-outline-light">Back to the dashboard</a>
    </p>

<?php
include "../includes/footer.php";
?>
