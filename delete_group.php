<?php
include('databases.php');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get group ID from URL
$group_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$current_user_id = $_SESSION['user_id'];

// Verify that the group exists and belongs to the current user
$check_stmt = $conn->prepare("SELECT creator_id FROM study_groups WHERE id = ?");
$check_stmt->bind_param("i", $group_id);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows == 0) {
    die("Group not found. <a href='my_groups.php'>Go back</a>");
}

$group = $result->fetch_assoc();

// Check if current user is the creator
if ($group['creator_id'] != $current_user_id) {
    die("You don't have permission to delete this group. <a href='my_groups.php'>Go back</a>");
}

$check_stmt->close();

// Delete group members first (foreign key constraint)
$delete_members = $conn->prepare("DELETE FROM group_members WHERE group_id = ?");
$delete_members->bind_param("i", $group_id);
$delete_members->execute();
$delete_members->close();

// Delete the group
$delete_group = $conn->prepare("DELETE FROM study_groups WHERE id = ?");
$delete_group->bind_param("i", $group_id);

if ($delete_group->execute()) {
    $delete_group->close();
    $conn->close();
    
    // Redirect with success message
    header("Location: my_groups.php?deleted=success");
    exit();
} else {
    echo "Error deleting group: " . $conn->error;
    echo "<br><a href='my_groups.php'>Go back</a>";
}

$delete_group->close();
$conn->close();
?>