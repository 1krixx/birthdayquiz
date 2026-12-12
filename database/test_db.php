<?php
/*
   test_db.php  (TEMPORARY. Delete it when it works.)
   Checks that PHP can reach the birthdayquiz database and that the three tables exist.
*/
include "includes/db.php";

echo "Connected to database: " . $db_name . "<br>";

foreach (array("admins", "rooms", "players") as $table) {
    $result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM " . $table);
    $row = mysqli_fetch_assoc($result);
    echo "Table " . $table . ": " . $row["total"] . " rows<br>";
}
