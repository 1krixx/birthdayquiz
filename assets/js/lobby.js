// lobby.js: the PLAYER's waiting lobby (loaded by lobby.php).
// Asks the server every 2 seconds who is in the room, and redraws the list.

var lobbyBox = document.getElementById("lobby");

if (lobbyBox) {

    var playerList = document.getElementById("player-list");
    var playerCount = document.getElementById("player-count");
    var lobbyMessage = document.getElementById("lobby-message");

    // lobby.php wrote the address of the api page into data-api
    startPolling(lobbyBox.dataset.api, function (data) {

        // Not in a room any more (for example, the room was deleted): back to the join page
        if (data.ok === false) {
            window.location = "index.php";
            return;
        }

        // The host closed the room: tell the player on the join page
        if (data.status === "closed" || data.status === "finished") {
            window.location = "index.php?closed=1";
            return;
        }

        // Update the number and the name tags
        playerCount.textContent = data.count;
        drawChips(playerList, data.players, data.you);

        // Phase 6 will move the player to the game screen here
        if (data.status === "playing") {
            lobbyMessage.textContent = "The game is starting!";
        }
    }, 2000);
}
