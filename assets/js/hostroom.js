// hostroom.js: the HOST's room page (loaded by host/room.php).
// Asks the server every 2 seconds who is in the room, redraws the list and the count,
// and only lets the host press "Start game" when at least one player is here.

var hostPlayers = document.getElementById("host-players");

if (hostPlayers) {

    var hostList = document.getElementById("player-list");
    var hostCount = document.getElementById("player-count");
    var noPlayers = document.getElementById("no-players");
    var startButton = document.getElementById("start-button");
    var startHint = document.getElementById("start-hint");

    startPolling(hostPlayers.dataset.api, function (data) {

        // Not signed in any more, or not this host's room: go to the dashboard
        if (data.ok === false) {
            window.location = "dashboard.php";
            return;
        }

        // The room is no longer waiting (closed, or the game began): reload.
        // room.php sends the host to the right page.
        if (data.status !== "lobby") {
            window.location.reload();
            return;
        }

        hostCount.textContent = data.count;
        drawChips(hostList, data.players, "");

        // Show "Nobody has joined yet." only when the list is empty
        if (data.count === 0) {
            noPlayers.classList.remove("d-none");
        } else {
            noPlayers.classList.add("d-none");
        }

        // The Start button works only when somebody is here
        // (the server checks this again when the button is pressed)
        startButton.disabled = (data.count === 0);
        if (data.count === 0) {
            startHint.classList.remove("d-none");
        } else {
            startHint.classList.add("d-none");
        }
    }, 2000);
}