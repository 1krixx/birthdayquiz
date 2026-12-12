<?php
/*
   session.php  (goes in the includes folder)

   Starts the PHP session in ONE place, so every host page does it the same way.

   A session is PHP's memory for one visitor. When the host logs in, we save their
   AdminID in it, and every later page can read it to know who is logged in.
*/

// Only set the cookie rules if the session has not started yet
if (session_status() == PHP_SESSION_NONE) {

    // The session is remembered with a small cookie in the browser. These two rules make it safer:
    //  httponly = JavaScript on the page cannot read the cookie (protects against stolen sessions)
    //  samesite = the cookie is not sent when another website tries to trick the browser
    session_set_cookie_params(array(
        "httponly" => true,
        "samesite" => "Lax"
    ));

    session_start();
}
