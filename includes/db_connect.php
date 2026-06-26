<?php
/**
 * Database Connection
 * Workforce Management Solution
 *
 * Default XAMPP MySQL has username "root" and an EMPTY password.
 * If you changed your MySQL credentials, update the values below.
 */

$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "workforce_management";

$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error() .
        "<br><br>Make sure XAMPP's Apache and MySQL are running, " .
        "and that you imported database.sql in phpMyAdmin.");
}

mysqli_set_charset($conn, "utf8mb4");
?>
