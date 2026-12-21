<?php
/*
   db.php  (goes in the includes folder)  -  ONLINE version (Aiven)

   Connects PHP to the database. Every page that needs the database includes this file
   and then uses the variable $conn.

   HOW IT CHOOSES THE DATABASE
     1. If the website's host (Render) has settings called DB_HOST, DB_USER, DB_PASS, DB_NAME
        and DB_PORT, those are used. (This is the safest: the password is not in your files.)
     2. Otherwise it uses the five values below. Paste your Aiven details here.
        Never type your real password into a message or a screenshot.
*/

// ---- PASTE YOUR AIVEN DETAILS HERE (from the Aiven console -> your service -> Overview) ----
$db_host = "mysql-9624703-philongeorge123.c.aivencloud.com";          // for example  mysql-xxxx-yyyy.aivencloud.com
$db_user = "avnadmin";
$db_pass = "AVNS_2Fx2w-akntF8BtBE4TT";
$db_name = "birthdayquiz";
$db_port = 26859;                                 // the PORT number from Aiven (not 3306)
// ---------------------------------------------------------------------------------------------

// Settings from Render (if they exist) win over the values above
if (getenv("DB_HOST") !== false) { $db_host = getenv("DB_HOST"); }
if (getenv("DB_USER") !== false) { $db_user = getenv("DB_USER"); }
if (getenv("DB_PASS") !== false) { $db_pass = getenv("DB_PASS"); }
if (getenv("DB_NAME") !== false) { $db_name = getenv("DB_NAME"); }
if (getenv("DB_PORT") !== false) { $db_port = (int)getenv("DB_PORT"); }

// Aiven only accepts a SECURE (SSL) connection, so we connect in two steps:
// 1) mysqli_init() prepares the connection  2) mysqli_real_connect() opens it with SSL on.
$conn = mysqli_init();
mysqli_real_connect($conn, $db_host, $db_user, $db_pass, $db_name, (int)$db_port, null, MYSQLI_CLIENT_SSL);

// Use a character set that handles all letters, symbols and emoji properly
mysqli_set_charset($conn, "utf8mb4");
