// hostgame.js: the HOST's game screen (loaded by host/game.php).
// Every 2 seconds it asks api/host_game_state.php what is happening, then shows:
// the current question and progress, or the section leaderboard,
// and only the buttons that make sense right now.

var hostGame = document.getElementById("host-game");

if (hostGame) {

    var gameCount = document.getElementById("player-count");
    var questionBlock = document.getElementById("question-block");
    var gameSection = document.getElementById("game-section");
    var gameInstructions = document.getElementById("game-instructions");
    var reviewNote = document.getElementById("review-note");
    var reviewLink = document.getElementById("review-link");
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
    var boardForm = document.getElementById("board-form");
    var finishForm = document.getElementById("finish-form");

    var shownQuestionId = -1;     // which question is drawn now (so we only redraw it when it changes)
    var shownBoardKey = "";       // which leaderboard is drawn now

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

        // The game is no longer "playing" (it ended, or the reveal began): reload.
        // game.php sends the host to the right page.
        if (data.status !== "playing") {
            window.location.reload();
            return;
        }

        var question = data.question;
        var showingBoard = (data.state === "leaderboard");

        // QUESTION OR LEADERBOARD?
        setVisible(questionBlock, !showingBoard);
        setVisible(gameBoard, showingBoard);

        // THE QUESTION (redrawn only when a different question appears)
        var questionId = question ? question.id : 0;
        if (questionId !== shownQuestionId) {
            shownQuestionId = questionId;

            gameOptions.innerHTML = "";

            if (!question) {
                gameSection.textContent = "Everyone is in";
                gameInstructions.textContent = "";
                gameQuestion.textContent = "Press the button when you are ready to show the first question.";
                setVisible(gameOptions, false);
                setVisible(gameCorrect, false);

            } else {
                // For example: "Younger or Older - item 7 of 12 (question 7 of 69 in the whole game)"
                gameSection.textContent = question.section + " \u00B7 Item " + data.item + " of " + data.itemCount
                                        + " \u00B7 Question " + data.position + " of " + data.total;
                gameInstructions.textContent = question.instructions || "";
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

        // THE SECTION LEADERBOARD (redrawn only when it changes)
        if (showingBoard && data.leaderboard) {
            var boardKey = JSON.stringify(data.leaderboard);
            if (boardKey !== shownBoardKey) {
                shownBoardKey = boardKey;
                boardTitle.textContent = "Leaderboard after " + question.section;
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

        // THE BUTTONS: only the ones that make sense right now
        //   ready       -> Show first question
        //   open        -> Close question
        //   closed      -> Show leaderboard (if the section is finished) or Next question
        //   leaderboard -> Start the next section, or Finish game (after the last section)
        setVisible(closeForm, data.state === "open");

        // A section the host marks by hand: the leaderboard waits until the review is confirmed
        var reviewBlocks = (data.needsReview && !data.confirmed);
        setVisible(boardForm, data.state === "closed" && data.sectionEnd && !reviewBlocks);

        // "Review answers" shows once a typed section has at least one closed question
        setVisible(reviewLink, data.needsReview && (data.state === "closed" || data.state === "leaderboard"));
        if (data.needsReview && data.state === "closed") {
            if (data.sectionEnd && !data.confirmed) {
                reviewNote.textContent = "Last item done. Review the answers (" + data.pendingReview + " still waiting), then confirm to show the leaderboard.";
            } else if (data.pendingReview > 0) {
                reviewNote.textContent = data.pendingReview + " typed answers are waiting for your review. You can do it now or after the last item.";
            } else {
                reviewNote.textContent = "";
            }
            setVisible(reviewNote, reviewNote.textContent !== "");
        } else {
            setVisible(reviewNote, false);
        }

        var showNext = (data.state === "ready")
                    || (data.state === "closed" && !data.sectionEnd && data.hasNext)
                    || (data.state === "leaderboard" && data.hasNext);
        setVisible(nextForm, showNext);

        if (data.state === "ready") {
            nextButton.textContent = "Show first question";
        } else if (data.state === "leaderboard") {
            nextButton.textContent = "Start the next section";
        } else {
            nextButton.textContent = "Next question";
        }

        setVisible(finishForm, data.state === "leaderboard" && !data.hasNext);
    }, 2000);
}
