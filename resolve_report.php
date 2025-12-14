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

// Get report ID
$report_id = isset($_GET['report_id']) ? intval($_GET['report_id']) : 0;

if ($report_id == 0) {
    die("Invalid report ID.");
}

// Update report to resolved
$resolve_stmt = $conn->prepare("UPDATE user_reports SET status = 'resolved', resolved_at = NOW(), resolved_by = ? WHERE id = ?");
$resolve_stmt->bind_param("ii", $current_user_id, $report_id);

if ($resolve_stmt->execute()) {
    $resolve_stmt->close();
    $conn->close();
    
    header("Location: reports.php?resolved=success");
    exit();
} else {
    echo "Error: " . $resolve_stmt->error;
}

$resolve_stmt->close();
$conn->close();
?>