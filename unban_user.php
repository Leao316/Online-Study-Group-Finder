<?php
include('databases.php');
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];

// Check if user is admin
$admin_check = $conn->prepare("SELECT username FROM users WHERE id = ?");
$admin_check->bind_param("i", $current_user_id);
$admin_check->execute();
$admin_result = $admin_check->get_result();

if ($admin_result->num_rows == 0) {
    die("Access denied.");
}

$user_data = $admin_result->fetch_assoc();
if ($user_data['username'] !== 'admin316') {
    die("Access denied. Admin only.");
}
$admin_check->close();

// Get user ID parameter
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($user_id == 0) {
    die("Invalid user ID.");
}

// Don't allow unbanning yourself (shouldn't happen, but just in case)
if ($user_id == $current_user_id) {
    die("Invalid operation!");
}

// Update user to unbanned status
$unban_stmt = $conn->prepare("UPDATE users SET is_banned = 0, ban_until = NULL, ban_reason = NULL WHERE id = ?");
$unban_stmt->bind_param("i", $user_id);

if ($unban_stmt->execute()) {
    // Log unban in history
    $history_stmt = $conn->prepare("INSERT INTO ban_history (user_id, banned_by, ban_reason, ban_duration_days) VALUES (?, ?, ?, ?)");
    $unban_reason = "Unbanned by admin";
    $zero_days = 0;
    $history_stmt->bind_param("iisi", $user_id, $current_user_id, $unban_reason, $zero_days);
    $history_stmt->execute();
    $history_stmt->close();
    
    $unban_stmt->close();
    $conn->close();
    
    header("Location: reports.php?unbanned=success");
    exit();
} else {
    echo "Error: " . $unban_stmt->error;
}

$unban_stmt->close();
$conn->close();
?>