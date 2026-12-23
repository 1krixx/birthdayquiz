<?php
/*
   gamerules.php  (goes in the includes folder)  -  Phase 11: the rules of the timed game

   All the numbers you may want to change are here, in one place.
   A "constant" is a named value that never changes while the game runs.
   (Your own settings in config.php, including your Formspree address, are not touched.)
*/

// POINTS. Each question has a maximum number of points (the Points column in the questions
// table, 1000 at the moment) and a time limit in seconds (the TimeLimit column, 20 at the moment).
// A correct answer in the 1st second earns the full points. Every extra second takes away
// Points divided by TimeLimit. The last second still earns that small amount.
// A wrong answer, or no answer, earns 0.

// A short countdown ("3, 2, 1") before each question starts, so every phone begins together.
define("LEAD_IN_SECONDS", 2);

// When the host SKIPS a question (or jumps ahead), players are told what happened and the new
// question starts after this many seconds ("Redirecting you to that question in 3 seconds").
define("SKIP_LEAD_IN_SECONDS", 3);

// An answer that arrives up to this many seconds after the time is up is still accepted
// (a slow phone connection should not lose a player their answer). It earns the lowest points.
define("ANSWER_GRACE_SECONDS", 1);

// true  = the question closes by itself as soon as every connected player has answered
// false = it stays open until the time is up (or the host closes it)
define("CLOSE_WHEN_ALL_ANSWERED", true);

// true  = players are told the right answer when the host reveals it
// false = players only see whether they were right or wrong
define("SHOW_CORRECT_TO_PLAYERS", true);


// ---------------------------------------------------------------------
// PHASE 14: HOW LONG A ROOM CODE LASTS, AND LATE JOINERS
// ---------------------------------------------------------------------
// The host chooses how long a room code works (the slider on the dashboard and the room page).
// These are minutes. A code that has expired cannot be used to join, even by a late joiner.
define("CODE_MINUTES_MIN", 15);        // shortest time allowed: 15 minutes
define("CODE_MINUTES_MAX", 300);       // longest time allowed: 5 hours
define("CODE_MINUTES_DEFAULT", 15);    // what the slider starts on

// Somebody who joins AFTER the game has started must be accepted by the host first.
// So that nobody can flood the host with requests, no more than this many can be waiting at once.
define("MAX_PENDING_JOINS", 10);


// ---------------------------------------------------------------------
// PHASE 15: INSTANT NEWS FOR THE HOST, AND JOINING THE CURRENT GAME FROM THE POSTER QR CODE
// ---------------------------------------------------------------------
// The host's screens use "long polling": the server holds the host's question for up to this many
// seconds and answers THE MOMENT something changes (an answer comes in, a player joins...).
define("HOST_WAIT_SECONDS", 20);

// true  = somebody who opens the plain site address (for example by scanning the poster QR code)
//         is taken to the game that is open right now, with the room code already filled in.
//         They only type their name. If no game is open, they see the normal "type the code" page.
// false = they must always type the room code (the old way).
define("AUTO_JOIN_LATEST_ROOM", true);


// ---------------------------------------------------------------------
// PHASE 16: THE PARTY ROOM (one permanent code, one QR code you can print)
// ---------------------------------------------------------------------
// The host can open a special room that always has THIS code. Print the QR code for it once
// (it opens  your-site/?code=PARTY1 ). When the host has the party room open, scanning works.
// When the host has closed it, the person is told "the party room is not open right now".
// Exactly 6 CAPITAL letters or numbers. It uses the digit 1, which the random codes never use,
// so a normal room can never get the same code by accident.
define("PARTY_ROOM_CODE", "PARTY1");
