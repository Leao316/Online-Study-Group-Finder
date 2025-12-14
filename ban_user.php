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

// Get parameters
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$days = isset($_GET['days']) ? intval($_GET['days']) : 7;

if ($user_id == 0) {
    die("Invalid user ID.");
}

// Don't allow banning admin
if ($user_id == $current_user_id) {
    die("You cannot ban yourself!");
}

// Calculate ban_until date
$ban_until = null;
if ($days > 0) {
    $ban_until = date('Y-m-d H:i:s', strtotime("+$days days"));
}

// Update user to banned status
$ban_stmt = $conn->prepare("UPDATE users SET is_banned = 1, ban_until = ?, ban_reason = ? WHERE id = ?");
$ban_reason = "Banned by admin for $days day(s)";
$ban_stmt->bind_param("ssi", $ban_until, $ban_reason, $user_id);

if ($ban_stmt->execute()) {
    // Log ban in history
    $history_stmt = $conn->prepare("INSERT INTO ban_history (user_id, banned_by, ban_reason, ban_duration_days) VALUES (?, ?, ?, ?)");
    $history_stmt->bind_param("iisi", $user_id, $current_user_id, $ban_reason, $days);
    $history_stmt->execute();
    $history_stmt->close();
    
    $ban_stmt->close();
    $conn->close();
    
    header("Location: reports.php?banned=success");
    exit();
} else {
    echo "Error: " . $ban_stmt->error;
}

$ban_stmt->close();
$conn->close();
?>