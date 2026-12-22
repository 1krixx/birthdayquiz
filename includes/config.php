<?php
/*
   config.php  (goes in the includes folder)

   Game settings that may change once the final rules are known.
   A "constant" is a named value that never changes while the game runs.
*/

// After a question closes, tell each player whether they were right and how many points they got.
// Set to false if the rules say players should NOT see this.
define("SHOW_FEEDBACK", true);

// FORMSPREE: a copy of every Wish and Guest Book entry is emailed to the people below.
// The entries are ALWAYS saved in your own database as well, whatever you choose here.
//
// HOW TO SET IT UP (about 5 minutes)
//   1. Go to https://formspree.io and create a free form. Formspree emails the messages to the
//      email address the form belongs to, and shows the form's address, like
//      "https://formspree.io/f/abcdwxyz".
//   2. Paste that address between the quotes on the first line (the administrator's form).
//   3. Do the same for the birthday person's email on the second line. Formspree makes you
//      confirm an email address by clicking a link it sends, so she (or you, with her mailbox)
//      has to click that link once before her form works.
//   Leave a line as "" to switch it off. Leave both as "" to switch Formspree off completely.
define("FORMSPREE_URL_ADMIN", "https://formspree.io/f/xeakrdeq");          // the administrator's form address (messages go to YOUR email)
define("FORMSPREE_URL_CELEBRATEE", "https://formspree.io/f/meakrwpp");     // the birthday person's form address (messages go to HER email)
