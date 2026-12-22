// hostresults.js: the HOST's winners' reveal (loaded by host/results.php).
// Draws the revealed places, and shows a button for the next reveal.

var hostResults = document.getElementById("host-results");

if (hostResults) {

    var hostPodium = document.getElementById("podium");
    var revealForm = document.getElementById("reveal-form");
    var revealButton = document.getElementById("reveal-button");
    var nextHint = document.getElementById("next-hint");
    var doneBox = document.getElementById("done-box");

    startPolling(hostResults.dataset.api, function (data) {

        if (data.ok === false) {
            window.location = "dashboard.php";
            return;
        }

        // Not in the results stage: reload (results.php sends the host to the right page)
        if (data.status !== "results") {
            window.location.reload();
            return;
        }

        drawPodium(hostPodium, data);

        // The reveal button, with the label for what it will reveal
        if (data.done) {
            revealForm.classList.add("d-none");
            nextHint.classList.add("d-none");
            doneBox.classList.remove("d-none");
        } else {
            revealButton.textContent = data.nextLabel;
            revealForm.classList.remove("d-none");
            doneBox.classList.add("d-none");

            // A hint only the host sees: who is about to be revealed
            if (data.nextNames && data.nextNames.length > 0) {
                nextHint.textContent = "Next up (only you can see this): " + data.nextNames.join(", ");
                nextHint.classList.remove("d-none");
            } else {
                nextHint.classList.add("d-none");
            }
        }
    }, POLL_MS);
}
