<?php
/*
   db.php  (goes in the includes folder)

   Connects PHP to the database. Every page that needs the database includes this file
   and then uses the variable $conn.

   These are the XAMPP settings for your own computer.
   When you move the game online (Aiven), you will replace the five settings
   below with the details from the Aiven console, the same way as for the lunch website.
*/

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "birthdayquiz";
$db_port = 3306;

// Connect. If this fails, PHP stops the page and shows an error message.
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name, $db_port);

// Use a character set that handles all letters, symbols and emoji properly
mysqli_set_charset($conn, "utf8mb4");
