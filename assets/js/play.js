// play.js: the PLAYER's game screen (loaded by play.php).
// Every 2 seconds it asks api/game_state.php what the game is doing, and draws:
//   - nothing yet ("get ready"),
//   - the question with its answer buttons,
//   - or a waiting message after the player has answered.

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

    // drawnKey describes what is on the screen now. We only redraw when it changes,
    // so a player who is typing an answer does not lose their text every 2 seconds.
    var drawnKey = "";
    var sending = false;       // true while an answer is on its way to the server


    // Shows a message, and shows or hides the three waiting dots
    function showMessage(text, withDots) {
        playMessage.textContent = text;
        if (withDots) {
            playDots.classList.remove("d-none");
        } else {
            playDots.classList.add("d-none");
        }
    }

    // Shows "Correct! +100 points" or "Not this time" (only after the question has closed).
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
        } else {
            playResult.textContent = "Not this time";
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
                    drawnKey = "";          // the next update redraws everything properly

                } else if (result.reason === "closed" || result.reason === "wrong_question") {
                    clearAnswers();
                    showMessage("Too late! That question has closed.", true);
                    drawnKey = "";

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
        if (data.status === "closed") {
            window.location = "index.php?closed=1";
            return;
        }
        if (data.status === "finished") {
            window.location = "index.php?ended=1";
            return;
        }

        var question = data.question;

        // Work out what should be on the screen, and redraw only if it changed
        var key = data.state + "|" + (question ? question.id : 0) + "|" + data.answered;

        if (key !== drawnKey && !sending) {
            drawnKey = key;
            clearAnswers();
            playYours.textContent = "";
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
                playProgress.textContent = "Item " + data.item + " of " + data.itemCount;
                playQuestion.textContent = question.text;

                if (data.state === "leaderboard") {
                    // THE SECTION LEADERBOARD
                    playQuestion.textContent = "Leaderboard after " + question.section;
                    drawBoard(playAnswers, data.leaderboard, data.you, data.standing);
                    if (data.standing) {
                        var gain = data.standing.sectionPoints > 0 ? " (+" + data.standing.sectionPoints + " this section)" : "";
                        playYours.textContent = "You are " + placeWord(data.standing.rank) + " with " + data.standing.points + " points" + gain;
                    }
                    showFeedback(data.feedback);
                    showMessage("Waiting for the host to continue...", true);

                } else if (data.state === "open" && !data.answered) {
                    // ANSWER NOW
                    showMessage("", false);
                    if (question.type === "choice") {
                        drawChoiceButtons(question);
                    } else {
                        drawTextBox(question);
                    }

                } else if (data.answered) {
                    playYours.textContent = "Your answer: " + describeAnswer(question, data.yourAnswer);
                    showFeedback(data.feedback);

                } else {
                    // The question is closed and this player did not answer
                    playYours.textContent = "You did not answer this one.";
                }
            }
        }

        // The messages that change as other players answer are updated every time
        if (question && !sending) {
            if (data.state === "open" && data.answered) {
                showMessage("Answer sent! Waiting for the others (" + data.answeredCount + " of " + data.activeCount + " answered)", true);
            } else if (data.state === "closed" && data.awaitingReview) {
                showMessage("Answers are closed. The host is checking the answers...", true);
            } else if (data.state === "closed") {
                showMessage("Answers are closed. Waiting for the next question...", true);
            }
        }
    }, 2000);
}
