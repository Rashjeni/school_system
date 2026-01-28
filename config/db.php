<?php

include_once 'app.php';

// Support environment variables for deployment (handles Railway and general envs)
$host = getenv('MYSQLHOST') ?: getenv('DB_HOST') ?: "localhost";
$user = getenv('MYSQLUSER') ?: getenv('DB_USER') ?: "root";
$pass = getenv('MYSQLPASSWORD') ?: getenv('MYSQL_PASSWORD') ?: getenv('DB_PASS') ?: "";
$db = getenv('MYSQLDATABASE') ?: getenv('DB_NAME') ?: "school_system";
$port = getenv('MYSQLPORT') ?: getenv('DB_PORT') ?: 3306;

$conn = mysqli_connect($host, $user, $pass, $db, $port);

if(!$conn){
    die("Database connection failed. Please check your configuration.");
}

?>