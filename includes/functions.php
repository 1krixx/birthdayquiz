<?php
/*
   functions.php  (goes in the includes folder)

   Small helper functions that several pages share.

   A FUNCTION is a named set of instructions. You write it once, then "call" it by name
   whenever you need it. It can receive values (inside the brackets) and give one back
   with return.
*/

/*
   make_room_code($conn)

   Makes a new 6-character room code that no other room is using, and gives it back.
   Gives back "" (nothing) if it could not find a free code, which is very unlikely.
*/
function make_room_code($conn) {

    // The letters and numbers a code may use. I left out 0, O, 1, I and L,
    // because they look alike and are easy to mix up when typing a code from a screen.
    $characters = "ABCDEFGHJKMNPQRSTUVWXYZ23456789";
    $last_position = strlen($characters) - 1;      // the last position in the text

    // Try up to 20 times to find a code that is not already taken
    for ($try = 0; $try < 20; $try++) {

        // Build a code one character at a time
        $code = "";
        for ($i = 0; $i < 6; $i++) {
            // random_int(0, $last_position) picks a secure random position.
            // $characters[5] means "the character at position 5" of the text.
            $code = $code . $characters[random_int(0, $last_position)];
        }

        // Is any room already using this code?
        $check = mysqli_prepare($conn, "SELECT RoomID FROM rooms WHERE RoomCode = ?");
        mysqli_stmt_bind_param($check, "s", $code);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) == 0) {
            return $code;       // not used by anyone: hand it back and stop
        }
    }

    return "";                  // could not find a free code
}
