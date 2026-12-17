<?php
/*
   index.php  (Phase 4: players join a room)

   A player types the room code and a nickname. There are no accounts.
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

// ---------------------------------------------------------------------
// THE JOIN FORM WAS SUBMITTED
// ---------------------------------------------------------------------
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

        if (!$room) {
            // Wait a second before answering. This makes guessing codes far too slow to be useful.
            sleep(1);
            $error = "We could not find that room. Check the code and try again.";

        } elseif ($room["Status"] != "lobby") {
            $error = "This game has already started, or the room is closed.";

        } elseif (!$room["NotExpired"]) {
            $error = "That code has expired. Ask the host for a new one.";

        } else {

            // Is the name already used in THIS room? (Capital letters do not matter: "Ann" = "ann".)
            $taken = mysqli_prepare($conn, "SELECT PlayerID FROM players WHERE RoomID = ? AND DisplayName = ?");
            mysqli_stmt_bind_param($taken, "is", $room["RoomID"], $display_name);
            mysqli_stmt_execute($taken);
            mysqli_stmt_store_result($taken);

            if (mysqli_stmt_num_rows($taken) > 0) {
                $error = "That name is already taken in this room. Please choose another.";

            } else {

                // ALL GOOD: create the player.
                // bin2hex(random_bytes(32)) makes a secret of 64 random letters and numbers.
                $token = bin2hex(random_bytes(32));

                // try / catch: PHP TRIES the code inside "try". If the database refuses it
                // (for example, someone else took this name a split second ago), PHP jumps
                // to "catch" instead of crashing.
                try {
                    $insert = mysqli_prepare($conn, "INSERT INTO players (RoomID, DisplayName, PlayerToken, JoinedAt, LastSeen)
                                                     VALUES (?, ?, ?, NOW(), NOW())");
                    mysqli_stmt_bind_param($insert, "iss", $room["RoomID"], $display_name, $token);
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

                    header("Location: lobby.php");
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
      <p class="lead">Enter the room code from the host to join the game.</p>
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
                 maxlength="30" placeholder="Type a nickname" value="<?php echo htmlspecialchars($display_name); ?>" required>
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