// hostgame.js: the HOST's game screen (loaded by host/game.php).
// Every 2 seconds it asks api/host_game_state.php what is happening, then shows:
// the current question, how many players have answered, who is still to answer,
// and only the buttons that make sense right now.

var hostGame = document.getElementById("host-game");

if (hostGame) {

    var gameCount = document.getElementById("player-count");
    var gameSection = document.getElementById("game-section");
    var gameQuestion = document.getElementById("game-question");
    var gameOptions = document.getElementById("game-options");
    var gameCorrect = document.getElementById("game-correct");
    var answeredCount = document.getElementById("answered-count");
    var activeCount = document.getElementById("active-count");
    var answerBar = document.getElementById("answer-bar");
    var waitingTitle = document.getElementById("waiting-title");
    var waitingList = document.getElementById("waiting-list");
    var nextForm = document.getElementById("next-form");
    var nextButton = document.getElementById("next-button");
    var closeForm = document.getElementById("close-form");
    var lastNote = document.getElementById("last-note");

    var shownQuestionId = -1;      // which question is drawn now (so we only redraw it when it changes)

    // Shows (true) or hides (false) an element. d-none is a Bootstrap class that hides.
    function setVisible(element, visible) {
        if (visible) {
            element.classList.remove("d-none");
        } else {
            element.classList.add("d-none");
        }
    }

    startPolling(hostGame.dataset.api, function (data) {

        // Not signed in, or not this host's room: go to the dashboard
        if (data.ok === false) {
            window.location = "dashboard.php";
            return;
        }

        // The game is no longer "playing" (it ended): reload to show the right page
        if (data.status !== "playing") {
            window.location.reload();
            return;
        }

        var question = data.question;

        // THE QUESTION (redrawn only when a different question appears)
        var questionId = question ? question.id : 0;
        if (questionId !== shownQuestionId) {
            shownQuestionId = questionId;

            gameOptions.innerHTML = "";

            if (!question) {
                gameSection.textContent = "Everyone is in";
                gameQuestion.textContent = "Press the button when you are ready to show the first question.";
                setVisible(gameOptions, false);
                setVisible(gameCorrect, false);

            } else {
                gameSection.textContent = question.section + " \u00B7 Question " + data.position + " of " + data.total;
                gameQuestion.textContent = question.text;

                // The options, one per line. The correct one is made bold with a tick.
                if (question.type === "choice") {
                    for (var i = 0; i < question.options.length; i++) {
                        var item = document.createElement("li");
                        item.textContent = question.options[i];
                        if (question.options[i] === question.correct) {
                            item.classList.add("fw-bold");
                            item.textContent = question.options[i] + " \u2713";
                        }
                        gameOptions.appendChild(item);
                    }
                    setVisible(gameOptions, true);
                } else {
                    setVisible(gameOptions, false);
                }

                // The correct answer in words (only the host sees this)
                if (question.correct !== "") {
                    gameCorrect.textContent = "Correct answer (only you can see this): " + question.correct;
                } else {
                    gameCorrect.textContent = "This question has no fixed correct answer.";
                }
                setVisible(gameCorrect, true);
            }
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

        // THE BUTTONS: only the ones that make sense right now
        //   ready  -> Show first question
        //   open   -> Close question
        //   closed -> Next question (or a note if that was the last one)
        setVisible(closeForm, data.state === "open");

        var showNext = (data.state === "ready") || (data.state === "closed" && data.hasNext);
        setVisible(nextForm, showNext);
        nextButton.textContent = (data.state === "ready") ? "Show first question" : "Next question";

        setVisible(lastNote, data.state === "closed" && !data.hasNext);
    }, 2000);
}