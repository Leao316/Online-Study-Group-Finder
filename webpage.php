<?php
include('databases.php');
session_start();

// Get current user ID
$current_user_id = $_SESSION['user_id'] ?? 0;

// Get current username if logged in
$current_username = 'Guest';
$is_admin = false;

if (isset($_SESSION['user_id'])) {
    $user_query = $conn->prepare("SELECT username FROM users WHERE id = ?");
    $user_query->bind_param("i", $_SESSION['user_id']);
    $user_query->execute();
    $user_result = $user_query->get_result();
    if ($user_result->num_rows > 0) {
        $user_data = $user_result->fetch_assoc();
        $current_username = $user_data['username'];
        $is_admin = ($user_data['username'] === 'admin316');
    }
    $user_query->close();
}

// If admin, show admin view
if ($is_admin) {
    // Fetch admin statistics
    $total_groups = $conn->query("SELECT COUNT(*) as count FROM study_groups")->fetch_assoc()['count'];
    $total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
    $total_members = $conn->query("SELECT COUNT(*) as count FROM group_members")->fetch_assoc()['count'];
    $pending_reports = $conn->query("SELECT COUNT(*) as count FROM user_reports WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;
    $banned_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_banned = 1")->fetch_assoc()['count'];
    
    // Recent activity
    $recent_groups = $conn->query("
        SELECT sg.group_name, sg.subject, sg.created_at, u.username as creator
        FROM study_groups sg
        LEFT JOIN users u ON sg.creator_id = u.id
        ORDER BY sg.created_at DESC
        LIMIT 5
    ");
    
    $recent_users = $conn->query("
        SELECT username, email, created_at
        FROM users
        WHERE username != 'admin316'
        ORDER BY created_at DESC
        LIMIT 5
    ");
    ?>
    
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Overview | GroupHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f3f4f6;
            color: #0f1724;
            min-height: 100vh;
        }

        .navbar {
            background: white;
            padding: 20px 50px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 28px;
            font-weight: 700;
            background: linear-gradient(90deg, #6d28d9, #06b6d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-links {
            display: flex;
            gap: 25px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #374151;
            font-weight: 600;
            font-size: 14px;
            transition: color 0.2s;
            padding: 8px 16px;
            border-radius: 8px;
        }

        .nav-links a:hover {
            background: #f3f4f6;
        }

        .nav-links a.active {
            background: linear-gradient(90deg, #f59e0b, #ef4444);
            color: white;
        }

        .admin-badge {
            background: linear-gradient(90deg, #f59e0b, #ef4444);
            color: white;
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 700;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 50px;
        }

        .page-header {
            margin-bottom: 40px;
        }

        .page-title {
            font-size: 36px;
            font-weight: 700;
            color: #0f1724;
            margin-bottom: 10px;
        }

        .page-subtitle {
            color: #6b7280;
            font-size: 16px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border-left: 4px solid;
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .stat-card.purple { border-color: #6d28d9; }
        .stat-card.blue { border-color: #06b6d4; }
        .stat-card.green { border-color: #10b981; }
        .stat-card.orange { border-color: #f59e0b; }
        .stat-card.red { border-color: #ef4444; }

        .stat-icon {
            font-size: 32px;
            margin-bottom: 15px;
        }

        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: #0f1724;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #0f1724;
        }

        .activity-item {
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
            transition: background 0.2s;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-item:hover {
            background: #f9fafb;
            border-radius: 8px;
        }

        .activity-title {
            font-weight: 600;
            color: #0f1724;
            margin-bottom: 5px;
        }

        .activity-meta {
            font-size: 13px;
            color: #6b7280;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 40px;
        }

        .action-btn {
            display: block;
            background: linear-gradient(135deg, #6d28d9, #06b6d4);
            color: white;
            padding: 20px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            text-align: center;
            transition: all 0.2s;
            box-shadow: 0 4px 15px rgba(109,40,217,0.2);
        }

        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(109,40,217,0.3);
        }

        .action-btn.orange {
            background: linear-gradient(135deg, #f59e0b, #ef4444);
        }

        .action-btn.green {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .logout-btn {
            background: #ef4444;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .logout-btn:hover {
            background: #dc2626;
        }

        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 15px 20px;
            }

            .container {
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="logo">GROUPHUB</div>
        <div class="nav-links">
            <a href="webpage.php" class="active">Overview</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="reports.php">Reports</a>
            <a href="generate_pdf.php">Generate PDF</a>
        </div>
        <div style="display: flex; align-items: center; gap: 15px;">
            <span class="admin-badge">ADMIN</span>
            <a href="logout.php"><button class="logout-btn">Logout</button></a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">🛡️ Admin Overview</h1>
            <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($current_username); ?>! Here's what's happening in GroupHub.</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card purple">
                <div class="stat-icon">📚</div>
                <div class="stat-value"><?php echo $total_groups; ?></div>
                <div class="stat-label">Total Groups</div>
            </div>

            <div class="stat-card blue">
                <div class="stat-icon">👥</div>
                <div class="stat-value"><?php echo $total_users; ?></div>
                <div class="stat-label">Total Users</div>
            </div>

            <div class="stat-card green">
                <div class="stat-icon">✅</div>
                <div class="stat-value"><?php echo $total_members; ?></div>
                <div class="stat-label">Total Memberships</div>
            </div>

            <div class="stat-card orange">
                <div class="stat-icon">⚠️</div>
                <div class="stat-value"><?php echo $pending_reports; ?></div>
                <div class="stat-label">Pending Reports</div>
            </div>

            <div class="stat-card red">
                <div class="stat-icon">🚫</div>
                <div class="stat-value"><?php echo $banned_users; ?></div>
                <div class="stat-label">Banned Users</div>
            </div>
        </div>

        <div class="content-grid">
            <div class="card">
                <h2 class="card-title">📋 Recent Groups Created</h2>
                <?php while ($group = $recent_groups->fetch_assoc()): ?>
                    <div class="activity-item">
                        <div class="activity-title"><?php echo htmlspecialchars($group['group_name']); ?></div>
                        <div class="activity-meta">
                            📚 <?php echo htmlspecialchars($group['subject']); ?> • 
                            👤 <?php echo htmlspecialchars($group['creator']); ?> • 
                            🕐 <?php echo date('M d, Y', strtotime($group['created_at'])); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <div class="card">
                <h2 class="card-title">👥 Recent User Registrations</h2>
                <?php while ($user = $recent_users->fetch_assoc()): ?>
                    <div class="activity-item">
                        <div class="activity-title"><?php echo htmlspecialchars($user['username']); ?></div>
                        <div class="activity-meta">
                            📧 <?php echo htmlspecialchars($user['email']); ?> • 
                            🕐 <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="card">
            <h2 class="card-title">⚡ Quick Actions</h2>
            <div class="quick-actions">
                <a href="dashboard.php" class="action-btn">
                    📊 Full Dashboard
                </a>
                <a href="reports.php" class="action-btn orange">
                    🚨 Manage Reports
                </a>
                <a href="generate_pdf.php" class="action-btn green">
                    📄 Generate Report
                </a>
                <a href="dashboard.php#users" class="action-btn">
                    👥 Manage Users
                </a>
            </div>
        </div>
    </div>

</body>
</html>

    <?php
    $conn->close();
    exit();
}

// Regular user view continues below
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Study Groups | GroupHub</title>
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
      color: #0f1724;
      overflow-x: hidden;
      min-height: 100vh;
    }

    .navbar {
      position: fixed;
      top: 0;
      width: 100%;
      padding: 20px 50px;
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      display: flex;
      justify-content: space-between;
      align-items: center;
      z-index: 1000;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      gap: 30px;
    }

    .navbar .logo {
      font-size: 28px;
      font-weight: 700;
      background: linear-gradient(90deg, #6d28d9, #06b6d4);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      letter-spacing: 1px;
      flex-shrink: 0;
    }

    .nav-links {
      display: flex;
      gap: 25px;
      align-items: center;
    }

    .nav-links a {
      text-decoration: none;
      color: #374151;
      font-weight: 600;
      font-size: 14px;
      transition: color 0.2s;
    }

    .nav-links a:hover {
      color: #6d28d9;
    }

    .search-container {
      flex: 1;
      max-width: 400px;
      position: relative;
    }

    .search-bar {
      width: 100%;
      padding: 10px 40px 10px 15px;
      border: 2px solid #e5e7eb;
      border-radius: 10px;
      font-size: 14px;
      outline: none;
      transition: all 0.2s;
    }

    .search-bar:focus {
      border-color: #6d28d9;
      box-shadow: 0 0 5px rgba(109,40,217,0.2);
    }

    .search-icon {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      color: #9ca3af;
      font-size: 18px;
    }

    .user-section {
      display: flex;
      align-items: center;
      gap: 12px;
      position: relative;
      flex-shrink: 0;
    }

    .user-greeting {
      font-size: 14px;
      font-weight: 600;
      color: #374151;
    }

    .user-greeting strong {
      background: linear-gradient(90deg, #6d28d9, #06b6d4);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      font-weight: 700;
    }

    .user-dropdown {
      position: relative;
    }

    .dropdown-toggle {
      background: linear-gradient(90deg, #6d28d9, #06b6d4);
      color: white;
      border: none;
      padding: 8px 15px;
      border-radius: 8px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 8px;
      transition: all 0.2s ease;
    }

    .dropdown-toggle:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(109,40,217,0.25);
    }

    .dropdown-menu {
      position: absolute;
      top: 100%;
      right: 0;
      margin-top: 10px;
      background: white;
      border-radius: 10px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.15);
      min-width: 200px;
      display: none;
      overflow: hidden;
    }

    .dropdown-menu.show {
      display: block;
    }

    .dropdown-menu a {
      display: block;
      padding: 12px 20px;
      color: #374151;
      text-decoration: none;
      font-size: 14px;
      font-weight: 500;
      transition: background 0.2s;
    }

    .dropdown-menu a:hover {
      background: #f3f4f6;
    }

    .dropdown-menu .logout-link {
      color: #ef4444;
      border-top: 1px solid #e5e7eb;
    }

    .hero {
      margin-top: 100px;
      padding: 60px 50px 40px;
      text-align: center;
      color: white;
    }

    .hero h1 {
      font-size: 48px;
      font-weight: 700;
      margin-bottom: 15px;
      text-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .hero p {
      font-size: 18px;
      margin-bottom: 30px;
      opacity: 0.95;
    }

    .create-btn {
      display: inline-block;
      background: white;
      color: #6d28d9;
      padding: 14px 35px;
      border-radius: 12px;
      text-decoration: none;
      font-weight: 700;
      font-size: 16px;
      transition: all 0.2s ease;
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }

    .create-btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.3);
    }

    .groups-container {
      padding: 20px 50px 100px;
    }

    .section-title {
      font-size: 28px;
      font-weight: 700;
      margin-bottom: 25px;
      color: white;
      text-align: center;
      text-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .groups-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 25px;
      margin-bottom: 50px;
    }

    .group-card {
      background: white;
      border-radius: 16px;
      overflow: hidden;
      transition: all 0.3s ease;
      cursor: pointer;
      box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    }

    .group-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 15px 40px rgba(0,0,0,0.25);
    }

    .card-image {
      width: 100%;
      height: 180px;
      background: linear-gradient(135deg, #6d28d9, #06b6d4);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 56px;
      font-weight: 700;
      color: white;
      text-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }

    .card-content {
      padding: 20px;
    }

    .card-title {
      font-size: 20px;
      font-weight: 700;
      margin-bottom: 10px;
      color: #0f1724;
    }

    .card-subject {
      font-size: 15px;
      color: #6d28d9;
      margin-bottom: 8px;
      font-weight: 600;
    }

    .card-schedule {
      font-size: 14px;
      color: #6b7280;
      margin-bottom: 18px;
    }

    .join-btn {
      display: inline-block;
      width: 100%;
      text-align: center;
      background: linear-gradient(90deg, #6d28d9, #06b6d4);
      color: white;
      padding: 12px;
      border-radius: 10px;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.2s ease;
    }

    .join-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(109,40,217,0.25);
    }

    .gradient-1 { background: linear-gradient(135deg, #6d28d9, #06b6d4); }
    .gradient-2 { background: linear-gradient(135deg, #f093fb, #f5576c); }
    .gradient-3 { background: linear-gradient(135deg, #4facfe, #00f2fe); }
    .gradient-4 { background: linear-gradient(135deg, #43e97b, #38f9d7); }
    .gradient-5 { background: linear-gradient(135deg, #fa709a, #fee140); }
    .gradient-6 { background: linear-gradient(135deg, #667eea, #764ba2); }

    @media (max-width: 768px) {
      .navbar {
        padding: 15px 20px;
        flex-wrap: wrap;
      }

      .navbar .logo {
        font-size: 22px;
      }

      .nav-links {
        display: none;
      }

      .search-container {
        order: 3;
        width: 100%;
        max-width: 100%;
        margin-top: 15px;
      }

      .user-greeting {
        display: none;
      }

      .hero {
        margin-top: 140px;
        padding: 40px 20px 30px;
      }

      .hero h1 {
        font-size: 32px;
      }

      .hero p {
        font-size: 16px;
      }

      .groups-container {
        padding: 20px 20px 80px;
      }

      .groups-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
      }

      .section-title {
        font-size: 24px;
      }
    }
  </style>
</head>
<body>

  <nav class="navbar">
    <div class="logo">GROUPHUB</div>
    
    <div class="nav-links">
      <a href="webpage.php">Home</a>
      <a href="my_groups.php">My Groups</a>
      <a href="#about">About</a>
    </div>

    <div class="search-container">
      <input type="text" class="search-bar" id="searchInput" placeholder="Search study groups...">
      <span class="search-icon">🔍</span>
    </div>

    <div class="user-section">
      <?php if (isset($_SESSION['user_id'])): ?>
        <span class="user-greeting">
          Hi, <strong><?php echo htmlspecialchars($current_username); ?></strong>!
        </span>
        <div class="user-dropdown">
          <button class="dropdown-toggle" onclick="toggleDropdown()">
            <span>👤</span>
            <span>▼</span>
          </button>
          <div class="dropdown-menu" id="dropdownMenu">
            <a href="#profile">My Profile</a>
            <a href="my_groups.php">My Groups</a>
            <a href="#settings">Settings</a>
            <a href="logout.php" class="logout-link">Logout</a>
          </div>
        </div>
      <?php else: ?>
        <span class="user-greeting">Welcome, Guest!</span>
        <a href="login.php"><button class="dropdown-toggle">Login</button></a>
      <?php endif; ?>
    </div>
  </nav>

  <div class="hero">
    <h1>Discover Study Groups</h1>
    <p>Connect with peers, collaborate on projects, and achieve your academic goals together.</p>
    <a href="add_group.php" class="create-btn">+ Create New Group</a>
  </div>

  <div class="groups-container">
    <h2 class="section-title">Available Study Groups</h2>
    
    <?php
    $online_groups = [
      [
        'name' => 'Reddit - r/studytips',
        'subject' => 'Study Tips & Productivity',
        'description' => 'Community for sharing study techniques',
        'link' => 'https://www.reddit.com/r/studytips/',
        'gradient' => 'gradient-1'
      ],
      [
        'name' => 'Discord Study Together',
        'subject' => 'General Study Sessions',
        'description' => 'Live study sessions worldwide',
        'link' => 'https://discord.gg/study',
        'gradient' => 'gradient-2'
      ],
      [
        'name' => 'Stack Overflow',
        'subject' => 'Programming & Development',
        'description' => 'Q&A for programmers',
        'link' => 'https://stackoverflow.com/',
        'gradient' => 'gradient-3'
      ],
      [
        'name' => 'Khan Academy',
        'subject' => 'Math & Science',
        'description' => 'Free learning resources',
        'link' => 'https://www.khanacademy.org/',
        'gradient' => 'gradient-4'
      ],
      [
        'name' => 'Duolingo Forum',
        'subject' => 'Language Learning',
        'description' => 'Language learners community',
        'link' => 'https://forum.duolingo.com/',
        'gradient' => 'gradient-5'
      ],
      [
        'name' => 'Coursera Groups',
        'subject' => 'Online Courses',
        'description' => 'Online course discussions',
        'link' => 'https://www.coursera.org/',
        'gradient' => 'gradient-6'
      ]
    ];

    $sql = "SELECT * FROM study_groups WHERE creator_id != ? ORDER BY id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $current_user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    echo "<div class='groups-grid'>";
    $gradients = ['gradient-1', 'gradient-2', 'gradient-3', 'gradient-4', 'gradient-5', 'gradient-6'];
    $index = 0;
    
    foreach ($online_groups as $group) {
      $initial = strtoupper(substr($group['name'], 0, 1));
      
      echo "<div class='group-card'>";
      echo "<div class='card-image {$group['gradient']}'>$initial</div>";
      echo "<div class='card-content'>";
      echo "<div class='card-title'>" . htmlspecialchars($group['name']) . "</div>";
      echo "<div class='card-subject'>📚 " . htmlspecialchars($group['subject']) . "</div>";
      echo "<div class='card-schedule'>🌐 " . htmlspecialchars($group['description']) . "</div>";
      echo "<a href='" . htmlspecialchars($group['link']) . "' target='_blank' class='join-btn'>Visit Community</a>";
      echo "</div>";
      echo "</div>";
    }

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $gradient = $gradients[$index % count($gradients)];
            $initial = strtoupper(substr($row['group_name'], 0, 1));

            echo "<div class='group-card'>";
            echo "<div class='card-image $gradient'>$initial</div>";
            echo "<div class='card-content'>";
            echo "<div class='card-title'>" . htmlspecialchars($row['group_name']) . "</div>";
            echo "<div class='card-subject'>📚 " . htmlspecialchars($row['subject']) . "</div>";
            echo "<div class='card-schedule'>🕐 " . htmlspecialchars($row['meeting_schedule']) . "</div>";
            echo "<a href='join_group.php?id=" . $row['id'] . "' class='join-btn'>Join Group</a>";
            echo "</div>";
            echo "</div>";
            
            $index++;
        }
    }
    echo "</div>";

    $stmt->close();
    $conn->close();
    ?>
  </div>

  <script>
    function toggleDropdown() {
      const dropdown = document.getElementById('dropdownMenu');
      dropdown.classList.toggle('show');
    }

    window.onclick = function(event) {
      if (!event.target.matches('.dropdown-toggle') && !event.target.matches('.dropdown-toggle *')) {
        const dropdown = document.getElementById('dropdownMenu');
        if (dropdown && dropdown.classList.contains('show')) {
          dropdown.classList.remove('show');
        }
      }
    }

    document.getElementById('searchInput').addEventListener('input', function(e) {
      const searchTerm = e.target.value.toLowerCase();
      const cards = document.querySelectorAll('.group-card');
      
      cards.forEach(card => {
        const title = card.querySelector('.card-title').textContent.toLowerCase();
        const subject = card.querySelector('.card-subject').textContent.toLowerCase();
        
        if (title.includes(searchTerm) || subject.includes(searchTerm)) {
          card.style.display = 'block';
        } else {
          card.style.display = 'none';
        }
      });
    });
  </script>
  
  <footer id="about" style="
    background: linear-gradient(135deg, #6d28d9, #06b6d4);
    color: white;
    text-align: center;
    padding: 60px 20px;
    border-top-left-radius: 40px;
    border-top-right-radius: 40px;
    box-shadow: 0 -6px 20px rgba(0, 0, 0, 0.25);
    font-family: 'Inter', sans-serif;
  ">
    <h3 style="
      font-size: 28px;
      font-weight: 700;
      margin-bottom: 18px;
      letter-spacing: 1px;
      text-transform: uppercase;
    ">
      About GroupHub
    </h3>

    <p style="
      max-width: 800px;
      margin: 0 auto;
      font-size: 16px;
      line-height: 1.8;
      opacity: 0.95;
    ">
      GroupHub is an online platform designed to help students connect, collaborate, and grow academically.  
      It allows users to <strong>create</strong> and <strong>join study groups</strong> based on their subjects, interests, or schedules.  
      Our mission is to make learning more engaging by encouraging teamwork, knowledge sharing, and support within the student community.
    </p>

    <div style="margin-top: 25px; font-size: 14px; opacity: 0.8;">
      © 2025 GroupHub. All Rights Reserved.
    </div>
  </footer>

</body>
</html>