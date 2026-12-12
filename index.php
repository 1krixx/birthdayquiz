<?php
/*
   index.php  (Phase 1: the first page players see)

   At the moment this page only SHOWS the join form. The form does not do anything yet.
   Joining a room is built in Phase 4.
*/

// Page settings that header.php reads
$page_title = "Join a Game";
$screen = "player";      // player colours
$base = "";              // this file is in the main folder

include "includes/header.php";
?>

    <div class="text-center text-white mb-4">
      <h1>Who Knows the Birthday Person Best?</h1>
      <p class="lead">Enter the room code from the host to join the game.</p>
    </div>

    <div class="party-card">

      <!-- The join form. Only three steps for the player: code, name, join. -->
      <form action="index.php" method="post" autocomplete="off">

        <div class="mb-3">
          <label for="roomcode" class="form-label fw-bold">Room code</label>
          <!-- maxlength="6" matches the 6-character codes we will make in Phase 3 -->
          <input type="text" class="form-control big-input code-input" id="roomcode" name="roomcode"
                 maxlength="6" placeholder="ABC123" required>
        </div>

        <div class="mb-4">
          <label for="displayname" class="form-label fw-bold">Your name</label>
          <input type="text" class="form-control big-input" id="displayname" name="displayname"
                 maxlength="30" placeholder="Type a nickname" required>
        </div>

        <button type="submit" class="btn-party">Join the party!</button>
      </form>

    </div>

    <p class="text-center mt-4">
      <!-- The host login page is built in Phase 2 -->
      <a href="host/login.php" class="text-white">Are you the host? Sign in here</a>
    </p>

<?php
include "includes/footer.php";
?>
