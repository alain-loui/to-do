<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tasks";

$conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}