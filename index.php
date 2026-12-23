<?php
/*
   index.php  (Phase 4: players join a room)

   A player types the room code and a nickname. There are no accounts.
   (Phase 13: the host's QR code opens this page as  index.php?code=ABC123,  so the room code
    is already filled in and the player only has to type a name.)
   (Phase 14: a player may also join a game that is ALREADY RUNNING. They are saved as "pending"
    and wait on waiting.php until the host accepts or declines them.)
   If everything checks out, the server saves the player, gives their browser a secret
   token (in a cookie), and sends them to the waiting lobby.
*/

include "includes/db.php";
include "includes/functions.php";

// ---------------------------------------------------------------------
// ALREADY JOINED? Then skip this page.
// (This is how a player gets back into the game after refreshing or closing the page.)
// ---------------------------------------------------------------------
$current = get_current_player($conn);

if ($current) {
    if ($current["Status"] == "lobby") {
        header("Location: lobby.php");
        exit;
    }
    if ($current["Status"] == "playing") {
        header("Location: play.php");
        exit;
    }
    if ($current["Status"] == "pending" || $current["Status"] == "declined") {
        header("Location: waiting.php");      // still waiting for the host (Phase 14)
        exit;
    }
    if ($current["Status"] == "results") {
        header("Location: results.php");
        exit;
    }
    // The room is over or closed, so the old cookie is useless. Remove it.
    clear_player_cookie();
}

$error = "";
$room_code = "";
$display_name = "";
$from_qr = false;      // becomes true when the player scanned a QR code that leads to a room that is open
$joining_late = false; // becomes true when that room's game is already running (host must accept the player)
$auto_room = false;    // becomes true when the room was found by itself (plain address, no code typed)

// ---------------------------------------------------------------------
// ARRIVED FROM THE QR CODE?
// The QR code on the host's screen holds an address like  index.php?code=ABC123
// ($_GET holds what comes after the question mark in the address).
// We fill in the room code and check the room NOW, so a player with an old or expired
// QR code is told straight away, before they type their name.
// ---------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET["code"]) && is_string($_GET["code"])) {

    // Same clean-up as the form: no spaces, CAPITAL letters.
    $scanned = strtoupper(str_replace(" ", "", trim($_GET["code"])));

    // Only a code that looks right (6 letters/numbers) is used. Anything else is ignored.
    if (preg_match('/^[A-Z0-9]{6}$/', $scanned)) {

        $room_code = $scanned;

        $stmt = mysqli_prepare($conn, "SELECT RoomID, Status, (ExpiresAt > NOW()) AS NotExpired
                                       FROM rooms WHERE RoomCode = ?");
        mysqli_stmt_bind_param($stmt, "s", $room_code);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $scanned_room = mysqli_fetch_assoc($result);

        if ($room_code == PARTY_ROOM_CODE && (!$scanned_room || ($scanned_room["Status"] != "lobby" && $scanned_room["Status"] != "playing") || !$scanned_room["NotExpired"])) {
            // The permanent party QR code was scanned, but the host has not opened the party room (or has closed it)
            $error = "The party room is not open right now. Ask the host, then scan the code again when it is open.";

        } elseif (!$scanned_room) {
            sleep(1);       // slows down anybody trying many codes
            $error = "We could not find that room. Check the code and try again.";

        } elseif ($scanned_room["Status"] != "lobby" && $scanned_room["Status"] != "playing") {
            $error = "This game is over, or the room is closed.";

        } elseif (!$scanned_room["NotExpired"]) {
            $error = "That code has expired. Ask the host for a new one.";

        } else {
            $from_qr = true;    // all good: the page will say "type your name"
            if ($scanned_room["Status"] == "playing") {
                $joining_late = true;    // the game is running: the host will have to accept this player
            }
        }
    }
}

// ---------------------------------------------------------------------
// THE JOIN FORM WAS SUBMITTED
// ---------------------------------------------------------------------
// ---------------------------------------------------------------------
// OPENED THE PLAIN ADDRESS (for example from the QR code on a poster)?  (Phase 15)
// No code was given, so we look for the game that is open right now: the newest room that is
// waiting for players or already playing, and whose code has not expired. Its code is filled in
// and the player only types a name. (A game that is already running still needs the host's OK.)
// Switch this off with AUTO_JOIN_LATEST_ROOM in includes/gamerules.php.
// ---------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "GET" && !isset($_GET["code"]) && !isset($_GET["declined"]) && AUTO_JOIN_LATEST_ROOM) {

    $latest = mysqli_query($conn, "SELECT RoomCode, Status FROM rooms
                                   WHERE Status IN ('lobby', 'playing') AND ExpiresAt > NOW()
                                   ORDER BY CreatedAt DESC, RoomID DESC LIMIT 1");
    $latest_room = mysqli_fetch_assoc($latest);

    if ($latest_room) {
        $room_code = $latest_room["RoomCode"];
        $from_qr = true;
        $auto_room = true;
        if ($latest_room["Status"] == "playing") {
            $joining_late = true;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // CLEAN UP what the player typed.
    // Room code: remove spaces and make it CAPITAL letters (so "abc 123" works as "ABC123").
    $room_code = strtoupper(str_replace(" ", "", trim($_POST["roomcode"])));

    // Name: remove spaces at the ends, turn runs of spaces into one space,
    // and remove invisible control characters.
    $display_name = trim($_POST["displayname"]);
    $display_name = preg_replace('/\s+/u', ' ', $display_name);
    if ($display_name === null) {              // preg_replace gives null if the text was invalid
        $display_name = "";
    }
    $display_name = preg_replace('/[\x00-\x1F\x7F]/', '', $display_name);

    $name_length = text_length($display_name);

    // CHECK EVERYTHING, one rule at a time. The first problem found is shown.
    if (!preg_match('/^[A-Z0-9]{6}$/', $room_code)) {
        $error = "Please type the 6-character room code.";

    } elseif ($name_length < 1 || $name_length > 30) {
        $error = "Please enter a name between 1 and 30 characters.";

    } else {

        // Look for the room with this code.
        // (ExpiresAt > NOW()) is 1 if the code is still valid and 0 if it has expired.
        $stmt = mysqli_prepare($conn, "SELECT RoomID, Status, (ExpiresAt > NOW()) AS NotExpired
                                       FROM rooms WHERE RoomCode = ?");
        mysqli_stmt_bind_param($stmt, "s", $room_code);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $room = mysqli_fetch_assoc($result);

        if ($room_code == PARTY_ROOM_CODE && (!$room || ($room["Status"] != "lobby" && $room["Status"] != "playing") || !$room["NotExpired"])) {
            $error = "The party room is not open right now. Ask the host, then try again when it is open.";

        } elseif (!$room) {
            // Wait a second before answering. This makes guessing codes far too slow to be useful.
            sleep(1);
            $error = "We could not find that room. Check the code and try again.";

        } elseif ($room["Status"] != "lobby" && $room["Status"] != "playing") {
            $error = "This game is over, or the room is closed.";

        } elseif (!$room["NotExpired"]) {
            $error = "That code has expired. Ask the host for a new one.";

        } else {

            // Is the name already used in THIS room? (Capital letters do not matter: "Ann" = "ann".)
            $taken = mysqli_prepare($conn, "SELECT PlayerID FROM players WHERE RoomID = ? AND DisplayName = ?");
            mysqli_stmt_bind_param($taken, "is", $room["RoomID"], $display_name);
            mysqli_stmt_execute($taken);
            mysqli_stmt_store_result($taken);

            // PHASE 14: if the game is already running, this player must be accepted by the host.
            // They are saved as "pending". To stop anybody flooding the host with requests, only a few
            // people can be waiting at the same time (people who closed their page do not count).
            $join_status = "approved";
            $too_many_waiting = false;
            if ($room["Status"] == "playing") {
                $join_status = "pending";

                $waiting = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM players
                                                  WHERE RoomID = ? AND JoinStatus = 'pending'
                                                  AND LastSeen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)");
                mysqli_stmt_bind_param($waiting, "i", $room["RoomID"]);
                mysqli_stmt_execute($waiting);
                $waiting_row = mysqli_fetch_assoc(mysqli_stmt_get_result($waiting));
                if ((int)$waiting_row["total"] >= MAX_PENDING_JOINS) {
                    $too_many_waiting = true;
                }
            }

            if (mysqli_stmt_num_rows($taken) > 0) {
                $error = "That name is already taken in this room. Please choose another.";

            } elseif ($too_many_waiting) {
                $error = "Too many people are waiting to join right now. Please try again in a minute.";

            } else {

                // ALL GOOD: create the player.
                // bin2hex(random_bytes(32)) makes a secret of 64 random letters and numbers.
                $token = bin2hex(random_bytes(32));

                // try / catch: PHP TRIES the code inside "try". If the database refuses it
                // (for example, someone else took this name a split second ago), PHP jumps
                // to "catch" instead of crashing.
                try {
                    $insert = mysqli_prepare($conn, "INSERT INTO players (RoomID, DisplayName, PlayerToken, JoinStatus, JoinedAt, LastSeen)
                                                     VALUES (?, ?, ?, ?, NOW(), NOW())");
                    mysqli_stmt_bind_param($insert, "isss", $room["RoomID"], $display_name, $token, $join_status);
                    mysqli_stmt_execute($insert);

                    // Give the browser its secret token as a cookie.
                    //  httponly = JavaScript cannot read it, samesite = other websites cannot use it.
                    //  It lasts 12 hours, which is longer than any party.
                    setcookie("playertoken", $token, array(
                        "expires" => time() + (12 * 60 * 60),
                        "path" => "/",
                        "httponly" => true,
                        "samesite" => "Lax"
                    ));

                    // A late joiner waits for the host's answer. Everybody else goes to the lobby.
                    if ($join_status == "pending") {
                        header("Location: waiting.php");
                    } else {
                        header("Location: lobby.php");
                    }
                    exit;

                } catch (mysqli_sql_exception $e) {
                    $error = "That name is already taken in this room. Please choose another.";
                }
            }
        }
    }
}

$page_title = "Join a Game";
$screen = "player";
$base = "";
include "includes/header.php";
?>

    <div class="text-center text-white mb-4">
      <h1>Who Knows the Birthday Person Best?</h1>
      <?php if ($from_qr && $joining_late) { ?>
        <p class="lead">The game has already started. Type your name and the host will let you in.</p>
      <?php } elseif ($auto_room) { ?>
        <p class="lead">A game is open right now. Type your name to join it.</p>
      <?php } elseif ($from_qr) { ?>
        <p class="lead">You scanned the QR code. Type your name to join the room.</p>
      <?php } else { ?>
        <p class="lead">Enter the room code from the host to join the game.</p>
      <?php } ?>
    </div>

    <div class="party-card">

      <?php if (isset($_GET["left"])) { ?>
        <div class="alert alert-info">You left the game.</div>
      <?php } ?>

      <?php if (isset($_GET["ended"])) { ?>
        <div class="alert alert-info">The game has finished. Thanks for playing!</div>
      <?php } ?>

      <?php if (isset($_GET["closed"])) { ?>
        <div class="alert alert-info">The host closed the room. Ask them for a new code to play again.</div>
      <?php } ?>

      <?php if ($from_qr && $joining_late) { ?>
        <div class="alert alert-warning">Room <strong><?php echo htmlspecialchars($room_code); ?></strong> is already playing.
          After you type your name, the host has to accept you. You will join at the question the game is on.</div>
      <?php } elseif ($from_qr) { ?>
        <div class="alert alert-success">Room <strong><?php echo htmlspecialchars($room_code); ?></strong> is ready. Just type your name below.</div>
      <?php } ?>

      <?php if (isset($_GET["declined"])) { ?>
        <div class="alert alert-info">The host did not accept your request to join this game.</div>
      <?php } ?>

      <?php if ($error != "") { ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
      <?php } ?>

      <form action="index.php" method="post" autocomplete="off">

        <div class="mb-3">
          <label for="roomcode" class="form-label fw-bold">Room code</label>
          <input type="text" class="form-control big-input code-input" id="roomcode" name="roomcode"
                 maxlength="6" placeholder="ABC123" value="<?php echo htmlspecialchars($room_code); ?>" required>
        </div>

        <div class="mb-4">
          <label for="displayname" class="form-label fw-bold">Your name</label>
          <input type="text" class="form-control big-input" id="displayname" name="displayname"
                 maxlength="30" placeholder="Type a nickname" value="<?php echo htmlspecialchars($display_name); ?>" required
                 <?php if ($from_qr) { echo "autofocus"; } ?>>
        </div>

        <button type="submit" class="btn-party">Join the party!</button>
      </form>

    </div>

    <p class="text-center mt-4">
      <a href="host/login.php" class="text-white">Are you the host? Sign in here</a>
    </p>

<?php
include "includes/footer.php";
?>
