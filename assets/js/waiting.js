// waiting.js: the screen of a player who joined a game that was already running (loaded by waiting.php).
// Every 2 seconds it asks api/game_state.php for the player's status:
//   "pending"  - the host has not answered yet: keep waiting
//   "playing"  - the host accepted: go to the game
//   "declined" - the host said no: tell the player, then go back to the join page

var waitingBox = document.getElementById("waiting");

if (waitingBox) {

    var waitingMessage = document.getElementById("waiting-message");
    var leaveForm = document.getElementById("leave-form");
    var leaveReason = document.getElementById("leave-reason");

    // Logs the player out (leave.php) and shows the join page with the right message.
    // The hidden field's NAME decides the message: "declined", "ended" or "closed".
    function leaveWith(reasonName) {
        leaveReason.name = reasonName;
        leaveForm.onsubmit = null;           // no "Are you sure?" question this time
        leaveForm.submit();
    }

    startPolling(waitingBox.dataset.api, function (data) {

        // Not in a room any more: back to the join page
        if (data.ok === false) {
            window.location = "index.php";
            return;
        }

        // THE HOST ACCEPTED: the game screen opens at the current question
        if (data.status === "playing") {
            window.location = "play.php";
            return;
        }

        // THE HOST SAID NO
        if (data.status === "declined") {
            showRedirectPopup("Not this time", "The host did not accept your request to join this game.", 3, function () {
                leaveWith("declined");
            });
            return;
        }

        // The game ended (or the room closed) before the host answered
        if (data.status === "closed") {
            leaveWith("closed");
            return;
        }
        if (data.status === "finished") {
            leaveWith("ended");
            return;
        }
        if (data.status === "results") {
            window.location = "results.php";
            return;
        }
        if (data.status === "lobby") {
            window.location = "lobby.php";
            return;
        }

        // Still "pending": nothing to do, the message is already on the screen
    }, POLL_MS);
}
