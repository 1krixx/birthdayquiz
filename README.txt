PHASE 15  (no database change needed)

Copy these into your birthdayquiz folder, keeping the same folder names, and say Yes to replace:

  index.php
  includes/gamerules.php
  includes/header.php
  includes/footer.php
  api/host_game_state.php
  api/host_lobby_state.php
  assets/js/app.js  hostgame.js  hostroom.js  hostresults.js  lobby.js  play.js  results.js  waiting.js

Copy ALL of them (app.js especially): the pages now need the new app.js.
Then push to GitHub / redeploy on Render, and press Ctrl+F5 once in each browser.

What changed
 1. Host screens get news instantly (long polling). Answers appear on the host screen in well under a second.
 2. The host room page list is more robust. If it is ever wrong, a red bar now says why.
 3. The plain site address (the poster QR) now opens the game that is open right now, code filled in.
    To turn that off: in includes/gamerules.php set AUTO_JOIN_LATEST_ROOM to false.
 4. header.php / footer.php add ?v=... to the CSS/JS links so browsers never mix old and new files.
