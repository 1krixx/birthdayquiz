// app.js: the JavaScript shared by all pages.
// It is loaded on every page, so each section first checks that the page it needs exists.


// =====================================================================
// SHARED HELPER 1: THE "CONNECTION PROBLEM" BANNER
// Shows or hides the red bar at the top of the screen.
// =====================================================================
function showConnectionProblem(show) {
    var banner = document.getElementById("connection-banner");
    if (!banner) {
        return;
    }
    if (show) {
        banner.classList.remove("d-none");     // d-none = hidden (a Bootstrap class)
    } else {
        banner.classList.add("d-none");
    }
}


// =====================================================================
// SHARED HELPER 2: POLLING (this is how the game stays "live")
//
// Every few seconds the page asks the server "what is happening now?" and gets the
// answer as JSON. Then it calls the function you gave it (onData) to update the screen.
//
//   url        = the api page to ask
//   onData     = a function that receives the answer
//   intervalMs = how often to ask, in milliseconds (2000 = every 2 seconds)
// =====================================================================
function startPolling(url, onData, intervalMs) {

    var busy = false;       // true while we are waiting for an answer
    var failures = 0;       // how many times in a row the server could not be reached

    function poll() {
        // If the last question has not been answered yet, do not pile another one on top
        if (busy) {
            return;
        }
        busy = true;

        // fetch() sends the request. It does not wait: it promises to give an answer later,
        // and each .then(...) says what to do WHEN that step is finished.
        fetch(url, { cache: "no-store", credentials: "same-origin" })
            .then(function (response) {
                return response.json();              // turn the JSON text into a JavaScript object
            })
            .then(function (data) {
                failures = 0;
                showConnectionProblem(false);        // we are connected, so hide the red bar
                onData(data);                        // hand the answer to the page
            })
            .catch(function () {
                // .catch runs if anything above went wrong (for example, no internet)
                failures = failures + 1;
                if (failures >= 2) {
                    showConnectionProblem(true);     // two misses in a row: show the red bar
                }
            })
            .finally(function () {
                busy = false;                        // ready for the next question
            });
    }

    poll();                                   // ask once straight away...
    return setInterval(poll, intervalMs || 2000);   // ...then again every 2 seconds
}


// =====================================================================
// SHARED HELPER 3: DRAW THE PLAYER NAME TAGS
// Makes the name tags inside "container" match the list of names.
// Only new names are added and only missing names are removed, so tags that are
// already there do not flicker every time the page asks the server.
//   container = the element that holds the tags
//   names     = the list of names from the server
//   myName    = this player's own name (highlighted), or "" for the host
// =====================================================================
function drawChips(container, names, myName) {

    // 1) Remove tags whose player is no longer in the list
    var existing = container.querySelectorAll(".player-chip");
    for (var i = 0; i < existing.length; i++) {
        if (names.indexOf(existing[i].textContent) === -1) {
            container.removeChild(existing[i]);
        }
    }

    // 2) Find out which names are already showing
    var shown = [];
    existing = container.querySelectorAll(".player-chip");
    for (var j = 0; j < existing.length; j++) {
        shown.push(existing[j].textContent);
    }

    // 3) Add a tag for each new name
    for (var k = 0; k < names.length; k++) {
        if (shown.indexOf(names[k]) === -1) {
            var chip = document.createElement("span");
            chip.className = "player-chip";
            if (names[k] === myName) {
                chip.classList.add("player-chip-me");
            }
            // IMPORTANT: textContent puts the name in as plain TEXT. If a player called
            // themselves "<b>hi</b>", it shows exactly that, and cannot run any code.
            // (innerHTML would be unsafe here.)
            chip.textContent = names[k];
            container.appendChild(chip);
        }
    }
}


// =====================================================================
// THE ROOM CODE COUNTDOWN (host room page)
// Counts down the seconds until the code expires, and shows a warning at zero.
// =====================================================================
var countdownElement = document.getElementById("countdown");

// Only run if this page has a countdown (only the host room page does)
if (countdownElement) {

    // The server told us how many seconds are left (see data-seconds in room.php).
    // We work out the exact moment the code ends, so the countdown stays correct
    // even if the browser slows down its timers when the tab is in the background.
    var secondsAtStart = parseInt(countdownElement.dataset.seconds);
    var endTime = Date.now() + (secondsAtStart * 1000);

    var codeElement = document.getElementById("room-code");
    var expiredNotice = document.getElementById("expired-notice");

    // Runs once now, and then once every second
    function showCountdown() {
        var secondsLeft = Math.round((endTime - Date.now()) / 1000);

        if (secondsLeft <= 0) {
            // Time is up
            countdownElement.textContent = "Expired";
            codeElement.classList.add("code-expired");          // grey out and strike through the code
            expiredNotice.classList.remove("d-none");           // show the warning
            clearInterval(timer);                               // stop counting
            return;
        }

        var minutes = Math.floor(secondsLeft / 60);
        var seconds = secondsLeft % 60;

        // ("0" + 5).slice(-2) gives "05", so the clock always shows two digits
        countdownElement.textContent = ("0" + minutes).slice(-2) + ":" + ("0" + seconds).slice(-2);
    }

    var timer = setInterval(showCountdown, 1000);
    showCountdown();
}