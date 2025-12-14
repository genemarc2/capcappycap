<?php
$host = 'localhost';
$dbname = 'the_brew_cafe';
$username = 'root'; // change if needed
$password = '';     // change if you have a DB password

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>