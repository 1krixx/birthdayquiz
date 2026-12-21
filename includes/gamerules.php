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
define("LEAD_IN_SECONDS", 3);

// When the host SKIPS a question (or jumps ahead), players are told what happened and the new
// question starts after this many seconds ("Redirecting you to that question in 5 seconds").
define("SKIP_LEAD_IN_SECONDS", 5);

// An answer that arrives up to this many seconds after the time is up is still accepted
// (a slow phone connection should not lose a player their answer). It earns the lowest points.
define("ANSWER_GRACE_SECONDS", 1);

// true  = the question closes by itself as soon as every connected player has answered
// false = it stays open until the time is up (or the host closes it)
define("CLOSE_WHEN_ALL_ANSWERED", true);

// true  = players are told the right answer when the host reveals it
// false = players only see whether they were right or wrong
define("SHOW_CORRECT_TO_PLAYERS", true);
