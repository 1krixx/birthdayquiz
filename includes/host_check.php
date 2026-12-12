<?php
/*
   host_check.php  (goes in the includes folder)

   The "bouncer" for the host pages. Put it at the top of every page in the host folder
   that only a signed-in host may see.

   If nobody is signed in, it sends the visitor to the host login page and stops.
*/

include __DIR__ . "/session.php";     // __DIR__ = the folder this file is in (includes)

// admin_id is saved in the session when the host logs in (see host/login.php).
// isset() asks: "has it been saved?"  The ! means NOT.
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");    // login.php is in the same folder as the host pages
    exit;                             // stop here: nothing below this runs
}
