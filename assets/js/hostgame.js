// hostgame.js: the HOST's screen during the game (loaded by host/game.php).
// Keeps the player count live, and reloads the page when the game ends.

var hostGame = document.getElementById("host-game");

if (hostGame) {

    var gameCount = document.getElementById("player-count");

    startPolling(hostGame.dataset.api, function (data) {

        if (data.ok === false) {
            window.location = "dashboard.php";
            return;
        }

        // The game is no longer "playing" (it ended): reload to show the right page
        if (data.status !== "playing") {
            window.location.reload();
            return;
        }

        gameCount.textContent = data.count;
    }, 2000);
}
