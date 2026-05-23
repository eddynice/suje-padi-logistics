<?php
$host = "localhost";
$db_name = "f0_42001578_sujepadi";
// $db_name = "dispatch";
$username = "if0_42001578"; 
$password = "W1ooDvljvWxlHjo"; 


try {
    $conn = new PDO("mysql:host=" . $host . ";dbname=" . $db_name, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>