// lobby.js: the PLAYER's waiting lobby (loaded by lobby.php).
// Asks the server every 2 seconds who is in the room, redraws the list,
// and moves the player to the game screen when the host starts the game.

var lobbyBox = document.getElementById("lobby");

if (lobbyBox) {

    var playerList = document.getElementById("player-list");
    var playerCount = document.getElementById("player-count");

    // lobby.php wrote the address of the api page into data-api
    startPolling(lobbyBox.dataset.api, function (data) {

        // Not in a room any more: back to the join page
        if (data.ok === false) {
            window.location = "index.php";
            return;
        }

        // The host closed the room, or the game already finished
        if (data.status === "closed") {
            window.location = "index.php?closed=1";
            return;
        }
        if (data.status === "finished") {
            window.location = "index.php?ended=1";
            return;
        }

        // The winners' reveal has started
        if (data.status === "results") {
            window.location = "results.php";
            return;
        }

        // THE HOST STARTED THE GAME: go to the game screen
        if (data.status === "playing") {
            window.location = "play.php";
            return;
        }

        // Still waiting: update the number and the name tags
        playerCount.textContent = data.count;
        drawChips(playerList, data.players, data.you);
    }, POLL_MS);
}
