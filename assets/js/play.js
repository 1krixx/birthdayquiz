// play.js: the PLAYER's game screen (loaded by play.php).
// Every 2 seconds it asks api/game_state.php what the game is doing. Between those answers a
// small timer (every 0.2 seconds) counts the clock down on the screen.
// The screen shows, in order for each question:
//   - "3, 2, 1" (the question is still hidden, so everybody starts together),
//   - the question with its answer buttons and the clock,
//   - "Time's up" and a waiting message,
//   - after the host reveals the answer: right or wrong, your points, the correct answer
//     and the leaderboard of all players.

var playBox = document.getElementById("play");

if (playBox) {

    var playHead = document.getElementById("play-head");
    var playInstructions = document.getElementById("play-instructions");
    var playProgress = document.getElementById("play-progress");
    var playQuestion = document.getElementById("play-question");
    var playAnswers = document.getElementById("play-answers");
    var playMessage = document.getElementById("play-message");
    var playYours = document.getElementById("play-yours");
    var playDots = document.getElementById("play-dots");
    var playResult = document.getElementById("play-result");
    var playCorrect = document.getElementById("play-correct");
    var playClock = document.getElementById("play-clock");
    var playClockNumber = document.getElementById("play-clock-number");
    var playClockBar = document.getElementById("play-clock-bar");

    // drawnKey describes what is on the screen now. We only redraw when it changes,
    // so a player who is typing an answer does not lose their text every 2 seconds.
    var drawnKey = "";
    var sending = false;       // true while an answer is on its way to the server
    var lastData = null;       // the latest answer from the server
    var pollAt = 0;            // the moment (in this page's clock) that answer arrived


    // Shows a message, and shows or hides the three waiting dots
    function showMessage(text, withDots) {
        playMessage.textContent = text;
        if (withDots) {
            playDots.classList.remove("d-none");
        } else {
            playDots.classList.add("d-none");
        }
    }

    // Shows "Correct! +950 points", "Not this time" or "No answer", with the points (after the reveal).
    // Nothing is shown for a question that has no fixed correct answer.
    function showFeedback(feedback) {
        playResult.className = "fs-3 fw-bold mb-1";
        if (!feedback || !feedback.scorable) {
            playResult.textContent = "";
            return;
        }
        if (feedback.correct) {
            playResult.textContent = "Correct! +" + feedback.points + " points";
            playResult.classList.add("text-success");
        } else if (feedback.answered) {
            playResult.textContent = "Not this time. 0 points";
            playResult.classList.add("text-danger");
        } else {
            playResult.textContent = "No answer. 0 points";
            playResult.classList.add("text-danger");
        }
    }

    // Removes everything from the answer area (no player text is involved, so this is safe)
    function clearAnswers() {
        playAnswers.innerHTML = "";
    }

    // Turns the answer buttons or box on or off while an answer is being sent
    function setAnswersEnabled(enabled) {
        var controls = playAnswers.querySelectorAll("button, input");
        for (var i = 0; i < controls.length; i++) {
            controls[i].disabled = !enabled;
        }
    }


    // SENDING AN ANSWER to api/submit_answer.php
    function sendAnswer(questionId, answer) {

        if (sending) {
            return;            // already sending one: ignore a double tap
        }
        sending = true;
        setAnswersEnabled(false);

        // URLSearchParams builds the same data a normal HTML form would send
        var body = new URLSearchParams();
        body.append("question", questionId);
        body.append("answer", answer);

        fetch("api/submit_answer.php", { method: "POST", body: body, credentials: "same-origin" })
            .then(function (response) {
                return response.json();
            })
            .then(function (result) {
                sending = false;

                if (result.ok || result.reason === "already_answered") {
                    // The answer is in. Show the waiting screen straight away.
                    clearAnswers();
                    showMessage("Answer sent! Waiting for the others...", true);
                    // Remember it now, so the 0.2-second timer does not draw the buttons again
                    lastData.answered = true;
                    lastData.yourAnswer = answer;
                    drawnKey = "";
                    drawScreen();

                } else if (result.reason === "closed" || result.reason === "wrong_question") {
                    clearAnswers();
                    showMessage("Too late! The time for that question has run out.", true);
                    lastData.startsInMs = 0;
                    lastData.msLeft = 0;
                    pollAt = performance.now();
                    drawnKey = "";
                    drawScreen();

                } else if (result.reason === "not_started") {
                    // The countdown has not finished on the server yet: let the player tap again
                    setAnswersEnabled(true);
                    showMessage("Wait for the start...", false);

                } else {
                    // invalid_answer or anything unexpected: let the player try again
                    setAnswersEnabled(true);
                    showMessage("Please check your answer and try again.", false);
                }
            })
            .catch(function () {
                // No connection: let the player try again
                sending = false;
                setAnswersEnabled(true);
                showMessage("Could not send your answer. Check your connection and try again.", false);
            });
    }


    // DRAWING THE ANSWER CONTROLS
    function drawChoiceButtons(question) {
        for (var i = 0; i < question.options.length; i++) {
            var button = document.createElement("button");
            button.type = "button";
            // answer-btn-1 to answer-btn-4 give each button its own colour (then the colours repeat)
            button.className = "answer-btn answer-btn-" + ((i % 4) + 1);
            button.textContent = question.options[i];        // textContent = plain text, never code

            // Each button remembers which option number it stands for (1 = the first option)
            button.dataset.number = String(i + 1);
            button.addEventListener("click", function () {
                sendAnswer(question.id, this.dataset.number);
            });

            playAnswers.appendChild(button);
        }
    }

    function drawTextBox(question) {
        var box = document.createElement("input");
        box.type = "text";
        box.className = "form-control big-input mb-3";
        box.maxLength = 200;
        box.placeholder = "Type your answer";
        box.autocomplete = "off";

        var send = document.createElement("button");
        send.type = "button";
        send.className = "btn-party";
        send.textContent = "Send answer";

        // Tapping the button, or pressing Enter, sends the answer
        send.addEventListener("click", function () {
            sendAnswer(question.id, box.value);
        });
        box.addEventListener("keydown", function (event) {
            if (event.key === "Enter") {
                sendAnswer(question.id, box.value);
            }
        });

        playAnswers.appendChild(box);
        playAnswers.appendChild(send);
    }

    // The player's own answer as words (for choice questions the saved value is the option NUMBER)
    function describeAnswer(question, savedAnswer) {
        if (question.type === "choice") {
            var option = question.options[parseInt(savedAnswer, 10) - 1];
            if (option !== undefined) {
                return option;
            }
        }
        return savedAnswer;
    }


    // Which part of the question are we in on THIS phone right now?
    //   "leadin"  = the 3, 2, 1      "running" = the clock is running      "over" = the time has run out
    function currentPhase() {
        var now = performance.now();
        var startAt = pollAt + lastData.startsInMs;
        var deadline = startAt + lastData.msLeft;
        if (now < startAt) {
            return "leadin";
        }
        if (now < deadline) {
            return "running";
        }
        return "over";
    }

    // Draws the clock number and bar. Called 5 times a second.
    function drawClock() {
        if (!lastData || !lastData.question || lastData.state !== "open") {
            playClock.classList.add("d-none");
            return;
        }
        playClock.classList.remove("d-none");

        var now = performance.now();
        var startAt = pollAt + lastData.startsInMs;
        var deadline = startAt + lastData.msLeft;

        if (now < startAt) {
            playClockNumber.textContent = Math.ceil((startAt - now) / 1000);
            playClockNumber.className = "clock-number clock-leadin";
            playClockBar.style.width = "100%";
        } else if (now < deadline) {
            var left = deadline - now;
            playClockNumber.textContent = Math.ceil(left / 1000);
            playClockNumber.className = "clock-number" + (left <= 5000 ? " clock-low" : "");
            playClockBar.style.width = (left / (lastData.timeLimit * 1000) * 100) + "%";
        } else {
            playClockNumber.textContent = "0";
            playClockNumber.className = "clock-number clock-low";
            playClockBar.style.width = "0%";
        }
    }

    // The sentence shown while the countdown after a "skip" runs
    function skipText(skip, secondsLeft) {
        var what;
        if (skip.from >= skip.to - 1) {
            what = "The host skipped question " + (skip.to - 1) + ".";
        } else {
            what = "The host skipped from question " + skip.from + " to question " + skip.to + ".";
        }
        return what + " Redirecting you to that question in " + secondsLeft + (secondsLeft === 1 ? " second..." : " seconds...");
    }

    // Draws the whole screen from the latest answer, but only if something changed.
    function drawScreen() {
        var data = lastData;
        var question = data.question;

        var phase = "";
        if (data.state === "open" && question) {
            phase = currentPhase();
        }
        var key = data.state + "|" + (question ? question.id : 0) + "|" + data.answered + "|" + phase;

        if (key !== drawnKey && !sending) {
            drawnKey = key;
            clearAnswers();
            playYours.textContent = "";
            playCorrect.textContent = "";
            showFeedback(null);

            if (!question) {
                // No question yet
                playHead.textContent = "Get ready!";
                playInstructions.textContent = "";
                playProgress.textContent = "";
                playQuestion.textContent = "";
                showMessage("The first question is coming up...", true);

            } else {
                // The sheet heading: the section title, its instructions, and "Item 7 of 12"
                playHead.textContent = question.section;
                playInstructions.textContent = question.instructions || "";
                playProgress.textContent = "Question " + data.position + " of " + data.total + " \u00B7 Item " + data.item + " of " + data.itemCount;
                playQuestion.textContent = question.text;

                if (data.state === "revealed") {
                    // THE REVEAL: right or wrong, the points, the correct answer, everyone's scores
                    showFeedback(data.feedback);
                    if (data.correctAnswer !== null) {
                        playCorrect.textContent = "The answer: " + data.correctAnswer;
                    }
                    if (data.standing) {
                        var gain = data.standing.gain > 0 ? " (+" + data.standing.gain + " on this question)" : "";
                        playYours.textContent = "You are " + placeWord(data.standing.rank) + " with " + data.standing.points + " points" + gain;
                    }
                    if (data.leaderboard) {
                        drawBoard(playAnswers, data.leaderboard, data.you, data.standing);
                    }
                    showMessage("Waiting for the host to continue...", true);

                } else if (data.state === "open" && phase === "leadin") {
                    // THE 3, 2, 1: the question stays hidden until the start
                    playQuestion.textContent = "Get ready!";
                    showMessage("", false);

                } else if (data.state === "open" && phase === "running" && !data.answered) {
                    // ANSWER NOW
                    showMessage("", false);
                    if (question.type === "choice") {
                        drawChoiceButtons(question);
                    } else {
                        drawTextBox(question);
                    }

                } else if (data.answered) {
                    playYours.textContent = "Your answer: " + describeAnswer(question, data.yourAnswer);

                } else {
                    // The time is up and this player did not answer
                    playYours.textContent = "You did not answer this one.";
                }
            }
        }

        // The messages that change as other players answer are updated every time
        if (question && !sending && drawnKey === key) {
            if (data.state === "open" && phase === "leadin" && data.skip) {
                var secondsLeft = Math.max(1, Math.ceil((pollAt + data.startsInMs - performance.now()) / 1000));
                showMessage(skipText(data.skip, secondsLeft), false);
            } else if (data.state === "open" && phase === "running" && data.answered) {
                showMessage("Answer sent! Waiting for the others (" + data.answeredCount + " of " + data.activeCount + " answered)", true);
            } else if (data.state === "open" && phase === "over") {
                showMessage("Time's up! Waiting for the host to reveal the answer...", true);
            } else if (data.state === "closed") {
                showMessage("Time's up! Waiting for the host to reveal the answer...", true);
            }
        }

        drawClock();
    }

    // Counts the clock down between the answers from the server
    setInterval(function () {
        if (lastData && lastData.ok && lastData.status === "playing") {
            drawScreen();
        }
    }, 200);


    // WHAT TO DO WITH EACH ANSWER FROM THE SERVER
    startPolling(playBox.dataset.api, function (data) {

        // Not in a room any more: back to the join page
        if (data.ok === false) {
            window.location = "index.php";
            return;
        }

        // The game is not running: go where the player belongs
        if (data.status === "lobby") {
            window.location = "lobby.php";
            return;
        }
        if (data.status === "results") {
            window.location = "results.php";
            return;
        }
        // Joined a running game and the host has not accepted yet (Phase 14)
        if (data.status === "pending" || data.status === "declined") {
            window.location = "waiting.php";
            return;
        }
        if (data.status === "closed") {
            window.location = "index.php?closed=1";
            return;
        }
        if (data.status === "finished") {
            // The host ended the game: tell the player, then go to the join page
            showRedirectPopup("The game has ended", "The host has ended the game. Thanks for playing!", 3, function () {
                window.location = "index.php?ended=1";
            });
            return;
        }

        lastData = data;
        pollAt = performance.now();
        drawScreen();
    }, POLL_MS);
}
