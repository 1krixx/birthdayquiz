// app.js: the JavaScript shared by all pages.
// It is loaded on every page, so each section first checks that the page it needs exists.


// =====================================================================
// SHARED HELPER 1: THE "CONNECTION PROBLEM" BANNER
// Shows or hides the red bar at the top of the screen.
// =====================================================================
function showConnectionProblem(show, reason) {
    var banner = document.getElementById("connection-banner");
    if (!banner) {
        return;
    }
    // Remember the original sentence, so the reason can be added to it and removed again
    if (banner.dataset.original === undefined) {
        banner.dataset.original = banner.textContent;
    }
    if (show) {
        // A short reason helps to find the problem, for example "(the server answered HTTP 500)"
        banner.textContent = banner.dataset.original + (reason ? " (" + reason + ")" : "");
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
//   intervalMs = how often to ask, in milliseconds (leave it out to use POLL_MS)
//
// POLL_MS is how often EVERY live page asks the server, in milliseconds. 1000 = every second.
// A smaller number makes the game feel faster but gives the server more work (twice as many
// requests as 2000). If the site feels slow with many players, raise it to 1500 or 2000.
// =====================================================================
var POLL_MS = 1000;

function startPolling(url, onData, intervalMs) {

    var busy = false;       // true while we are waiting for an answer
    var failures = 0;       // how many times in a row the server could not be reached

    function poll() {
        // If the last question has not been answered yet, do not pile another one on top
        if (busy) {
            return;
        }
        busy = true;

        // A request that never comes back (weak Wi-Fi, a phone that went to sleep) must not
        // freeze the page forever. After 6 seconds we give up on it and ask again.
        var stopper = null;
        var timer = null;
        var options = { cache: "no-store", credentials: "same-origin" };
        if (typeof AbortController !== "undefined") {
            stopper = new AbortController();
            options.signal = stopper.signal;
            timer = setTimeout(function () {
                stopper.abort();
            }, 6000);
        }

        // fetch() sends the request. It does not wait: it promises to give an answer later,
        // and each .then(...) says what to do WHEN that step is finished.
        fetch(url, options)
            .then(function (response) {
                // Turn the JSON text into a JavaScript object. If that is not possible (for example the
                // server crashed and sent an error page), remember what the server answered.
                return response.json().catch(function () {
                    throw new Error("the server answered HTTP " + response.status + " with something that is not data");
                });
            })
            .then(function (data) {
                failures = 0;
                try {
                    onData(data);                    // hand the answer to the page
                    showConnectionProblem(false);    // we are connected and the page coped: hide the red bar
                } catch (problem) {
                    // A mistake inside the page's own code is not a lost connection, but the page is then
                    // out of date, so it is shown in the red bar (with the reason) and in the console (F12).
                    console.error("Page error:", problem);
                    showConnectionProblem(true, "page error: " + (problem && problem.message ? problem.message : problem));
                }
            })
            .catch(function (problem) {
                // .catch runs if anything above went wrong (for example, no internet)
                failures = failures + 1;
                var reason = "could not reach the server";
                if (problem && problem.name === "AbortError") {
                    reason = "no answer within 6 seconds";
                } else if (problem && problem.message && problem.message.indexOf("the server answered") === 0) {
                    reason = problem.message;
                }
                if (failures >= 3) {
                    showConnectionProblem(true, reason);     // three misses in a row: show the red bar
                }
            })
            .finally(function () {
                if (timer) {
                    clearTimeout(timer);
                }
                busy = false;                        // ready for the next question
            });
    }

    poll();                                   // ask once straight away...

    // When the player comes back to this tab (or wakes the phone), ask again at once
    document.addEventListener("visibilitychange", function () {
        if (!document.hidden) {
            poll();
        }
    });

    return setInterval(poll, intervalMs || POLL_MS);   // ...then again every POLL_MS
}




// =====================================================================
// SHARED HELPER 2b: LONG POLLING (Phase 15) - for the HOST's live screens
//
// Normal polling asks "anything new?" every second, so news can be up to a second old.
// Long polling asks once and the SERVER WAITS until something changes (an answer arrives,
// a player joins...) and then answers AT ONCE. The page then immediately asks again.
// The result: the host sees changes after a fraction of a second.
//
// The server gives every answer a fingerprint ("fp"). We send back the last one we saw
// (since=...). If nothing changed, the server holds the request for up to 20 seconds.
// =====================================================================
function startLongPolling(url, onData) {

    var since = "";             // the fingerprint of the last answer we got
    var failures = 0;           // misses in a row
    var lastStart = 0;          // when the last request was sent (so we never ask more than ~4 times a second)

    function next() {
        var pause = Math.max(0, 250 - (Date.now() - lastStart));
        setTimeout(ask, pause);
    }

    function ask() {
        lastStart = Date.now();

        var full = url + (url.indexOf("?") === -1 ? "?" : "&") + "wait=1&since=" + encodeURIComponent(since);
        var options = { cache: "no-store", credentials: "same-origin" };
        var timer = null;
        if (typeof AbortController !== "undefined") {
            var stopper = new AbortController();
            options.signal = stopper.signal;
            // The server may hold the request for 20 seconds, so we give it 30 before giving up
            timer = setTimeout(function () { stopper.abort(); }, 30000);
        }

        fetch(full, options)
            .then(function (response) {
                return response.json().catch(function () {
                    throw new Error("the server answered HTTP " + response.status + " with something that is not data");
                });
            })
            .then(function (data) {
                failures = 0;
                if (typeof data.fp === "string") {
                    since = data.fp;
                }
                try {
                    onData(data);
                    showConnectionProblem(false);
                } catch (problem) {
                    console.error("Page error:", problem);
                    showConnectionProblem(true, "page error: " + (problem && problem.message ? problem.message : problem));
                }
            })
            .catch(function (problem) {
                failures = failures + 1;
                since = "";                                  // start fresh after a miss
                lastStart = Date.now() + 750;                // wait about a second before trying again
                var reason = "could not reach the server";
                if (problem && problem.name === "AbortError") {
                    reason = "no answer within 30 seconds";
                } else if (problem && problem.message && problem.message.indexOf("the server answered") === 0) {
                    reason = problem.message;
                }
                if (failures >= 3) {
                    showConnectionProblem(true, reason);
                }
            })
            .finally(function () {
                if (timer) {
                    clearTimeout(timer);
                }
                next();
            });
    }

    ask();
}
// =====================================================================
// SHARED HELPER 3: THE "REDIRECTING YOU" POPUP
// Shows a box in the middle of the screen with a countdown ("in 5 seconds"), and when the
// countdown reaches 0 it runs the function you give it (usually: go to another page).
//
//   title     = the big line
//   text      = the sentence under it
//   seconds   = how long to count down
//   whenDone  = the function to run at 0
// =====================================================================
var redirectPopupOpen = false;

function showRedirectPopup(title, text, seconds, whenDone) {

    // Only one popup at a time (the page asks every 2 seconds, so this could be called again)
    if (redirectPopupOpen) {
        return;
    }
    redirectPopupOpen = true;

    // Build the popup: a dark backdrop with a box in the middle
    var overlay = document.createElement("div");
    overlay.className = "redirect-overlay";

    var box = document.createElement("div");
    box.className = "redirect-box";

    var heading = document.createElement("h2");
    heading.textContent = title;          // textContent = plain text, never code

    var message = document.createElement("p");
    message.textContent = text;

    var count = document.createElement("p");
    count.className = "redirect-count";

    box.appendChild(heading);
    box.appendChild(message);
    box.appendChild(count);
    overlay.appendChild(box);
    document.body.appendChild(overlay);

    var left = seconds;

    function draw() {
        count.textContent = "Redirecting you in " + left + (left === 1 ? " second..." : " seconds...");
    }
    draw();

    // Every second: count down, and at 0 do the job
    var timer = setInterval(function () {
        left = left - 1;
        if (left <= 0) {
            clearInterval(timer);
            count.textContent = "Redirecting you now...";
            whenDone();
        } else {
            draw();
        }
    }, 1000);
}

// A page can ask for the popup without any JavaScript of its own, by including
//   <div id="auto-redirect" data-url="..." data-seconds="5" data-title="..." data-text="...">
// (the host's "game ended" page does this)
(function () {
    var auto = document.getElementById("auto-redirect");
    if (auto) {
        showRedirectPopup(auto.dataset.title, auto.dataset.text, parseInt(auto.dataset.seconds, 10) || 3, function () {
            window.location = auto.dataset.url;
        });
    }
})();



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
// SHARED HELPER 4: LEADERBOARD ROWS (Phase 8)
// Draws a leaderboard inside "container".
//   rows     = the top players from the server: { rank, name, points, sectionPoints }
//   myName   = this player's name (highlighted), or "" on the host's screen
//   standing = this player's own { rank, points, sectionPoints }, or null.
//              If the player is not in the top rows, their own row is added at the end.
// =====================================================================
function placeWord(rank) {
    if (rank === 1) { return "1st"; }
    if (rank === 2) { return "2nd"; }
    if (rank === 3) { return "3rd"; }
    return rank + "th";
}

function makeBoardRow(rank, name, points, gain, isMe) {
    var row = document.createElement("div");
    row.className = "board-row" + (isMe ? " board-row-me" : "");

    var rankBox = document.createElement("span");
    rankBox.className = "board-rank";
    rankBox.textContent = rank;

    var nameBox = document.createElement("span");
    nameBox.className = "board-name";
    nameBox.textContent = name;               // textContent: a name can never run code

    var pointsBox = document.createElement("span");
    pointsBox.className = "board-points";
    pointsBox.textContent = points + (gain > 0 ? "  +" + gain : "");

    row.appendChild(rankBox);
    row.appendChild(nameBox);
    row.appendChild(pointsBox);
    return row;
}

// The "+N" shown next to a player: the points from the last question ("gain"),
// or from the whole section ("sectionPoints") on older screens.
function boardGain(entry) {
    if (entry.gain !== undefined) {
        return entry.gain;
    }
    return entry.sectionPoints || 0;
}

function drawBoard(container, rows, myName, standing) {
    container.innerHTML = "";
    var foundMe = false;

    for (var i = 0; i < rows.length; i++) {
        var isMe = (myName !== "" && rows[i].name === myName);
        if (isMe) { foundMe = true; }
        container.appendChild(makeBoardRow(rows[i].rank, rows[i].name, rows[i].points, boardGain(rows[i]), isMe));
    }

    // A player outside the top rows still sees their own position
    if (standing && !foundMe) {
        var gap = document.createElement("div");
        gap.className = "board-gap";
        gap.textContent = "\u22EE";
        container.appendChild(gap);
        container.appendChild(makeBoardRow(standing.rank, myName, standing.points, boardGain(standing), true));
    }
}


// =====================================================================
// SHARED HELPER 5: CONFETTI (Phase 9)
// Drops about 90 coloured pieces down the screen, once. The CSS in style.css animates them.
// =====================================================================
var confettiLaunched = false;

function launchConfetti() {
    if (confettiLaunched) {
        return;
    }
    confettiLaunched = true;

    var layer = document.createElement("div");
    layer.className = "confetti-layer";
    layer.setAttribute("aria-hidden", "true");

    var colours = ["#d4aa4f", "#f4de96", "#ffffff", "#b32a34", "#2a6a50", "#c9a24a"];     // gold, pale gold, white, berry red, evergreen
    for (var i = 0; i < 90; i++) {
        var piece = document.createElement("span");
        piece.className = "confetti-piece";
        piece.style.left = (Math.random() * 100) + "%";
        piece.style.background = colours[i % colours.length];
        piece.style.animationDelay = (Math.random() * 2) + "s";
        piece.style.animationDuration = (3 + Math.random() * 3) + "s";
        layer.appendChild(piece);
    }

    document.body.appendChild(layer);
    setTimeout(function () {
        document.body.removeChild(layer);       // tidy up when the confetti has finished
    }, 8000);
}


// =====================================================================
// SHARED HELPER 6: THE PODIUM (Phase 9)
// Draws the places the host has revealed so far. The server only sends revealed places.
//   data.groups = revealed podium groups, each { rank, players: [{name, points}] }
//   data.others = everyone else (or null until it is revealed)
// A newly revealed higher place appears ABOVE the ones already showing.
// =====================================================================
function drawPodium(container, data) {

    // Redraw only when something new was revealed
    var key = data.step + "|" + data.groups.length + "|" + (data.others ? data.others.length : -1);
    if (container.dataset.key === key) {
        return;
    }
    container.dataset.key = key;
    container.innerHTML = "";

    var winnerShown = false;
    var groups = data.groups.slice().sort(function (a, b) { return a.rank - b.rank; });

    for (var i = 0; i < groups.length; i++) {
        var group = groups[i];

        var card = document.createElement("div");
        card.className = "podium-card podium-rank-" + group.rank;

        var title = document.createElement("div");
        title.className = "podium-title";
        if (group.rank === 1) {
            title.textContent = "\uD83D\uDC51 " + (group.players.length > 1 ? "Winners!" : "Winner!");
            winnerShown = true;
        } else {
            title.textContent = placeWord(group.rank) + " place" + (group.players.length > 1 ? " (tie)" : "");
        }
        card.appendChild(title);

        for (var j = 0; j < group.players.length; j++) {
            var line = document.createElement("div");
            line.className = "podium-name";
            line.textContent = group.players[j].name + " \u2013 " + group.players[j].points + " pts";
            card.appendChild(line);
        }
        container.appendChild(card);
    }

    if (data.others && data.others.length > 0) {
        var rest = document.createElement("div");
        rest.className = "podium-card podium-others";
        var restTitle = document.createElement("div");
        restTitle.className = "podium-title";
        restTitle.textContent = "Everyone else";
        rest.appendChild(restTitle);
        for (var k = 0; k < data.others.length; k++) {
            rest.appendChild(makeBoardRow(data.others[k].rank, data.others[k].name, data.others[k].points, 0, false));
        }
        container.appendChild(rest);
    }

    if (winnerShown) {
        launchConfetti();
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

        var hours = Math.floor(secondsLeft / 3600);
        var minutes = Math.floor((secondsLeft % 3600) / 60);
        var seconds = secondsLeft % 60;

        // ("0" + 5).slice(-2) gives "05", so the clock always shows two digits.
        // A code that lasts an hour or more also shows the hours: 2:30:00
        var text = ("0" + minutes).slice(-2) + ":" + ("0" + seconds).slice(-2);
        if (hours > 0) {
            text = hours + ":" + text;
        }
        countdownElement.textContent = text;
    }

    var timer = setInterval(showCountdown, 1000);
    showCountdown();
}



// =====================================================================
// THE "HOW LONG SHOULD THE CODE LAST" SLIDERS (Phase 14)
// A slider (class "minutes-slider") gives a number of minutes. This writes it in words next to
// the slider: 15 -> "15 minutes", 150 -> "2 hours 30 minutes". The slider's data-label says
// which element should show the words.
// =====================================================================
function minutesInWords(total) {
    if (total < 60) {
        return total + " minutes";
    }
    var hours = Math.floor(total / 60);
    var rest = total % 60;
    var text = hours + (hours === 1 ? " hour" : " hours");
    if (rest > 0) {
        text = text + " " + rest + " minutes";
    }
    return text;
}

var minuteSliders = document.querySelectorAll(".minutes-slider");
for (var s = 0; s < minuteSliders.length; s++) {
    (function (slider) {
        var label = document.getElementById(slider.dataset.label);
        function showMinutes() {
            if (label) {
                label.textContent = minutesInWords(parseInt(slider.value));
            }
        }
        slider.addEventListener("input", showMinutes);
        showMinutes();
    })(minuteSliders[s]);
}
