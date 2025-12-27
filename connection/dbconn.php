<?php 

$server = 'localhost';
$username = 'u619216262_Jvt_agri2026';
$password = 'Jvt_agri2026';
$database = 'u619216262_Jvt_agri2026';

$conn = mysqli_connect($server, $username, $password, $database);

if (!$conn) {
    die ("Connection failed: " . mysqli_connect_error());
}


?>