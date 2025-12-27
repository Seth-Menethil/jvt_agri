<?php 

$server = 'localhost';
$username = 'root';
$password = '';
$database = 'jv_agri';

$conn = mysqli_connect($server, $username, $password, $database);

if (!$conn) {
    die ("Connection failed: " . mysqli_connect_error());
}


?>