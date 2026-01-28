<?php

include_once 'app.php';

// Support environment variables for deployment
$host = getenv('DB_HOST') ?: "localhost";
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS') ?: "";
$db = getenv('DB_NAME') ?: "school_system";
$port = getenv('DB_PORT') ?: 3306;

$conn = mysqli_connect($host, $user, $pass, $db, $port);

if(!$conn){
    die("Database connection failed. Please check your configuration.");
}

?>