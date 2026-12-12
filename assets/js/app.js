// app.js: the JavaScript shared by all pages.
// It is loaded on every page, so each section first checks that the page it needs exists.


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
