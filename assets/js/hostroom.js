// hostroom.js: the HOST's room page (loaded by host/room.php).
// Asks the server every 2 seconds who is in the room, redraws the list and the count,
// and only lets the host press "Start game" when at least one player is here.

// ---------------------------------------------------------------------
// THE QR CODE (Phase 13)
// host/room.php loads qrcode.js first. It gives us a function called qrcode().
// The address to hide inside the QR code is in the box's data-url.
// ---------------------------------------------------------------------
var qrBox = document.getElementById("join-qr");

if (qrBox) {
    if (typeof qrcode === "function") {
        var qr = qrcode(0, "M");               // 0 = choose the size by itself, "M" = it still scans if a bit is hidden
        qr.addData(qrBox.dataset.url);         // the address with the room code in it
        qr.make();                             // work out the squares
        // Draw it as a picture that scales to the box. margin 4 = the white edge a phone camera needs.
        qrBox.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 4, scalable: true, title: "QR code: scan to join the game" });
    } else {
        // qrcode.js did not load. The address and the code under it still work.
        qrBox.textContent = "The QR code could not load. Use the address and code below.";
    }

    // When the code expires, app.js crosses the code out. We fade the QR code at the same moment,
    // so nobody scans an old one. (A new code brings a new QR code, because the page reloads.)
    var roomCodeBox = document.getElementById("room-code");
    setInterval(function () {
        if (roomCodeBox && roomCodeBox.classList.contains("code-expired")) {
            qrBox.classList.add("qr-expired");
        }
    }, 1000);
}

var hostPlayers = document.getElementById("host-players");

if (hostPlayers) {

    var hostList = document.getElementById("player-list");
    var hostCount = document.getElementById("player-count");
    var noPlayers = document.getElementById("no-players");
    var startButton = document.getElementById("start-button");
    var startHint = document.getElementById("start-hint");

    (typeof startLongPolling === "function" ? startLongPolling : startPolling)(hostPlayers.dataset.api, function (data) {

        // Not signed in any more, or not this host's room: go to the dashboard
        if (data.ok === false) {
            window.location = "dashboard.php";
            return;
        }

        // The answer must hold the list of players. If it does not, say so on screen instead of
        // quietly showing an old list (this helps to find a wrong or old file on the server).
        if (typeof data.count !== "number" || !Array.isArray(data.players)) {
            throw new Error("unexpected answer from api/host_lobby_state.php: " + JSON.stringify(data).slice(0, 150));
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
    });
}
