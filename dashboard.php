<?php
include('databases.php');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];

// Check if user is admin
$is_admin = false;
$admin_check = $conn->prepare("SELECT username FROM users WHERE id = ?");
$admin_check->bind_param("i", $current_user_id);
$admin_check->execute();
$admin_result = $admin_check->get_result();
if ($admin_result->num_rows > 0) {
    $user_data = $admin_result->fetch_assoc();
    $is_admin = ($user_data['username'] === 'admin316');
}
$admin_check->close();

// Fetch KPI Data
// 1. Total groups created by user
$total_groups_query = $conn->prepare("SELECT COUNT(*) as count FROM study_groups WHERE creator_id = ?");
$total_groups_query->bind_param("i", $current_user_id);
$total_groups_query->execute();
$total_groups = $total_groups_query->get_result()->fetch_assoc()['count'];
$total_groups_query->close();

// 2. Total registered users (ALL users in database)
$total_users_query = $conn->query("SELECT COUNT(*) as count FROM users");
$total_users = $total_users_query->fetch_assoc()['count'];
$total_users_query->close();

// 3. Most popular group
$popular_group_query = $conn->prepare("
    SELECT sg.group_name, COUNT(gm.user_id) as member_count 
    FROM study_groups sg 
    LEFT JOIN group_members gm ON sg.id = gm.group_id 
    WHERE sg.creator_id = ? 
    GROUP BY sg.id 
    ORDER BY member_count DESC 
    LIMIT 1
");
$popular_group_query->bind_param("i", $current_user_id);
$popular_group_query->execute();
$popular_result = $popular_group_query->get_result();
$popular_group = $popular_result->num_rows > 0 ? $popular_result->fetch_assoc() : ['group_name' => 'None', 'member_count' => 0];
$popular_group_query->close();

// 4. Online users
$online_users_count = 0;
$online_users_list = [];

$online_users_query = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_verified = 1");
$online_users_count = $online_users_query->fetch_assoc()['count'];
$online_users_query->close();

// Get list of recent verified users
$recent_users_query = $conn->query("
    SELECT id, username, email, created_at 
    FROM users 
    WHERE is_verified = 1 
    ORDER BY created_at DESC 
    LIMIT 10
");
while ($user = $recent_users_query->fetch_assoc()) {
    // Get groups created by this user
    $user_groups_query = $conn->prepare("
        SELECT sg.id, sg.group_name, sg.subject, COUNT(gm.user_id) as member_count
        FROM study_groups sg
        LEFT JOIN group_members gm ON sg.id = gm.group_id
        WHERE sg.creator_id = ?
        GROUP BY sg.id
        ORDER BY sg.created_at DESC
    ");
    $user_groups_query->bind_param("i", $user['id']);
    $user_groups_query->execute();
    $user_groups_result = $user_groups_query->get_result();
    
    $user['groups'] = [];
    while ($group = $user_groups_result->fetch_assoc()) {
        $user['groups'][] = $group;
    }
    $user_groups_query->close();
    
    $online_users_list[] = $user;
}
$recent_users_query->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard | GroupHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Inter', sans-serif;
      <?php if ($is_admin): ?>
      background: #f3f4f6;
      <?php else: ?>
      background: linear-gradient(135deg, #6d28d9, #06b6d4);
      <?php endif; ?>
      min-height: 100vh;
      padding: 20px;
    }

    .navbar {
      <?php if ($is_admin): ?>
      background: white;
      <?php else: ?>
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      <?php endif; ?>
      padding: 20px 40px;
      border-radius: 15px;
      margin-bottom: 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 <?php echo $is_admin ? '2' : '4'; ?>px <?php echo $is_admin ? '10' : '15'; ?>px rgba(0,0,0,0.1);
    }

    .navbar .logo {
      font-size: 24px;
      font-weight: 700;
      background: linear-gradient(90deg, #6d28d9, #06b6d4);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    .nav-links {
      display: flex;
      gap: 20px;
    }

    .nav-links a {
      text-decoration: none;
      color: #374151;
      font-weight: 600;
      font-size: 14px;
      transition: <?php echo $is_admin ? 'all 0.2s' : 'color 0.2s'; ?>;
      <?php if ($is_admin): ?>
      padding: 8px 16px;
      border-radius: 8px;
      <?php endif; ?>
    }

    <?php if ($is_admin): ?>
    .nav-links a:hover {
      background: #f3f4f6;
    }

    .nav-links a.active {
      background: linear-gradient(90deg, #6d28d9, #06b6d4);
      color: white;
    }
    <?php else: ?>
    .nav-links a:hover, .nav-links a.active {
      color: #6d28d9;
    }
    <?php endif; ?>

    .container {
      max-width: 1400px;
      margin: 0 auto;
    }

    .page-header {
      <?php if ($is_admin): ?>
      color: #0f1724;
      <?php else: ?>
      color: white;
      <?php endif; ?>
      margin-bottom: 30px;
    }

    .page-header h1 {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 10px;
    }

    .page-header p {
      font-size: 1.1rem;
      <?php if ($is_admin): ?>
      color: #6b7280;
      <?php else: ?>
      opacity: 0.9;
      <?php endif; ?>
    }

    /* KPI Cards Grid */
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .kpi-card {
      background: white;
      padding: 25px;
      border-radius: 16px;
      box-shadow: 0 4px 15px rgba(0,0,0,<?php echo $is_admin ? '0.05' : '0.1'; ?>);
      transition: transform 0.2s;
      <?php if ($is_admin): ?>
      border-left: 4px solid;
      <?php endif; ?>
    }

    <?php if ($is_admin): ?>
    .kpi-card:nth-child(1) { border-color: #6d28d9; }
    .kpi-card:nth-child(2) { border-color: #06b6d4; }
    .kpi-card:nth-child(3) { border-color: #10b981; }
    .kpi-card:nth-child(4) { border-color: #f59e0b; }
    <?php endif; ?>

    .kpi-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 25px rgba(0,0,0,<?php echo $is_admin ? '0.1' : '0.15'; ?>);
    }

    .kpi-icon {
      font-size: 2.5rem;
      margin-bottom: 15px;
    }

    .kpi-value {
      font-size: 2.5rem;
      font-weight: 700;
      <?php if ($is_admin): ?>
      color: #0f1724;
      <?php else: ?>
      color: #6d28d9;
      <?php endif; ?>
      margin-bottom: 5px;
    }

    .kpi-label {
      font-size: 0.9rem;
      color: #6b7280;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    /* Content Grid */
    .content-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 20px;
    }

    .content-card {
      background: white;
      padding: 25px;
      border-radius: 16px;
      box-shadow: 0 4px 15px rgba(0,0,0,<?php echo $is_admin ? '0.05' : '0.1'; ?>);
    }

    .content-card h3 {
      font-size: 1.3rem;
      font-weight: 700;
      margin-bottom: 20px;
      color: #0f1724;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .user-list {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }

    .user-item {
      display: flex;
      align-items: center;
      gap: 15px;
      padding: 12px;
      background: #f9fafb;
      border-radius: 10px;
      transition: all 0.2s;
      cursor: pointer;
    }

    .user-item:hover {
      background: #f3f4f6;
      transform: translateX(5px);
    }

    .user-item.expanded {
      background: #e0e7ff;
      border-left: 4px solid #6d28d9;
    }

    .user-groups {
      margin-top: 10px;
      padding: 15px;
      background: white;
      border-radius: 8px;
      border: 2px solid #6d28d9;
      display: none;
    }

    .user-groups.show {
      display: block;
      animation: slideDown 0.3s ease-out;
    }

    @keyframes slideDown {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .user-groups h4 {
      font-size: 0.95rem;
      color: #6d28d9;
      margin-bottom: 10px;
      font-weight: 700;
    }

    .group-item {
      padding: 10px;
      background: #f9fafb;
      border-radius: 6px;
      margin-bottom: 8px;
      border-left: 3px solid #06b6d4;
    }

    .group-item:last-child {
      margin-bottom: 0;
    }

    .group-name {
      font-weight: 600;
      color: #0f1724;
      font-size: 0.9rem;
      margin-bottom: 3px;
    }

    .group-subject {
      font-size: 0.8rem;
      color: #6b7280;
    }

    .group-members {
      font-size: 0.75rem;
      color: #9ca3af;
      margin-top: 3px;
    }

    .no-groups {
      font-size: 0.85rem;
      color: #9ca3af;
      font-style: italic;
      padding: 8px;
    }

    .user-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: linear-gradient(135deg, #6d28d9, #06b6d4);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 700;
      flex-shrink: 0;
      position: relative;
    }

    .online-indicator {
      width: 12px;
      height: 12px;
      background: #10b981;
      border-radius: 50%;
      position: absolute;
      bottom: -2px;
      right: -2px;
      border: 2px solid white;
      animation: pulse 2s infinite;
    }

    @keyframes pulse {
      0%, 100% {
        opacity: 1;
      }
      50% {
        opacity: 0.5;
      }
    }

    .user-info {
      flex: 1;
    }

    .user-name {
      font-weight: 600;
      color: #0f1724;
      margin-bottom: 3px;
    }

    .user-email {
      font-size: 0.85rem;
      color: #6b7280;
    }

    .user-time {
      font-size: 0.8rem;
      color: #9ca3af;
    }

    .empty-state {
      text-align: center;
      padding: 40px 20px;
      color: #9ca3af;
    }

    .empty-state-icon {
      font-size: 3rem;
      margin-bottom: 10px;
      opacity: 0.5;
    }

    .action-buttons {
      display: flex;
      gap: 10px;
      margin-top: 20px;
    }

    .btn {
      padding: 12px 24px;
      border: none;
      border-radius: 10px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.2s;
    }

    .btn-primary {
      background: linear-gradient(90deg, #6d28d9, #06b6d4);
      color: white;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(109,40,217,0.25);
    }

    .btn-secondary {
      background: #e5e7eb;
      color: #374151;
    }

    .btn-secondary:hover {
      background: #d1d5db;
    }

    @media (max-width: 768px) {
      .page-header h1 {
        font-size: 1.8rem;
      }

      .navbar {
        flex-direction: column;
        gap: 15px;
      }

      .nav-links {
        flex-wrap: wrap;
        justify-content: center;
      }
    }
  </style>
</head>
<body>

  <nav class="navbar">
    <div class="logo">GROUPHUB</div>
    <div class="nav-links">
      <a href="webpage.php">Home</a>
      <a href="dashboard.php" class="active">Dashboard</a>
      <?php if (!$is_admin): ?>
      <a href="my_groups.php">My Groups</a>
      <?php endif; ?>
      <a href="reports.php">Reports</a>
      <a href="logout.php">Logout</a>
    </div>
  </nav>

  <div class="container">
    <div class="page-header">
      <h1>📊 Dashboard</h1>
      <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>! Here's your activity overview.</p>
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid">
      <div class="kpi-card">
        <div class="kpi-icon">📚</div>
        <div class="kpi-value"><?php echo $total_groups; ?></div>
        <div class="kpi-label">Groups Created</div>
      </div>

      <div class="kpi-card">
        <div class="kpi-icon">👥</div>
        <div class="kpi-value"><?php echo $total_users; ?></div>
        <div class="kpi-label">Total Users</div>
      </div>

      <div class="kpi-card">
        <div class="kpi-icon">🟢</div>
        <div class="kpi-value"><?php echo $online_users_count; ?></div>
        <div class="kpi-label">Online Users</div>
      </div>

      <div class="kpi-card">
        <div class="kpi-icon">⭐</div>
        <div class="kpi-value"><?php echo $popular_group['member_count']; ?></div>
        <div class="kpi-label">Most Popular Group</div>
        <div style="margin-top: 10px; font-size: 0.85rem; color: #6b7280;">
          <?php echo htmlspecialchars($popular_group['group_name']); ?>
        </div>
      </div>
    </div>

    <!-- Content Grid -->
    <div class="content-grid">
      <!-- Online Users -->
      <div class="content-card">
        <h3>🟢 Online Users</h3>
        
        <?php if (count($online_users_list) > 0): ?>
          <div class="user-list">
            <?php foreach ($online_users_list as $user): ?>
              <div>
                <div class="user-item" onclick="toggleUserGroups(<?php echo $user['id']; ?>)">
                  <div class="user-avatar">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                    <div class="online-indicator"></div>
                  </div>
                  <div class="user-info">
                    <div class="user-name">
                      <?php echo htmlspecialchars($user['username']); ?>
                      <?php if (count($user['groups']) > 0): ?>
                        <span style="font-size: 0.75rem; color: #6d28d9; margin-left: 8px;">
                          (<?php echo count($user['groups']); ?> group<?php echo count($user['groups']) != 1 ? 's' : ''; ?>)
                        </span>
                      <?php endif; ?>
                    </div>
                    <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                  </div>
                  <div class="user-time">
                    Joined <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                  </div>
                </div>
                
                <!-- User's Groups -->
                <div class="user-groups" id="groups-<?php echo $user['id']; ?>">
                  <?php if (count($user['groups']) > 0): ?>
                    <h4>📚 Groups Created:</h4>
                    <?php foreach ($user['groups'] as $group): ?>
                      <div class="group-item">
                        <div class="group-name"><?php echo htmlspecialchars($group['group_name']); ?></div>
                        <div class="group-subject">📖 <?php echo htmlspecialchars($group['subject']); ?></div>
                        <div class="group-members">👥 <?php echo $group['member_count']; ?> member<?php echo $group['member_count'] != 1 ? 's' : ''; ?></div>
                      </div>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <div class="no-groups">This user hasn't created any groups yet.</div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <div class="empty-state-icon">👥</div>
            <p>No users online</p>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Action Buttons -->
    <div class="action-buttons">
      <a href="add_group.php" class="btn btn-primary">
        ➕ Create New Group
      </a>
      <a href="reports.php" class="btn btn-secondary">
        📊 View Full Reports
      </a>
    </div>
  </div>

  <script>
    function toggleUserGroups(userId) {
      const groupsDiv = document.getElementById('groups-' + userId);
      const userItem = groupsDiv.previousElementSibling;
      
      // Close all other open groups
      document.querySelectorAll('.user-groups').forEach(div => {
        if (div.id !== 'groups-' + userId) {
          div.classList.remove('show');
          div.previousElementSibling.classList.remove('expanded');
        }
      });
      
      // Toggle current group
      groupsDiv.classList.toggle('show');
      userItem.classList.toggle('expanded');
    }
  </script>

</body>
</html>

<?php
$conn->close();
?>