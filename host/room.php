<?php
/*
   room.php  (goes in the host folder)  -  Phase 3: the host's room page

   Shows the room code in big letters, with a countdown to when the code expires.
   Buttons: get a new code, or close the room.
   Phase 5: the player list and count update by themselves (assets/js/hostroom.js).
   Phase 6: the Start game button works, and a started game moves to host/game.php.
*/

include "../includes/host_check.php";
include "../includes/db.php";
include "../includes/functions.php";

$admin_id = $_SESSION["admin_id"];

// Which room? It arrives in the address, for example room.php?id=3
$room_id = 0;
if (isset($_GET["id"])) {
    $room_id = (int)$_GET["id"];
}

// ---------------------------------------------------------------------
// A BUTTON WAS CLICKED
// ---------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && isset($_POST["room_id"])) {

    $room_id = (int)$_POST["room_id"];

    // GET A NEW CODE (this also gives the room fresh time: the minutes chosen on the slider)
    if ($_POST["action"] == "newcode") {

        $minutes = code_minutes_from_post();
        $new_code = make_room_code($conn);

        if ($new_code != "") {
            // "AND AdminID = ?" means a host can only change THEIR OWN rooms.
            // "AND Status = 'lobby'" means the code can only change before the game starts.
            $update = mysqli_prepare($conn, "UPDATE rooms
                                             SET RoomCode = ?, ExpiresAt = DATE_ADD(NOW(), INTERVAL ? MINUTE)
                                             WHERE RoomID = ? AND AdminID = ? AND Status = 'lobby' AND RoomCode <> ?");
            // (Phase 16: "AND RoomCode <> ?" - the party room keeps its permanent code, so the printed QR code never breaks)
            $party_code = PARTY_ROOM_CODE;
            mysqli_stmt_bind_param($update, "siiis", $new_code, $minutes, $room_id, $admin_id, $party_code);
            mysqli_stmt_execute($update);
        }

        // Reload the page so a refresh does not repeat the action
        header("Location: room.php?id=" . $room_id . "&newcode=" . $minutes);
        exit;
    }

    // CHANGE THE TIME (Phase 14): the SAME code, but it now lasts the chosen minutes from this moment.
    // Useful when the code is printed on a poster and must not change.
    if ($_POST["action"] == "settime") {

        $minutes = code_minutes_from_post();

        $update = mysqli_prepare($conn, "UPDATE rooms SET ExpiresAt = DATE_ADD(NOW(), INTERVAL ? MINUTE)
                                         WHERE RoomID = ? AND AdminID = ? AND Status = 'lobby'");
        mysqli_stmt_bind_param($update, "iii", $minutes, $room_id, $admin_id);
        mysqli_stmt_execute($update);

        header("Location: room.php?id=" . $room_id . "&settime=" . $minutes);
        exit;
    }

    // CLOSE THE ROOM
    if ($_POST["action"] == "closeroom") {

        $close = mysqli_prepare($conn, "UPDATE rooms SET Status = 'closed'
                                        WHERE RoomID = ? AND AdminID = ? AND Status = 'lobby'");
        mysqli_stmt_bind_param($close, "ii", $room_id, $admin_id);
        mysqli_stmt_execute($close);

        header("Location: dashboard.php?closed=1");
        exit;
    }
}

// ---------------------------------------------------------------------
// LOAD THE ROOM
// ---------------------------------------------------------------------
// TIMESTAMPDIFF(SECOND, NOW(), ExpiresAt) = the number of seconds from now until the code
// expires (negative if it has already expired). The database works it out with its own clock.
$stmt = mysqli_prepare($conn, "SELECT RoomID, RoomCode, Status, TIMESTAMPDIFF(SECOND, NOW(), ExpiresAt) AS SecondsLeft
                               FROM rooms WHERE RoomID = ? AND AdminID = ?");
mysqli_stmt_bind_param($stmt, "ii", $room_id, $admin_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$room = mysqli_fetch_assoc($result);

// No such room, or it belongs to a different host: go back to the dashboard
if (!$room) {
    header("Location: dashboard.php");
    exit;
}

// The players who have joined this room, in the order they joined
$players_stmt = mysqli_prepare($conn, "SELECT DisplayName FROM players WHERE RoomID = ? ORDER BY JoinedAt, PlayerID");
mysqli_stmt_bind_param($players_stmt, "i", $room_id);
mysqli_stmt_execute($players_stmt);
$players_result = mysqli_stmt_get_result($players_stmt);
$player_count = mysqli_num_rows($players_result);

// The game already started: the host belongs on the game screen, not here
if ($room["Status"] == "playing") {
    header("Location: game.php?id=" . $room["RoomID"]);
    exit;
}
if ($room["Status"] == "results") {
    header("Location: results.php?id=" . $room["RoomID"]);
    exit;
}

$seconds_left = (int)$room["SecondsLeft"];
$is_lobby = ($room["Status"] == "lobby");
$is_expired = ($is_lobby && $seconds_left <= 0);

// The web address players should open. $_SERVER holds information about this request.
// We work out "http" or "https", then the website name, then the folder of the game.
$scheme = "http";
if (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] != "off") {
    $scheme = "https";
}
if (isset($_SERVER["HTTP_X_FORWARDED_PROTO"]) && $_SERVER["HTTP_X_FORWARDED_PROTO"] == "https") {
    $scheme = "https";      // online hosts such as Render tell us this way
}
// This file is /something/host/room.php. Going up two levels gives the game's main folder.
$app_folder = rtrim(dirname(dirname($_SERVER["SCRIPT_NAME"])), "/\\");
$join_address = $scheme . "://" . $_SERVER["HTTP_HOST"] . $app_folder . "/";

// Phase 13: the address inside the QR code. It is the join page with the room code added,
// so a player who scans it only has to type a name.
$join_link = $join_address . "?code=" . $room["RoomCode"];

// Phase 14: the time slider starts at what is left on the code now (to the nearest 15 minutes),
// so the host can see the current setting. An expired code starts at the default.
$slider_minutes = CODE_MINUTES_DEFAULT;
if ($seconds_left > 0) {
    $slider_minutes = (int)(round($seconds_left / 60 / 15) * 15);
    if ($slider_minutes < CODE_MINUTES_MIN) { $slider_minutes = CODE_MINUTES_MIN; }
    if ($slider_minutes > CODE_MINUTES_MAX) { $slider_minutes = CODE_MINUTES_MAX; }
}

$page_title = "Room " . $room["RoomCode"];
$page_script = "assets/js/hostroom.js";    // footer.php will load this extra script
$screen = "host";
$base = "../";
include "../includes/header.php";
?>

    <?php if (isset($_GET["error"]) && $_GET["error"] == "noplayers") { ?>
      <div class="alert alert-warning text-center">You need at least one player in the room to start the game.</div>
    <?php } ?>

    <?php if (isset($_GET["error"]) && $_GET["error"] == "nokey") { ?>
      <div class="alert alert-warning text-center">The answer key is not complete yet, so the game cannot start.
        <a href="answerkey.php">Open the answer key</a> to see what is missing.</div>
    <?php } ?>

    <?php if (isset($_GET["error"]) && $_GET["error"] == "nogames") { ?>
      <div class="alert alert-warning text-center">There are no games to play. <a href="gameorder.php">Check the order of the games</a>.</div>
    <?php } ?>

    <?php
    // Turn a number of minutes into words, for example 150 -> "2 hours 30 minutes"
    function minutes_in_words($m) {
        $m = (int)$m;
        if ($m < 60) { return $m . " minutes"; }
        $text = floor($m / 60) . ((floor($m / 60) == 1) ? " hour" : " hours");
        if ($m % 60 > 0) { $text = $text . " " . ($m % 60) . " minutes"; }
        return $text;
    }
    ?>
    <?php if (isset($_GET["newcode"])) { ?>
      <div class="alert alert-success text-center">A new code was made. It lasts <?php echo minutes_in_words($_GET["newcode"]); ?>.</div>
    <?php } ?>
    <?php if (isset($_GET["settime"])) { ?>
      <div class="alert alert-success text-center">Done. The same code now lasts <?php echo minutes_in_words($_GET["settime"]); ?> from now.</div>
    <?php } ?>

    <?php if (!$is_lobby) { ?>

      <div class="party-card text-center">
        <p>This room is closed.</p>
        <a href="dashboard.php" class="btn-party d-block text-decoration-none">Back to the dashboard</a>
      </div>

    <?php } else { ?>

    <div class="text-center">

      <!-- Phase 13: the QR code. qrcode.js (the QR maker) must load BEFORE hostroom.js, which draws it.
           data-url is the address hidden inside the QR code. -->
      <?php if ($room["RoomCode"] == PARTY_ROOM_CODE) { ?>
        <p class="badge bg-warning text-dark fs-6">PARTY ROOM: the printed QR code works while this room is open</p>
      <?php } ?>
      <p class="lead mb-2">Players: scan this with your phone's camera</p>
      <script src="../assets/js/qrcode.js"></script>
      <div id="join-qr" class="join-qr mx-auto <?php if ($is_expired) { echo 'qr-expired'; } ?>"
           data-url="<?php echo htmlspecialchars($join_link); ?>"></div>

      <p class="lead mb-0 mt-4">or open this address on your phone</p>
      <p class="fs-4 fw-bold"><?php echo htmlspecialchars($join_address); ?></p>
      <p class="lead mb-0">and type this code</p>

      <!-- The big room code. JavaScript adds the class "code-expired" when time runs out. -->
      <div id="room-code" class="room-code <?php if ($is_expired) { echo 'code-expired'; } ?>">
        <?php echo htmlspecialchars($room["RoomCode"]); ?>
      </div>

      <!-- The countdown. data-seconds holds the seconds left, and app.js counts down from it. -->
      <p class="fs-4">
        Code expires in
        <strong id="countdown" data-seconds="<?php echo $seconds_left; ?>">--:--</strong>
      </p>

      <!-- Shown when the time runs out. d-none hides it until it is needed. -->
      <div id="expired-notice" class="alert alert-warning <?php if (!$is_expired) { echo 'd-none'; } ?>">
        This code has expired, so new players cannot join. Get a new code to open the room again.
      </div>

      <!-- PHASE 14: how long the code lasts. The slider goes from 15 minutes to 5 hours.
           "Change time" keeps the same code (good for a printed poster). "Get a new code" also makes a new code. -->
      <form action="room.php" method="post" class="code-time-form mx-auto my-4">
        <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
        <label for="minutes" class="form-label">The code lasts: <strong id="minutes-label"></strong></label>
        <input type="range" class="form-range minutes-slider" id="minutes" name="minutes" data-label="minutes-label"
               min="<?php echo CODE_MINUTES_MIN; ?>" max="<?php echo CODE_MINUTES_MAX; ?>" step="15"
               value="<?php echo $slider_minutes; ?>">
        <div class="d-flex justify-content-between small"><span>15 min</span><span>5 hours</span></div>
        <div class="d-flex flex-wrap justify-content-center gap-3 mt-3">
          <button type="submit" name="action" value="settime" class="btn btn-outline-warning btn-lg">Change time (same code)</button>
          <?php if ($room["RoomCode"] != PARTY_ROOM_CODE) { ?>
            <button type="submit" name="action" value="newcode" class="btn btn-warning btn-lg">Get a new code</button>
          <?php } ?>
        </div>
      </form>

      <div class="d-flex flex-wrap justify-content-center gap-3 my-4">

        <form action="room.php" method="post" onsubmit="return confirm('Close this room? The code will stop working.');">
          <input type="hidden" name="action" value="closeroom">
          <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
          <button type="submit" class="btn btn-outline-light btn-lg"><?php echo ($room["RoomCode"] == PARTY_ROOM_CODE) ? "Close the party room" : "Close room"; ?></button>
        </form>

      </div>

      <!-- data-api tells hostroom.js which page to ask for the live list of players -->
      <div id="host-players" class="party-card" data-api="../api/host_lobby_state.php?room=<?php echo $room["RoomID"]; ?>">
        <h2 class="h4">Players (<span id="player-count"><?php echo $player_count; ?></span>)</h2>

        <!-- Shown only while nobody is here. hostroom.js shows and hides it. -->
        <p id="no-players" class="mb-0 <?php if ($player_count > 0) { echo 'd-none'; } ?>">Nobody has joined yet.</p>

        <!-- The name tags. PHP draws the first ones, then hostroom.js keeps them up to date. -->
        <div id="player-list">
          <?php
          // LOOP: one name tag for each player
          while ($player = mysqli_fetch_assoc($players_result)) {
          ?>
            <span class="player-chip"><?php echo htmlspecialchars($player["DisplayName"]); ?></span>
          <?php
          }
          ?>
        </div>

        <p class="small text-muted mt-3 mb-0">This list updates by itself. A player who closes their page drops off after about 30 seconds.</p>
      </div>

      <!-- START GAME: a small form that sends the host to startgame.php.
           It starts "disabled" (greyed out) while nobody is in the room. -->
      <form action="startgame.php" method="post" class="my-4">
        <input type="hidden" name="room_id" value="<?php echo $room["RoomID"]; ?>">
        <button type="submit" id="start-button" class="btn btn-success btn-lg" <?php if ($player_count == 0) { echo "disabled"; } ?>>Start game</button>
        <p id="start-hint" class="small mt-2 mb-0 <?php if ($player_count > 0) { echo 'd-none'; } ?>">Waiting for at least one player to join.</p>
      </form>

      <p class="small mb-0">
        <a href="answerkey.php" class="text-white">Answer key</a> &middot;
        <a href="gameorder.php" class="text-white">Order of the games</a> &middot;
        <a href="responses.php?id=<?php echo $room["RoomID"]; ?>" target="_blank" class="text-white">Written responses</a>
      </p>

    </div>

    <?php } ?>

<?php
include "../includes/footer.php";
?>
