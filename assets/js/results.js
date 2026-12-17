// results.js: the PLAYER's winners' reveal (loaded by results.php).
// Draws each place as the host reveals it.

var resultsBox = document.getElementById("results");

if (resultsBox) {

    var podium = document.getElementById("podium");
    var resultsWait = document.getElementById("results-wait");
    var finalNote = document.getElementById("final-note");
    var finalText = document.getElementById("final-text");

    startPolling(resultsBox.dataset.api, function (data) {

        if (data.ok === false) {
            window.location = "index.php";
            return;
        }

        // Not in the results stage any more: go where the player belongs
        if (data.status === "lobby") {
            window.location = "lobby.php";
            return;
        }
        if (data.status === "playing") {
            window.location = "play.php";
            return;
        }
        if (data.status === "closed") {
            window.location = "index.php?closed=1";
            return;
        }
        if (data.status === "finished") {
            window.location = "index.php?ended=1";
            return;
        }

        drawPodium(podium, data);

        if (data.step === 0) {
            resultsWait.textContent = "The reveal is about to begin. Watch the host's screen!";
        } else if (!data.done) {
            resultsWait.textContent = "More to come...";
        } else {
            resultsWait.textContent = "";
        }

        // At the very end, tell the player how THEY did
        if (data.done && data.you) {
            finalText.textContent = "You finished " + placeWord(data.you.rank) + " with " + data.you.points + " points!";
            finalNote.classList.remove("d-none");
        }
    }, 2000);
}
