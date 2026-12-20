<?php
/*
   responses.php  (goes in the host folder)  -  Phase 10: WRITTEN ACTIVITIES / GUEST RESPONSES

   A page just for the host, separate from the game controls. It shows what guests wrote in
   Wishes for the Birthday Honoree and in the Guest Book.
     ?view=activity  - grouped by activity (all wishes, then all guest book entries)
     ?view=guest     - grouped by guest (one card per guest)
     &big=1          - BIG TEXT mode, easy to read on a large screen or projector
   Nothing here is shown to players, and none of it affects any score.
*/

include "../includes/host_check.php";
include "../includes/db.php";

$admin_id = $_SESSION["admin_id"];

$room_id = 0;
if (isset($_GET["id"])) {
    $room_id = (int)$_GET["id"];
}

// The room must belong to this host
$stmt = mysqli_prepare($conn, "SELECT RoomID, RoomCode, Status FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$room) {
    header("Location: dashboard.php");
    exit;
}

$view = (isset($_GET["view"]) && $_GET["view"] == "guest") ? "guest" : "activity";
$big = isset($_GET["big"]);

// Load every wish and every guest book entry of this room
$wishes = array();
$w_stmt = mysqli_prepare($conn, "SELECT wishes.*, players.DisplayName FROM wishes
                                 JOIN players ON players.PlayerID = wishes.PlayerID
                                 WHERE wishes.RoomID = ? ORDER BY players.DisplayName");
mysqli_stmt_bind_param($w_stmt, "i", $room_id);
mysqli_stmt_execute($w_stmt);
$w_result = mysqli_stmt_get_result($w_stmt);
while ($row = mysqli_fetch_assoc($w_result)) {
    $wishes[$row["PlayerID"]] = $row;
}

$entries = array();
$g_stmt = mysqli_prepare($conn, "SELECT guestbook.*, players.DisplayName FROM guestbook
                                 JOIN players ON players.PlayerID = guestbook.PlayerID
                                 WHERE guestbook.RoomID = ? ORDER BY players.DisplayName");
mysqli_stmt_bind_param($g_stmt, "i", $room_id);
mysqli_stmt_execute($g_stmt);
$g_result = mysqli_stmt_get_result($g_stmt);
while ($row = mysqli_fetch_assoc($g_result)) {
    $entries[$row["PlayerID"]] = $row;
}

// Two small helpers that draw one wish card and one guest book card.
// nl2br turns line breaks into <br>, and htmlspecialchars makes the text safe to show.
function draw_wish($wish) {
    $lines = array("I hope you enjoy" => "HopeEnjoy", "I hope you love" => "HopeLove", "I hope you never" => "HopeNever",
                   "I hope you always" => "HopeAlways", "I hope you remember" => "HopeRemember");
    echo '<div class="written-card">';
    echo '<div class="written-who">&#127873; Wishes from ' . htmlspecialchars($wish["DisplayName"]) . '</div>';
    foreach ($lines as $label => $column) {
        if ($wish[$column] != "") {
            echo '<p class="written-line"><span class="written-label">' . htmlspecialchars($label) . '</span> ' . htmlspecialchars($wish[$column]) . '</p>';
        }
    }
    echo '<p class="written-love">Love, ' . htmlspecialchars($wish["LoveFrom"]) . '</p>';
    echo '</div>';
}

function draw_entry($entry) {
    $boxes = array("Where have you travelled from?" => "WhereFrom", "How do you know the birthday honoree?" => "HowKnow",
                   "Remember the time when" => "RememberWhen", "Birthday wishes" => "BirthdayWishes",
                   "Advice for the birthday honoree" => "Advice", "The best part of today is" => "BestPart",
                   "3 ways to celebrate" => "WaysToCelebrate");
    echo '<div class="written-card">';
    echo '<div class="written-who">&#128214; Guest book: ' . htmlspecialchars($entry["GuestName"]) . '</div>';
    foreach ($boxes as $label => $column) {
        if (trim((string)$entry[$column]) != "") {
            echo '<p class="written-line"><span class="written-label">' . htmlspecialchars($label) . '</span><br>'
               . nl2br(htmlspecialchars($entry[$column])) . '</p>';
        }
    }
    echo '</div>';
}

$page_title = "Written responses";
$screen = "host";
$base = "../";
include "../includes/header.php";

// Addresses for the tabs (they keep the big-text setting)
$big_part = $big ? "&big=1" : "";
$link = "responses.php?id=" . $room_id;
?>

    <div class="text-center mb-3">
      <h1>Written activities</h1>
      <p class="lead mb-1">Room <?php echo htmlspecialchars($room["RoomCode"]); ?> &middot;
        <?php echo count($wishes); ?> wishes &middot; <?php echo count($entries); ?> guest book entries</p>
      <p class="small">These are separate from the game. They never change anyone's score.</p>
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
      <a href="<?php echo $link; ?>&view=activity<?php echo $big_part; ?>" class="btn <?php echo $view == "activity" ? "btn-light" : "btn-outline-light"; ?>">By activity</a>
      <a href="<?php echo $link; ?>&view=guest<?php echo $big_part; ?>" class="btn <?php echo $view == "guest" ? "btn-light" : "btn-outline-light"; ?>">By guest</a>
      <a href="<?php echo $link; ?>&view=<?php echo $view; ?><?php echo $big ? "" : "&big=1"; ?>" class="btn btn-outline-warning"><?php echo $big ? "Normal size" : "Big text (for a screen)"; ?></a>
      <button type="button" class="btn btn-outline-light" onclick="window.print()">Print</button>
      <a href="<?php echo (isset($_GET["from"]) && $_GET["from"] == "results") ? "results.php" : "dashboard.php"; ?><?php echo (isset($_GET["from"]) && $_GET["from"] == "results") ? "?id=" . $room_id : ""; ?>" class="btn btn-outline-light">&larr; Back</a>
    </div>

    <div class="<?php echo $big ? "written-big" : ""; ?>">

    <?php if ($view == "activity") { ?>

      <h2 class="h3 text-center">Wishes for the Birthday Honoree</h2>
      <?php if (count($wishes) == 0) { ?><p class="text-center">No wishes yet.</p><?php } ?>
      <?php foreach ($wishes as $wish) { draw_wish($wish); } ?>

      <h2 class="h3 text-center mt-5">Guest Book</h2>
      <?php if (count($entries) == 0) { ?><p class="text-center">No guest book entries yet.</p><?php } ?>
      <?php foreach ($entries as $entry) { draw_entry($entry); } ?>

    <?php } else {

        // BY GUEST: everyone in the room who wrote anything
        $guests = array();
        foreach ($wishes as $id => $wish) { $guests[$id] = $wish["DisplayName"]; }
        foreach ($entries as $id => $entry) { $guests[$id] = $entry["DisplayName"]; }
        asort($guests);

        if (count($guests) == 0) { ?><p class="text-center">Nobody has written anything yet.</p><?php }

        foreach ($guests as $id => $name) { ?>
          <h2 class="h4 mt-4"><?php echo htmlspecialchars($name); ?></h2>
          <?php
            if (isset($wishes[$id])) { draw_wish($wishes[$id]); }
            if (isset($entries[$id])) { draw_entry($entries[$id]); }
          ?>
        <?php }
    } ?>

    </div>

<?php
include "../includes/footer.php";
?>
