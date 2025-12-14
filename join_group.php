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

// Fetch group details
$stmt = $conn->prepare("SELECT * FROM study_groups WHERE id = ?");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Group not found. <a href='webpage.php'>Go back</a>");
}

$group = $result->fetch_assoc();
$stmt->close();

// Check if current user is the creator
$is_creator = ($group['creator_id'] == $_SESSION['user_id']);

// Get creator's name
$creator_name = 'Unknown';
if (isset($group['creator_id']) && !empty($group['creator_id'])) {
    $creator_stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
    $creator_stmt->bind_param("i", $group['creator_id']);
    $creator_stmt->execute();
    $creator_result = $creator_stmt->get_result();
    if ($creator_result->num_rows > 0) {
        $creator_name = $creator_result->fetch_assoc()['username'];
    }
    $creator_stmt->close();
}

// Handle join request (only for non-creators)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['join_group']) && !$is_creator) {
    $user_id = $_SESSION['user_id'];
    
    // Check if user already joined
    $check = $conn->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
    $check->bind_param("ii", $group_id, $user_id);
    $check->execute();
    $check_result = $check->get_result();
    
    if ($check_result->num_rows > 0) {
        $message = "You are already a member of this group!";
        $message_type = "warning";
    } else {
        // Insert member
        $insert = $conn->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
        $insert->bind_param("ii", $group_id, $user_id);
        
        if ($insert->execute()) {
            $message = "Successfully joined the group!";
            $message_type = "success";
        } else {
            $message = "Error joining group. Please try again.";
            $message_type = "error";
        }
        $insert->close();
    }
    $check->close();
}

// Get member count
$member_count_query = $conn->prepare("SELECT COUNT(*) as count FROM group_members WHERE group_id = ?");
$member_count_query->bind_param("i", $group_id);
$member_count_query->execute();
$member_result = $member_count_query->get_result();
$member_count = $member_result->fetch_assoc()['count'];
$member_count_query->close();

// Check if current user is a member
$is_member = false;
if (isset($_SESSION['user_id'])) {
    $member_check = $conn->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
    $member_check->bind_param("ii", $group_id, $_SESSION['user_id']);
    $member_check->execute();
    $is_member = $member_check->get_result()->num_rows > 0;
    $member_check->close();
}

// Get members list
$members_query = $conn->prepare("
    SELECT u.username, u.email, gm.joined_at 
    FROM group_members gm 
    JOIN users u ON gm.user_id = u.id 
    WHERE gm.group_id = ? 
    ORDER BY gm.joined_at DESC
");
$members_query->bind_param("i", $group_id);
$members_query->execute();
$members_result = $members_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($group['group_name']); ?> | GroupHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Inter', sans-serif;
      background: linear-gradient(135deg, #6d28d9, #06b6d4);
      min-height: 100vh;
      padding: 20px;
      color: #0f1724;
    }

    .container {
      max-width: 1000px;
      margin: 0 auto;
    }

    .back-link {
      display: inline-block;
      color: white;
      text-decoration: none;
      font-weight: 600;
      font-size: 0.9rem;
      margin-bottom: 1.5rem;
      transition: all 0.2s;
      padding: 10px 20px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 8px;
      backdrop-filter: blur(10px);
    }

    .back-link:hover {
      background: rgba(255, 255, 255, 0.3);
      transform: translateX(-5px);
    }

    .group-card {
      background: white;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 20px 60px rgba(0,0,0,0.2);
      margin-bottom: 30px;
    }

    .group-header {
      background: linear-gradient(135deg, #6d28d9, #06b6d4);
      padding: 60px 40px;
      color: white;
      text-align: center;
      position: relative;
    }

    .creator-badge {
      position: absolute;
      top: 20px;
      right: 20px;
      background: rgba(255, 255, 255, 0.2);
      padding: 8px 16px;
      border-radius: 20px;
      font-size: 0.85rem;
      font-weight: 600;
      backdrop-filter: blur(10px);
    }

    .group-icon {
      width: 100px;
      height: 100px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 48px;
      font-weight: 700;
      margin: 0 auto 20px;
      backdrop-filter: blur(10px);
    }

    .group-name {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 10px;
    }

    .group-subject {
      font-size: 1.2rem;
      opacity: 0.95;
      margin-bottom: 20px;
    }

    .group-stats {
      display: flex;
      justify-content: center;
      gap: 40px;
      margin-top: 30px;
    }

    .stat {
      text-align: center;
    }

    .stat-number {
      font-size: 2rem;
      font-weight: 700;
    }

    .stat-label {
      font-size: 0.9rem;
      opacity: 0.9;
    }

    .group-body {
      padding: 40px;
    }

    .section {
      margin-bottom: 40px;
    }

    .section-title {
      font-size: 1.5rem;
      font-weight: 700;
      margin-bottom: 20px;
      color: #0f1724;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .info-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .info-item {
      background: #f9fafb;
      padding: 20px;
      border-radius: 12px;
      border-left: 4px solid #6d28d9;
    }

    .info-label {
      font-size: 0.85rem;
      color: #6b7280;
      margin-bottom: 5px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .info-value {
      font-size: 1.1rem;
      color: #0f1724;
      font-weight: 600;
    }

    .description {
      background: #f9fafb;
      padding: 25px;
      border-radius: 12px;
      line-height: 1.8;
      color: #374151;
    }

    .action-buttons {
      display: flex;
      gap: 15px;
      margin-top: 30px;
      flex-wrap: wrap;
    }

    .btn {
      padding: 15px 35px;
      border: none;
      border-radius: 12px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 10px;
    }

    .btn-primary {
      background: linear-gradient(90deg, #6d28d9, #06b6d4);
      color: white;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(109, 40, 217, 0.3);
    }

    .btn-success {
      background: #10b981;
      color: white;
    }

    .btn-secondary {
      background: #e5e7eb;
      color: #374151;
    }

    .btn-secondary:hover {
      background: #d1d5db;
    }

    .btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .members-list {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }

    .member-item {
      background: #f9fafb;
      padding: 20px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      gap: 15px;
      transition: all 0.2s;
    }

    .member-item:hover {
      background: #f3f4f6;
      transform: translateX(5px);
    }

    .member-avatar {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      background: linear-gradient(135deg, #6d28d9, #06b6d4);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 700;
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .member-info {
      flex: 1;
    }

    .member-name {
      font-weight: 600;
      color: #0f1724;
      margin-bottom: 3px;
    }

    .member-email {
      font-size: 0.85rem;
      color: #6b7280;
    }

    .member-date {
      font-size: 0.85rem;
      color: #9ca3af;
    }

    .message {
      padding: 15px 20px;
      border-radius: 10px;
      margin-bottom: 20px;
      font-weight: 500;
    }

    .message.success {
      background: #d1fae5;
      color: #065f46;
      border-left: 4px solid #10b981;
    }

    .message.warning {
      background: #fef3c7;
      color: #92400e;
      border-left: 4px solid #f59e0b;
    }

    .message.error {
      background: #fee2e2;
      color: #991b1b;
      border-left: 4px solid #ef4444;
    }

    .empty-state {
      text-align: center;
      padding: 60px 20px;
      color: #6b7280;
    }

    .empty-state-icon {
      font-size: 4rem;
      margin-bottom: 20px;
      opacity: 0.5;
    }

    @media (max-width: 768px) {
      .group-header {
        padding: 40px 20px;
      }

      .group-name {
        font-size: 1.8rem;
      }

      .group-body {
        padding: 20px;
      }

      .action-buttons {
        flex-direction: column;
      }

      .btn {
        width: 100%;
        justify-content: center;
      }
    }
  </style>
</head>
<body>

  <div class="container">
    <a href="<?php echo $is_creator ? 'my_groups.php' : 'webpage.php'; ?>" class="back-link">← Back to <?php echo $is_creator ? 'My Groups' : 'All Groups'; ?></a>

    <div class="group-card">
      <div class="group-header">
        <?php if ($is_creator): ?>
          <div class="creator-badge">👑 Your Group</div>
        <?php endif; ?>
        <div class="group-icon">
          <?php echo strtoupper(substr($group['group_name'], 0, 1)); ?>
        </div>
        <h1 class="group-name"><?php echo htmlspecialchars($group['group_name']); ?></h1>
        <p class="group-subject">📚 <?php echo htmlspecialchars($group['subject']); ?></p>
        
        <div class="group-stats">
          <div class="stat">
            <div class="stat-number"><?php echo $member_count; ?></div>
            <div class="stat-label">Members</div>
          </div>
          <div class="stat">
            <div class="stat-number">⭐</div>
            <div class="stat-label">Active</div>
          </div>
        </div>
      </div>

      <div class="group-body">
        <?php if (isset($message)): ?>
          <div class="message <?php echo $message_type; ?>">
            <?php echo $message; ?>
          </div>
        <?php endif; ?>

        <div class="section">
          <h2 class="section-title">📋 Group Details</h2>
          
          <div class="info-grid">
            <div class="info-item">
              <div class="info-label">Schedule</div>
              <div class="info-value">
                🕐 <?php echo date('M d, Y - g:i A', strtotime($group['meeting_schedule'])); ?>
              </div>
            </div>
            
            <div class="info-item">
              <div class="info-label">Created By</div>
              <div class="info-value">
                👤 <?php echo htmlspecialchars($creator_name); ?>
                <?php if ($is_creator): ?>
                  (You)
                <?php endif; ?>
              </div>
            </div>
            
            <div class="info-item">
              <div class="info-label">Created On</div>
              <div class="info-value">
                📅 <?php echo date('M d, Y', strtotime($group['created_at'])); ?>
              </div>
            </div>
          </div>

          <?php if (!empty($group['description'])): ?>
            <h3 class="section-title" style="font-size: 1.2rem; margin-top: 30px;">📝 Description</h3>
            <div class="description">
              <?php echo nl2br(htmlspecialchars($group['description'])); ?>
            </div>
          <?php endif; ?>

          <div class="action-buttons">
            <?php if ($is_creator): ?>
              <!-- Creator sees only video call button -->
              <a href="group_call.php?id=<?php echo $group_id; ?>" class="btn btn-primary">
                🎥 Start Video Call
              </a>
              <a href="my_groups.php" class="btn btn-secondary">
                ← Back to My Groups
              </a>
            <?php elseif ($is_member): ?>
              <!-- Members see video call and already joined -->
              <a href="group_call.php?id=<?php echo $group_id; ?>" class="btn btn-primary">
                🎥 Join Video Call
              </a>
              <button class="btn btn-success" disabled>
                ✓ Already Joined
              </button>
            <?php else: ?>
              <!-- Non-members see join button -->
              <form method="POST" style="display: inline;">
                <button type="submit" name="join_group" class="btn btn-primary">
                  ✨ Join This Group
                </button>
              </form>
            <?php endif; ?>
            
            <a href="<?php echo $is_creator ? 'my_groups.php' : 'webpage.php'; ?>" class="btn btn-secondary">
              ← Back to Groups
            </a>
          </div>
        </div>

        <div class="section">
          <h2 class="section-title">👥 Members (<?php echo $member_count; ?>)</h2>
          
          <?php if ($members_result->num_rows > 0): ?>
            <div class="members-list">
              <?php while ($member = $members_result->fetch_assoc()): ?>
                <div class="member-item">
                  <div class="member-avatar">
                    <?php echo strtoupper(substr($member['username'], 0, 1)); ?>
                  </div>
                  <div class="member-info">
                    <div class="member-name">
                      <?php echo htmlspecialchars($member['username']); ?>
                      <?php if ($member['username'] == $creator_name): ?>
                        👑 Creator
                      <?php endif; ?>
                    </div>
                    <div class="member-email"><?php echo htmlspecialchars($member['email']); ?></div>
                  </div>
                  <div class="member-date">
                    Joined <?php echo date('M d, Y', strtotime($member['joined_at'])); ?>
                  </div>
                </div>
              <?php endwhile; ?>
            </div>
          <?php else: ?>
            <div class="empty-state">
              <div class="empty-state-icon">👥</div>
              <p>No members yet. Be the first to join!</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

</body>
</html>

<?php
$members_query->close();
$conn->close();
?>