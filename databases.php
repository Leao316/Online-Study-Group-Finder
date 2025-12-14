<?php
// InfinityFree Database Configuration
$host = "sql200.infinityfree.com";  // Replace with YOUR MySQL hostname
$user = "if0_40678417";              // Your database username
$pass = "Z0SrcpLvMqB3b";    // The password shown when you created the database
$db = "if0_40678417_grouphub";      // Your database name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>