// play.js: the PLAYER's screen during the game (loaded by play.php).
// In Phase 7 this is where the questions will be drawn. For now it only watches
// for the end of the game.

var playBox = document.getElementById("play");

if (playBox) {

    startPolling(playBox.dataset.api, function (data) {

        // Not in a room any more: back to the join page
        if (data.ok === false) {
            window.location = "index.php";
            return;
        }

        // The host closed the room, or the game finished
        if (data.status === "closed") {
            window.location = "index.php?closed=1";
            return;
        }
        if (data.status === "finished") {
            window.location = "index.php?ended=1";
            return;
        }
    }, 2000);
}
