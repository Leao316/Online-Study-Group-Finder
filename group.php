<?php
session_start();
include "databases.php";

if (!isset($_SESSION["user_id"])) {
    die("Login required. <a href='login.php'>Login</a>");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST["name"];
    $subject = $_POST["subject"];
    $schedule = $_POST["schedule"];
    $created_by = $_SESSION["user_id"];

    $sql = "INSERT INTO groups (name, subject, schedule, created_by) 
            VALUES ('$name', '$subject', '$schedule', '$created_by')";
    if ($conn->query($sql)) {
        echo "Group created! <a href='groups.php'>See Groups</a>";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>

<form method="POST">
    <input type="text" name="name" placeholder="Group Name" required><br>
    <input type="text" name="subject" placeholder="Subject" required><br>
    <input type="datetime-local" name="schedule" required><br>
    <button type="submit">Create Group</button>
</form>
