<?php
/*
   logout.php  (goes in the host folder)

   Shows nothing. Ends the host's session and returns to the login page.
*/

include "../includes/session.php";

session_unset();        // remove everything saved in the session
session_destroy();      // end the session completely

header("Location: login.php");
exit;
