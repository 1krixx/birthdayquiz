// hostgame.js: the HOST's game screen (loaded by host/game.php).
// Every 2 seconds it asks api/host_game_state.php what is happening.
// Between those answers a small timer (every 0.2 seconds) counts the clock down on the screen.
//
// The states of a question:
//   ready    -> nothing shown yet            button: Next question
//   open     -> 3, 2, 1 then the clock runs  buttons: Close now (and Reveal answer once the time is up)
//   closed   -> time is up                   button: Reveal answer
//   revealed -> correct answer + leaderboard buttons: Next question, or Finish game

var hostGame = document.getElementById("host-game");

if (hostGame) {

    var gameCount = document.getElementById("player-count");
    var gameSection = document.getElementById("game-section");
    var gameInstructions = document.getElementById("game-instructions");
    var clockNumber = document.getElementById("clock-number");
    var clockBar = document.getElementById("clock-bar");
    var gameQuestion = document.getElementById("game-question");
    var gameOptions = document.getElementById("game-options");
    var gameCorrect = document.getElementById("game-correct");
    var answeredCount = document.getElementById("answered-count");
    var activeCount = document.getElementById("active-count");
    var answerBar = document.getElementById("answer-bar");
    var waitingTitle = document.getElementById("waiting-title");
    var waitingList = document.getElementById("waiting-list");
    var gameBoard = document.getElementById("game-board");
    var boardTitle = document.getElementById("board-title");
    var boardList = document.getElementById("board-list");
    var boardMore = document.getElementById("board-more");
    var nextForm = document.getElementById("next-form");
    var nextButton = document.getElementById("next-button");
    var closeForm = document.getElementById("close-form");
    var revealForm = document.getElementById("reveal-form");
    var finishForm = document.getElementById("finish-form");
    var skipForm = document.getElementById("skip-form");
    var skipButton = document.getElementById("skip-button");
    var jumpForm = document.getElementById("jump-form");
    var jumpTarget = document.getElementById("jump-target");
    var skipNote = document.getElementById("skip-note");

    var skippingCurrent = false;  // true while a question is on screen that a jump would throw away

    // The question asked before a jump. It uses the question chosen in the list right now.
    function updateJumpConfirm() {
        jumpForm.setAttribute("data-confirm", "Skip ahead to question " + jumpTarget.value + "? Every question in between is skipped"
            + (skippingCurrent ? ", and answers already given to this question are thrown away." : "."));
    }
    jumpTarget.addEventListener("change", updateJumpConfirm);

    var shownKey = "";            // which question (and which stage) is drawn now
    var shownBoardKey = "";       // which leaderboard is drawn now
    var lastData = null;          // the latest answer from the server
    var pollAt = 0;               // the moment (in this page's clock) that answer arrived

    // Shows (true) or hides (false) an element. d-none is a Bootstrap class that hides.
    function setVisible(element, visible) {
        if (visible) {
            element.classList.remove("d-none");
        } else {
            element.classList.add("d-none");
        }
    }

    // THE CLOCK. Called 5 times a second. It works only from the numbers of the last answer
    // from the server, so no clock on the host's computer decides anything important.
    function tick() {
        if (!lastData) {
            return;
        }
        var data = lastData;
        var now = performance.now();

        // No clock is needed before the first question or after the reveal
        setVisible(clockNumber.parentNode, data.state === "open" || data.state === "closed");

        var leadIn = false;       // the 3, 2, 1 is running
        var timeUp = false;       // the question's time has run out

        if (data.state === "open") {
            var startAt = pollAt + data.startsInMs;
            var deadline = startAt + data.msLeft;

            if (now < startAt) {
                leadIn = true;
                clockNumber.textContent = Math.ceil((startAt - now) / 1000);
                clockNumber.className = "clock-number clock-leadin";
                clockBar.style.width = "100%";
            } else if (now < deadline) {
                var left = deadline - now;
                clockNumber.textContent = Math.ceil(left / 1000);
                clockNumber.className = "clock-number" + (left <= 5000 ? " clock-low" : "");
                clockBar.style.width = (left / (data.timeLimit * 1000) * 100) + "%";
            } else {
                timeUp = true;
                clockNumber.textContent = "0";
                clockNumber.className = "clock-number clock-low";
                clockBar.style.width = "0%";
            }

        } else if (data.state === "closed" || data.state === "revealed") {
            timeUp = true;
            clockNumber.textContent = (data.state === "closed") ? "Time's up!" : "";
            clockNumber.className = "clock-number clock-low";
            clockBar.style.width = "0%";

        } else {
            clockNumber.textContent = "";
            clockBar.style.width = "0%";
        }

        // After a skip: tell the host what was skipped while the countdown runs
        if (leadIn && data.skippedFrom !== null) {
            var secs = Math.max(1, Math.ceil((pollAt + data.startsInMs - now) / 1000));
            if (data.skippedFrom >= data.position - 1) {
                skipNote.textContent = "Skipped question " + (data.position - 1) + ". Question " + data.position + " starts in " + secs + "...";
            } else {
                skipNote.textContent = "Skipped from question " + data.skippedFrom + " to question " + data.position + ". It starts in " + secs + "...";
            }
            setVisible(skipNote, true);
        } else {
            setVisible(skipNote, false);
        }

        // During the 3, 2, 1 the question itself stays hidden, so everybody starts together
        setVisible(gameQuestion, !leadIn);
        if (data.question && data.question.type === "choice") {
            setVisible(gameOptions, !leadIn);
        }

        // The buttons that depend on the clock
        setVisible(closeForm, data.state === "open" && !leadIn && !timeUp);
        setVisible(revealForm, data.state === "closed" || (data.state === "open" && timeUp));
    }
    setInterval(tick, 200);


    startPolling(hostGame.dataset.api, function (data) {

        // Not signed in, or not this host's room: go to the dashboard
        if (data.ok === false) {
            window.location = "dashboard.php";
            return;
        }

        // The game is no longer "playing" (it ended, or the reveal began): reload.
        // game.php sends the host to the right page.
        if (data.status !== "playing") {
            window.location.reload();
            return;
        }

        lastData = data;
        pollAt = performance.now();

        var question = data.question;
        var revealed = (data.state === "revealed");

        // THE QUESTION (redrawn only when a different question appears, or when it is revealed)
        var key = (question ? question.id : 0) + "|" + revealed;
        if (key !== shownKey) {
            shownKey = key;

            gameOptions.innerHTML = "";

            if (!question) {
                gameSection.textContent = "Everyone is in";
                gameInstructions.textContent = "";
                gameQuestion.textContent = "Press the button when you are ready to show the first question.";
                setVisible(gameOptions, false);
                setVisible(gameCorrect, false);

            } else {
                // For example: "Younger or Older - item 7 of 10 - Question 7 of 51"
                gameSection.textContent = question.section + " \u00B7 Item " + data.item + " of " + data.itemCount
                                        + " \u00B7 Question " + data.position + " of " + data.total
                                        + " \u00B7 " + data.timeLimit + " seconds";
                gameInstructions.textContent = question.instructions || "";
                gameQuestion.textContent = question.text;

                // The options, one per line. After the reveal: the right one ticked, and how many chose each.
                if (question.type === "choice") {
                    for (var i = 0; i < question.options.length; i++) {
                        var item = document.createElement("li");
                        var text = question.options[i];

                        if (revealed && data.counts) {
                            text = text + "  (" + data.counts[i] + ")";
                        }
                        if (revealed && question.options[i] === question.correct) {
                            item.classList.add("fw-bold", "correct-option");
                            text = text + " \u2713";
                        }
                        item.textContent = text;       // textContent = plain text, never code
                        gameOptions.appendChild(item);
                    }
                    setVisible(gameOptions, true);
                } else {
                    setVisible(gameOptions, false);
                }

                // The correct answer in words: only AFTER the reveal
                if (revealed) {
                    if (question.correct !== "") {
                        gameCorrect.textContent = "Correct answer: " + question.correct;
                    } else {
                        gameCorrect.textContent = "This question has no answer set in the Answer key.";
                    }
                    setVisible(gameCorrect, true);
                } else {
                    setVisible(gameCorrect, false);
                }
            }
        }

        // THE LEADERBOARD: only after the reveal (redrawn only when it changes)
        setVisible(gameBoard, revealed && data.leaderboard !== null);
        if (revealed && data.leaderboard) {
            var boardKey = JSON.stringify(data.leaderboard);
            if (boardKey !== shownBoardKey) {
                shownBoardKey = boardKey;
                boardTitle.textContent = "Leaderboard";
                drawBoard(boardList, data.leaderboard, "", null);
                var more = data.playerTotal - data.leaderboard.length;
                boardMore.textContent = more > 0 ? "and " + more + " more players" : "";
            }
        } else {
            shownBoardKey = "";
        }

        // THE PROGRESS (updated every time)
        gameCount.textContent = data.activeCount;
        answeredCount.textContent = data.answeredCount;
        activeCount.textContent = data.activeCount;

        var percent = 0;
        if (data.activeCount > 0) {
            percent = Math.round((data.answeredCount / data.activeCount) * 100);
        }
        answerBar.style.width = percent + "%";

        // WHO IS STILL TO ANSWER (only while the question is open)
        if (data.state === "open") {
            drawChips(waitingList, data.waitingOn, "");
            setVisible(waitingTitle, data.waitingOn.length > 0);
        } else {
            drawChips(waitingList, [], "");
            setVisible(waitingTitle, false);
        }

        // THE BUTTONS that do not depend on the clock (tick() does the others)
        setVisible(nextForm, data.state === "ready" || (revealed && data.hasNext));
        nextButton.textContent = (data.state === "ready") ? "Show first question" : "Next question";
        setVisible(finishForm, revealed && !data.hasNext);

        // SKIP BUTTONS. Skipping is possible while a later question exists:
        //   open or closed question: skip it and land on the next one (position + 1)
        //   ready or revealed:       skip the next one and land on the one after (position + 2)
        var showing = (data.state === "open" || data.state === "closed");
        var lowest = showing ? data.position + 1 : data.position + 2;
        var canSkip = (lowest <= data.total);

        setVisible(skipForm, canSkip);
        setVisible(jumpForm, canSkip);

        if (canSkip) {
            var landing = showing ? data.position + 1 : data.position + 2;
            var skippedFirst = showing ? data.position : data.position + 1;
            skipButton.textContent = showing ? "Skip this question" : "Skip next question";
            skipForm.setAttribute("data-confirm", "Skip question " + skippedFirst + " and go to question " + landing + "?"
                + (showing ? " Answers already given to this question will be thrown away." : ""));

            // The list: questions that cannot be jumped to (already played, or the very next one) are greyed out
            for (var i = 0; i < jumpTarget.options.length; i++) {
                jumpTarget.options[i].disabled = (parseInt(jumpTarget.options[i].value, 10) < lowest);
            }
            // If the chosen one just became unavailable, pick the first one that is available
            if (jumpTarget.selectedOptions.length === 0 || jumpTarget.selectedOptions[0].disabled) {
                for (var k = 0; k < jumpTarget.options.length; k++) {
                    if (!jumpTarget.options[k].disabled) {
                        jumpTarget.selectedIndex = k;
                        break;
                    }
                }
            }
            skippingCurrent = showing;
            updateJumpConfirm();
        }

        tick();
    }, 2000);
}
