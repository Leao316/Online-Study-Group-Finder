<?php
include('databases.php');
session_start();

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

// Get ALL groups (for admin) or user's groups (for regular users)
if ($is_admin) {
    $groups_report_query = $conn->query("
        SELECT 
            sg.id,
            sg.group_name,
            sg.subject,
            sg.meeting_schedule,
            sg.created_at,
            u.username as creator_name,
            COUNT(gm.user_id) as member_count
        FROM study_groups sg
        LEFT JOIN group_members gm ON sg.id = gm.group_id
        LEFT JOIN users u ON sg.creator_id = u.id
        GROUP BY sg.id
        ORDER BY sg.created_at DESC
    ");
} else {
    $groups_report_query = $conn->prepare("
        SELECT 
            sg.id,
            sg.group_name,
            sg.subject,
            sg.meeting_schedule,
            sg.created_at,
            COUNT(gm.user_id) as member_count
        FROM study_groups sg
        LEFT JOIN group_members gm ON sg.id = gm.group_id
        WHERE sg.creator_id = ?
        GROUP BY sg.id
        ORDER BY sg.created_at DESC
    ");
    $groups_report_query->bind_param("i", $current_user_id);
    $groups_report_query->execute();
    $groups_report_query = $groups_report_query->get_result();
}

// Get user reports (only for admin)
$user_reports = [];
if ($is_admin) {
    $reports_query = $conn->query("
        SELECT 
            ur.id,
            ur.report_reason,
            ur.report_details,
            ur.created_at,
            ur.status,
            reporter.username as reporter_name,
            reported.username as reported_user_name,
            reported.id as reported_user_id
        FROM user_reports ur
        JOIN users reporter ON ur.reporter_id = reporter.id
        JOIN users reported ON ur.reported_user_id = reported.id
        ORDER BY ur.created_at DESC
    ");
    
    while ($report = $reports_query->fetch_assoc()) {
        $user_reports[] = $report;
    }
}

// Get all users (for admin)
$all_users = [];
if ($is_admin) {
    $users_query = $conn->query("
        SELECT 
            u.id,
            u.username,
            u.email,
            u.created_at,
            u.is_banned,
            u.ban_until,
            COUNT(DISTINCT sg.id) as groups_created,
            COUNT(DISTINCT gm.group_id) as groups_joined
        FROM users u
        LEFT JOIN study_groups sg ON u.id = sg.creator_id
        LEFT JOIN group_members gm ON u.id = gm.user_id
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    
    while ($user = $users_query->fetch_assoc()) {
        $all_users[] = $user;
    }
}

// Statistics
$total_groups = 0;
$total_members = 0;
$total_users = 0;

if ($is_admin) {
    $total_groups = $conn->query("SELECT COUNT(*) as count FROM study_groups")->fetch_assoc()['count'];
    $total_members = $conn->query("SELECT COUNT(*) as count FROM group_members")->fetch_assoc()['count'];
    $total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
} else {
    $total_groups = $groups_report_query->num_rows;
    $members_report_query = $conn->prepare("
        SELECT COUNT(*) as count
        FROM group_members gm
        JOIN study_groups sg ON gm.group_id = sg.id
        WHERE sg.creator_id = ?
    ");
    $members_report_query->bind_param("i", $current_user_id);
    $members_report_query->execute();
    $total_members = $members_report_query->get_result()->fetch_assoc()['count'];
    $members_report_query->close();
}

$avg_members = $total_groups > 0 ? round($total_members / $total_groups, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports | GroupHub</title>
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
      background: linear-gradient(135deg, #667eea 0%, #764ba2 25%, #f093fb 50%, #4facfe 75%, #00f2fe 100%);
      background-size: 400% 400%;
      animation: gradientShift 15s ease infinite;
      <?php endif; ?>
      min-height: 100vh;
      padding: 20px;
    }

    <?php if (!$is_admin): ?>
    @keyframes gradientShift {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }
    <?php endif; ?>

    .navbar {
      <?php if ($is_admin): ?>
      background: white;
      <?php else: ?>
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255,255,255,0.3);
      <?php endif; ?>
      padding: 20px 40px;
      border-radius: <?php echo $is_admin ? '15' : '20'; ?>px;
      margin-bottom: 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 <?php echo $is_admin ? '2' : '8'; ?>px <?php echo $is_admin ? '10' : '32'; ?>px rgba(0,0,0,<?php echo $is_admin ? '0.1' : '0.15'; ?>);
    }

    .navbar .logo {
      font-size: 24px;
      font-weight: 700;
      background: linear-gradient(<?php echo $is_admin ? '90' : '135'; ?>deg, <?php echo $is_admin ? '#6d28d9, #06b6d4' : '#667eea, #764ba2, #f093fb'; ?>);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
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
      transition: all 0.<?php echo $is_admin ? '2' : '3'; ?>s;
      padding: 8px 16px;
      border-radius: 10px;
    }

    .nav-links a:hover {
      <?php if ($is_admin): ?>
      background: #f3f4f6;
      <?php else: ?>
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: white;
      transform: translateY(-2px);
      <?php endif; ?>
    }

    .nav-links a.active {
      background: linear-gradient(<?php echo $is_admin ? '90' : '135'; ?>deg, <?php echo $is_admin ? '#6d28d9, #06b6d4' : '#667eea, #764ba2'; ?>);
      color: white;
    }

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
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 20px;
    }

    .page-header h1 {
      font-size: 2.5rem;
      font-weight: 700;
      <?php if (!$is_admin): ?>
      text-shadow: 0 4px 15px rgba(0,0,0,0.2);
      <?php endif; ?>
    }

    .button-group {
      display: flex;
      gap: 10px;
    }

    .print-btn {
      <?php if ($is_admin): ?>
      background: white;
      color: #6d28d9;
      border: 2px solid #e5e7eb;
      <?php else: ?>
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      color: #667eea;
      border: 2px solid rgba(255,255,255,0.3);
      <?php endif; ?>
      padding: 12px 24px;
      border-radius: <?php echo $is_admin ? '10' : '12'; ?>px;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 8px;
      transition: all 0.<?php echo $is_admin ? '2' : '3'; ?>s;
      text-decoration: none;
      box-shadow: 0 <?php echo $is_admin ? '2' : '4'; ?>px <?php echo $is_admin ? '8' : '15'; ?>px rgba(0,0,0,<?php echo $is_admin ? '0.05' : '0.1'; ?>);
    }

    .print-btn:hover {
      transform: translateY(-<?php echo $is_admin ? '2' : '3'; ?>px);
      box-shadow: 0 <?php echo $is_admin ? '4' : '8'; ?>px <?php echo $is_admin ? '12' : '25'; ?>px rgba(<?php echo $is_admin ? '109,40,217' : '102,126,234'; ?>,<?php echo $is_admin ? '0.2' : '0.4'; ?>);
      background: linear-gradient(<?php echo $is_admin ? '90' : '135'; ?>deg, <?php echo $is_admin ? '#6d28d9, #06b6d4' : '#667eea, #764ba2'; ?>);
      color: white;
      border-color: transparent;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 25px;
      margin-bottom: 30px;
    }

    .stat-card {
      <?php if ($is_admin): ?>
      background: white;
      <?php else: ?>
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255,255,255,0.3);
      <?php endif; ?>
      padding: 30px;
      border-radius: <?php echo $is_admin ? '16' : '20'; ?>px;
      box-shadow: 0 <?php echo $is_admin ? '4' : '8'; ?>px <?php echo $is_admin ? '15' : '32'; ?>px rgba(0,0,0,<?php echo $is_admin ? '0.05' : '0.15'; ?>);
      text-align: center;
      transition: all 0.<?php echo $is_admin ? '2' : '3'; ?>s;
      <?php if ($is_admin): ?>
      border-left: 4px solid;
      <?php endif; ?>
    }

    <?php if ($is_admin): ?>
    .stat-card:nth-child(1) { border-color: #6d28d9; }
    .stat-card:nth-child(2) { border-color: #06b6d4; }
    .stat-card:nth-child(3) { border-color: #10b981; }
    .stat-card:nth-child(4) { border-color: #f59e0b; }
    <?php endif; ?>

    .stat-card:hover {
      transform: translateY(-<?php echo $is_admin ? '5' : '8'; ?>px) <?php echo $is_admin ? '' : 'scale(1.02)'; ?>;
      box-shadow: 0 <?php echo $is_admin ? '8' : '12'; ?>px <?php echo $is_admin ? '25' : '40'; ?>px rgba(<?php echo $is_admin ? '0,0,0' : '102,126,234'; ?>,<?php echo $is_admin ? '0.1' : '0.3'; ?>);
    }

    .stat-icon {
      font-size: 3rem;
      margin-bottom: 15px;
    }

    .stat-value {
      font-size: 3rem;
      font-weight: 700;
      <?php if ($is_admin): ?>
      color: #0f1724;
      <?php else: ?>
      background: linear-gradient(135deg, #667eea, #764ba2, #f093fb);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      <?php endif; ?>
      margin-bottom: 10px;
    }

    .stat-label {
      font-size: 0.9rem;
      color: #6b7280;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    .report-card {
      <?php if ($is_admin): ?>
      background: white;
      <?php else: ?>
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255,255,255,0.3);
      <?php endif; ?>
      padding: 35px;
      border-radius: <?php echo $is_admin ? '16' : '20'; ?>px;
      box-shadow: 0 <?php echo $is_admin ? '4' : '8'; ?>px <?php echo $is_admin ? '15' : '32'; ?>px rgba(0,0,0,<?php echo $is_admin ? '0.05' : '0.15'; ?>);
      margin-bottom: 25px;
      transition: all 0.<?php echo $is_admin ? '2' : '3'; ?>s;
    }

    .report-card:hover {
      transform: translateY(-<?php echo $is_admin ? '2' : '5'; ?>px);
      box-shadow: 0 <?php echo $is_admin ? '6' : '12'; ?>px <?php echo $is_admin ? '20' : '40'; ?>px rgba(<?php echo $is_admin ? '0,0,0' : '102,126,234'; ?>,<?php echo $is_admin ? '0.08' : '0.25'; ?>);
    }

    .report-card h2 {
      font-size: 1.8rem;
      font-weight: 700;
      margin-bottom: 25px;
      <?php if ($is_admin): ?>
      color: #0f1724;
      <?php else: ?>
      background: linear-gradient(135deg, #667eea, #764ba2);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      <?php endif; ?>
      display: flex;
      align-items: center;
      gap: 12px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      border-radius: 12px;
      overflow: hidden;
    }

    thead {
      background: linear-gradient(<?php echo $is_admin ? '90' : '135'; ?>deg, <?php echo $is_admin ? '#6d28d9, #06b6d4' : '#667eea, #764ba2'; ?>);
    }

    th {
      padding: 18px 15px;
      text-align: left;
      font-weight: 700;
      font-size: 0.85rem;
      color: white;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    td {
      padding: 18px 15px;
      border-bottom: 1px solid rgba(0,0,0,0.05);
      color: #374151;
      font-size: 0.95rem;
    }

    tr {
      transition: all 0.2s;
    }

    tbody tr:hover {
      background: <?php echo $is_admin ? '#f9fafb' : 'linear-gradient(135deg, rgba(102,126,234,0.1), rgba(240,147,251,0.1))'; ?>;
      <?php if (!$is_admin): ?>
      transform: scale(1.01);
      <?php endif; ?>
    }

    tbody tr:nth-child(even) {
      background: rgba(249, 250, 251, 0.5);
    }

    .badge {
      display: inline-block;
      padding: 6px 14px;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 700;
      letter-spacing: 0.3px;
      <?php if (!$is_admin): ?>
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      <?php endif; ?>
    }

    .badge-primary {
      <?php if ($is_admin): ?>
      background: #6d28d9;
      <?php else: ?>
      background: linear-gradient(135deg, #667eea, #764ba2);
      <?php endif; ?>
      color: white;
    }

    .badge-success {
      <?php if ($is_admin): ?>
      background: #10b981;
      <?php else: ?>
      background: linear-gradient(135deg, #43e97b, #38f9d7);
      <?php endif; ?>
      color: white;
    }

    .badge-warning {
      <?php if ($is_admin): ?>
      background: #f59e0b;
      <?php else: ?>
      background: linear-gradient(135deg, #fa709a, #fee140);
      <?php endif; ?>
      color: white;
    }

    .badge-danger {
      <?php if ($is_admin): ?>
      background: #ef4444;
      <?php else: ?>
      background: linear-gradient(135deg, #f23f42, #d83639);
      <?php endif; ?>
      color: white;
    }

    .badge-pending {
      <?php if ($is_admin): ?>
      background: #f59e0b;
      <?php else: ?>
      background: linear-gradient(135deg, #fbbf24, #f59e0b);
      <?php endif; ?>
      color: white;
    }

    .badge-resolved {
      <?php if ($is_admin): ?>
      background: #10b981;
      <?php else: ?>
      background: linear-gradient(135deg, #10b981, #059669);
      <?php endif; ?>
      color: white;
    }

    .btn {
      padding: 8px 16px;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      font-size: 0.85rem;
      transition: all 0.2s;
      margin: 2px;
    }

    .btn-ban {
      background: #ef4444;
      color: white;
    }

    .btn-ban:hover {
      background: #dc2626;
      transform: translateY(-2px);
    }

    .btn-unban {
      background: #10b981;
      color: white;
    }

    .btn-unban:hover {
      background: #059669;
      transform: translateY(-2px);
    }

    .btn-resolve {
      background: #3b82f6;
      color: white;
    }

    .btn-resolve:hover {
      background: #2563eb;
      transform: translateY(-2px);
    }

    .empty-state {
      text-align: center;
      padding: 60px 20px;
      color: #6b7280;
    }

    .empty-state-icon {
      font-size: 5rem;
      margin-bottom: 20px;
      opacity: 0.4;
    }

    @media (max-width: 768px) {
      .page-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .page-header h1 {
        font-size: 2rem;
      }

      table {
        font-size: 0.85rem;
      }

      th, td {
        padding: 12px 10px;
      }
    }
  </style>
</head>
<body>

  <nav class="navbar">
    <div class="logo">GROUPHUB <?php if($is_admin) echo '<span style="color: #f59e0b;">ADMIN</span>'; ?></div>
    <div class="nav-links">
      <a href="webpage.php">Home</a>
      <a href="dashboard.php">Dashboard</a>
      <?php if (!$is_admin): ?>
      <a href="my_groups.php">My Groups</a>
      <?php endif; ?>
      <a href="reports.php" class="active">Reports</a>
      <a href="logout.php">Logout</a>
    </div>
  </nav>

  <div class="container">
    <div class="page-header">
      <h1>📊 Reports & Analytics</h1>
      <div class="button-group">
        <a href="generate_pdf.php" target="_blank" class="print-btn">
          📄 Download PDF Report
        </a>
      </div>
    </div>

    <!-- Statistics Summary -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon">📚</div>
        <div class="stat-value"><?php echo $total_groups; ?></div>
        <div class="stat-label"><?php echo $is_admin ? 'All Groups' : 'Your Groups'; ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-value"><?php echo $total_members; ?></div>
        <div class="stat-label">Total Members</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">⭐</div>
        <div class="stat-value"><?php echo $avg_members; ?></div>
        <div class="stat-label">Avg Members/Group</div>
      </div>
      <?php if ($is_admin): ?>
      <div class="stat-card">
        <div class="stat-icon">🌐</div>
        <div class="stat-value"><?php echo $total_users; ?></div>
        <div class="stat-label">Registered Users</div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Groups Report -->
    <div class="report-card">
      <h2>📚 <?php echo $is_admin ? 'All Study Groups' : 'Your Groups Overview'; ?></h2>
      
      <?php if ($groups_report_query->num_rows > 0): ?>
        <table>
          <thead>
            <tr>
              <th>Group Name</th>
              <th>Subject</th>
              <?php if ($is_admin): ?>
              <th>Creator</th>
              <?php endif; ?>
              <th>Members</th>
              <th>Meeting Schedule</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php 
            $groups_report_query->data_seek(0);
            while ($group = $groups_report_query->fetch_assoc()): 
            ?>
              <tr>
                <td><strong><?php echo htmlspecialchars($group['group_name']); ?></strong></td>
                <td><?php echo htmlspecialchars($group['subject']); ?></td>
                <?php if ($is_admin): ?>
                <td><?php echo htmlspecialchars($group['creator_name']); ?></td>
                <?php endif; ?>
                <td><span class="badge badge-primary"><?php echo $group['member_count']; ?> members</span></td>
                <td><?php echo date('M d, Y - g:i A', strtotime($group['meeting_schedule'])); ?></td>
                <td>
                  <?php if (strtotime($group['meeting_schedule']) > time()): ?>
                    <span class="badge badge-success">Upcoming</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Past</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="empty-state">
          <div class="empty-state-icon">📚</div>
          <p>No groups found</p>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($is_admin): ?>
    <!-- User Reports Section -->
    <div class="report-card">
      <h2>🚨 User Behavior Reports</h2>
      
      <?php if (count($user_reports) > 0): ?>
        <table>
          <thead>
            <tr>
              <th>Reporter</th>
              <th>Reported User</th>
              <th>Reason</th>
              <th>Details</th>
              <th>Date</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($user_reports as $report): ?>
              <tr>
                <td><strong><?php echo htmlspecialchars($report['reporter_name']); ?></strong></td>
                <td><strong><?php echo htmlspecialchars($report['reported_user_name']); ?></strong></td>
                <td><?php echo htmlspecialchars($report['report_reason']); ?></td>
                <td>
                  <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;">
                    <?php echo htmlspecialchars(substr($report['report_details'], 0, 100)); ?>
                    <?php if (strlen($report['report_details']) > 100) echo '...'; ?>
                  </div>
                </td>
                <td><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                <td>
                  <?php if ($report['status'] === 'pending'): ?>
                    <span class="badge badge-pending">Pending</span>
                  <?php else: ?>
                    <span class="badge badge-resolved">Resolved</span>
                  <?php endif; ?>
                </td>
                <td>
                  <button class="btn btn-ban" onclick="banUser(<?php echo $report['reported_user_id']; ?>, '<?php echo htmlspecialchars($report['reported_user_name']); ?>')">Ban User</button>
                  <?php if ($report['status'] === 'pending'): ?>
                    <button class="btn btn-resolve" onclick="resolveReport(<?php echo $report['id']; ?>)">Resolve</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="empty-state">
          <div class="empty-state-icon">✅</div>
          <p>No user reports. Community is behaving well!</p>
        </div>
      <?php endif; ?>
    </div>

    <!-- All Users Management -->
    <div class="report-card">
      <h2>👥 User Management</h2>
      
      <?php if (count($all_users) > 0): ?>
        <table>
          <thead>
            <tr>
              <th>Username</th>
              <th>Email</th>
              <th>Groups Created</th>
              <th>Groups Joined</th>
              <th>Joined Date</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($all_users as $user): ?>
              <tr>
                <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                <td><?php echo htmlspecialchars($user['email']); ?></td>
                <td><span class="badge badge-primary"><?php echo $user['groups_created']; ?></span></td>
                <td><span class="badge badge-success"><?php echo $user['groups_joined']; ?></span></td>
                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                <td>
                  <?php if ($user['is_banned']): ?>
                    <span class="badge badge-danger">
                      Banned <?php echo $user['ban_until'] ? 'until ' . date('M d, Y', strtotime($user['ban_until'])) : 'permanently'; ?>
                    </span>
                  <?php else: ?>
                    <span class="badge badge-success">Active</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($user['is_banned']): ?>
                    <button class="btn btn-unban" onclick="unbanUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">Unban</button>
                  <?php else: ?>
                    <button class="btn btn-ban" onclick="banUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">Ban</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="empty-state">
          <div class="empty-state-icon">👥</div>
          <p>No users found</p>
        </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <div style="text-align: center; margin-top: 30px; color: <?php echo $is_admin ? '#6b7280' : 'white'; ?>; font-size: 0.9rem;">
      <p <?php if (!$is_admin): ?>style="text-shadow: 0 2px 10px rgba(0,0,0,0.2);"<?php endif; ?>>Generated on <?php echo date('F j, Y - g:i A'); ?></p>
    </div>
  </div>

  <script>
    function banUser(userId, username) {
      const days = prompt(`How many days do you want to ban ${username}?\nEnter 0 for permanent ban:`);
      
      if (days === null) return; // Cancelled
      
      if (confirm(`Are you sure you want to ban ${username} for ${days == 0 ? 'permanent' : days + ' days'}?`)) {
        window.location.href = `ban_user.php?user_id=${userId}&days=${days}`;
      }
    }

    function unbanUser(userId, username) {
      if (confirm(`Are you sure you want to unban ${username}?`)) {
        window.location.href = `unban_user.php?user_id=${userId}`;
      }
    }

    function resolveReport(reportId) {
      if (confirm('Mark this report as resolved?')) {
        window.location.href = `resolve_report.php?report_id=${reportId}`;
      }
    }
  </script>

</body>
</html>

<?php
$conn->close();
?>