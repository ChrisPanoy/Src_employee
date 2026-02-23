<?php

date_default_timezone_set('Asia/Manila');

$host   = "localhost";
$dbname = "rfid_attendancesystem"; 
$user   = "root"; 
$pass   = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
   
    $pdo->exec("SET time_zone = '+08:00'");
    
} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}
?>
