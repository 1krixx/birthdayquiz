<?php
/*
   config.php  (goes in the includes folder)

   Game settings that may change once the final rules are known.
   A "constant" is a named value that never changes while the game runs.
*/

// After a question closes, tell each player whether they were right and how many points they got.
// Set to false if the rules say players should NOT see this.
define("SHOW_FEEDBACK", true);

// FORMSPREE (Phase 10): a copy of every Wish and Guest Book entry can be emailed to you.
// 1) Make a free form at https://formspree.io  2) paste its address below, for example
//    "https://formspree.io/f/abcdwxyz".  Leave it as "" to switch Formspree off.
// The entries are ALWAYS saved in your own database as well, whatever you choose here.
define("FORMSPREE_URL", "");
