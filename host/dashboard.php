<?php
/*
   dashboard.php  (goes in the host folder)  -  the host's home page (Phase 3 version)

   If the host already has an open room, this page shows it with a button to go back to it.
   If not, it shows the "Create a room" button.
*/

include "../includes/host_check.php";   // the bouncer: not signed in = sent away
include "../includes/db.php";
include_once "../includes/gamerules.php";    // the slider limits (CODE_MINUTES_MIN and so on)

$admin_id = $_SESSION["admin_id"];
$admin_name = $_SESSION["admin_name"];

// Does this host have an open room? That means: a game in progress (playing),
// or still waiting for players (lobby) with a code that has not expired.
// ExpiresAt > NOW() compares with the database's clock.
$stmt = mysqli_prepare($conn, "SELECT RoomID, RoomCode, TIMESTAMPDIFF(SECOND, NOW(), ExpiresAt) AS SecondsLeft
                               FROM rooms
                               WHERE AdminID = ? AND (Status = 'playing' OR (Status = 'lobby' AND ExpiresAt > NOW()))
                               ORDER BY RoomID DESC LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $admin_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$open_room = mysqli_fetch_assoc($result);     // the room's row, or nothing if there is none

$page_title = "Host Dashboard";
$screen = "host";
$base = "../";
include "../includes/header.php";
?>

    <div class="text-center mb-4">
      <h1>Welcome, <?php echo htmlspecialchars($admin_name); ?>!</h1>
      <p class="lead">Ready to host a party?</p>
    </div>

    <?php if (isset($_GET["closed"])) { ?>
      <div class="alert alert-info text-center">The room was closed.</div>
    <?php } ?>

    <?php if (isset($_GET["error"])) { ?>
      <div class="alert alert-danger text-center">Could not make a room code. Please try again.</div>
    <?php } ?>

    <div class="party-card text-center">

      <?php if ($open_room) { ?>

        <!-- The host already has an open room -->
        <p class="mb-1">You have an open room:</p>
        <p class="display-6 fw-bold"><?php echo htmlspecialchars($open_room["RoomCode"]); ?></p>
        <?php if ($open_room["RoomCode"] == PARTY_ROOM_CODE) { ?>
          <p class="small text-muted">This is the <strong>party room</strong>: the printed QR code works while it is open.</p>
        <?php } ?>
        <a href="room.php?id=<?php echo $open_room["RoomID"]; ?>" class="btn-party d-block text-decoration-none">Go to my room</a>

      <?php } else { ?>

        <!-- No open room: show the Create button. It is a tiny form that sends the host to createroom.php. -->
        <p>Start a new game and share the room code with your guests.</p>
        <form action="createroom.php" method="post">

          <!-- Phase 14: how long the room code works (15 minutes to 5 hours).
               app.js turns the number into words ("2 h 30 min") in the label. -->
          <div class="mb-4 text-start">
            <label for="minutes" class="form-label fw-bold">How long should the room code last?
              <span id="minutes-label" class="text-nowrap"></span></label>
            <input type="range" class="form-range minutes-slider" id="minutes" name="minutes" data-label="minutes-label"
                   min="<?php echo CODE_MINUTES_MIN; ?>" max="<?php echo CODE_MINUTES_MAX; ?>" step="15"
                   value="<?php echo CODE_MINUTES_DEFAULT; ?>">
            <div class="d-flex justify-content-between small text-muted"><span>15 min</span><span>5 hours</span></div>
            <p class="small text-muted mt-2 mb-0">Players can join, and (once the game has started) ask to join, until the code expires.
              Pick longer than the whole game if you want late joiners.</p>
          </div>

          <button type="submit" class="btn-party">Create a room</button>

          <!-- Phase 16: the party room always has the same code, so the printed QR code works for it.
               "party" = "1" tells createroom.php to use that permanent code. -->
          <hr class="my-4">
          <p class="small text-muted mb-2">Or open the <strong>party room</strong>. It always uses the code
            <strong><?php echo PARTY_ROOM_CODE; ?></strong>, so the printed QR code on your posters works while it is open.
            When you close it, anyone who scans is told it is not open.</p>
          <button type="submit" name="party" value="1" class="btn btn-outline-warning btn-lg">Open the party room</button>
        </form>

      <?php } ?>

    </div>

    <!-- GAME SETUP (Phase 10) -->
    <div class="party-card mt-4">
      <h2 class="h4">Get the games ready</h2>
      <p class="small mb-2">Before a game, enter the birthday honoree's real answers. Players never see them.</p>
      <a href="answerkey.php" class="btn btn-primary mb-2">Answer key</a>
      <a href="gameorder.php" class="btn btn-outline-primary mb-2">Order of the games</a>
    </div>

    <!-- PAST ROOMS: the written responses stay here after the party -->
    <?php
    $past = mysqli_prepare($conn, "SELECT RoomID, RoomCode, CreatedAt, Status,
                                          (SELECT COUNT(*) FROM wishes WHERE wishes.RoomID = rooms.RoomID) AS Wishes,
                                          (SELECT COUNT(*) FROM guestbook WHERE guestbook.RoomID = rooms.RoomID) AS Entries
                                   FROM rooms WHERE AdminID = ? ORDER BY RoomID DESC LIMIT 8");
    mysqli_stmt_bind_param($past, "i", $admin_id);
    mysqli_stmt_execute($past);
    $past_result = mysqli_stmt_get_result($past);
    $past_rows = array();
    while ($p = mysqli_fetch_assoc($past_result)) { $past_rows[] = $p; }
    ?>
    <?php if (count($past_rows) > 0) { ?>
      <div class="party-card mt-4">
        <h2 class="h4">Your rooms</h2>
        <?php foreach ($past_rows as $p) { ?>
          <div class="d-flex justify-content-between align-items-center border-bottom py-2">
            <span><strong><?php echo htmlspecialchars($p["RoomCode"]); ?></strong>
              <span class="small text-muted"><?php echo htmlspecialchars($p["CreatedAt"]); ?> &middot; <?php echo htmlspecialchars($p["Status"]); ?></span></span>
            <a href="responses.php?id=<?php echo $p["RoomID"]; ?>" class="btn btn-sm btn-outline-primary">
              Written responses (<?php echo (int)$p["Wishes"] + (int)$p["Entries"]; ?>)
            </a>
          </div>
        <?php } ?>
      </div>
    <?php } ?>

    <p class="text-center mt-4">
      <a href="logout.php" class="btn btn-outline-light">Sign out</a>
    </p>

<?php
include "../includes/footer.php";
?>
