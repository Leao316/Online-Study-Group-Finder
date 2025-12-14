<?php
include('databases.php');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];

// Check for deletion message
$show_delete_message = false;
$delete_message = "";
$delete_message_type = "";

if (isset($_GET['deleted'])) {
    $show_delete_message = true;
    if ($_GET['deleted'] === 'success') {
        $delete_message = "Group deleted successfully.";
        $delete_message_type = "success";
    } elseif ($_GET['deleted'] === 'creator_left') {
        $delete_message = "You left the call and the group has been deleted.";
        $delete_message_type = "info";
    }
}

// Get groups created by current user
$sql = "SELECT * FROM study_groups WHERE creator_id = ? ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $current_user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Groups | GroupHub</title>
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

    /* Header/Navbar */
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

    .nav-links a:hover,
    .nav-links a.active {
      color: #6d28d9;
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

    /* Hero Section */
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

    /* Alert Message */
    .alert-message {
      max-width: 1400px;
      margin: 20px auto;
      padding: 15px 20px;
      border-radius: 12px;
      font-weight: 500;
      animation: slideIn 0.3s ease-out;
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateY(-20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .alert-message.success {
      background: white;
      color: #065f46;
      border-left: 4px solid #10b981;
      box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
    }

    .alert-message.info {
      background: white;
      color: #1e40af;
      border-left: 4px solid #3b82f6;
      box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
    }

    /* Groups Container */
    .groups-container {
      padding: 20px 50px 100px;
      max-width: 1400px;
      margin: 0 auto;
    }

    .section-title {
      font-size: 28px;
      font-weight: 700;
      margin-bottom: 25px;
      color: white;
      text-align: center;
      text-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    /* Cards Grid */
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
      position: relative;
    }

    .group-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 15px 40px rgba(0,0,0,0.25);
    }

    .creator-badge {
      position: absolute;
      top: 15px;
      right: 15px;
      background: rgba(255, 255, 255, 0.9);
      color: #6d28d9;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 700;
      z-index: 10;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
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

    .card-actions {
      display: flex;
      gap: 10px;
    }

    .btn {
      flex: 1;
      text-align: center;
      padding: 12px;
      border-radius: 10px;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.2s ease;
      border: none;
      cursor: pointer;
      font-size: 14px;
    }

    .btn-primary {
      background: linear-gradient(90deg, #6d28d9, #06b6d4);
      color: white;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(109,40,217,0.25);
    }

    .btn-danger {
      background: #ef4444;
      color: white;
    }

    .btn-danger:hover {
      background: #dc2626;
      transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(239,68,68,0.25);
    }

    .no-groups {
      text-align: center;
      padding: 80px 20px;
      color: white;
      font-size: 18px;
      background: rgba(255,255,255,0.1);
      border-radius: 16px;
      backdrop-filter: blur(10px);
    }

    .no-groups-icon {
      font-size: 80px;
      margin-bottom: 20px;
    }

    /* Gradient variations for cards */
    .gradient-1 { background: linear-gradient(135deg, #6d28d9, #06b6d4); }
    .gradient-2 { background: linear-gradient(135deg, #f093fb, #f5576c); }
    .gradient-3 { background: linear-gradient(135deg, #4facfe, #00f2fe); }
    .gradient-4 { background: linear-gradient(135deg, #43e97b, #38f9d7); }
    .gradient-5 { background: linear-gradient(135deg, #fa709a, #fee140); }
    .gradient-6 { background: linear-gradient(135deg, #667eea, #764ba2); }

    /* Responsive */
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

      .user-greeting {
        display: none;
      }

      .hero {
        margin-top: 100px;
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

  <!-- Navigation Bar -->
  <nav class="navbar">
    <div class="logo">GROUPHUB</div>
    
    <div class="nav-links">
      <a href="webpage.php">Home</a>
      <a href="add_group.php">Create Group</a>
      <a href="my_groups.php" class="active">My Groups</a>
      <a href="#about">About</a>
    </div>

    <div class="user-section">
      <?php if (isset($_SESSION['user_name'])): ?>
        <span class="user-greeting">Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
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
        <a href="login.php"><button class="dropdown-toggle">Login</button></a>
      <?php endif; ?>
    </div>
  </nav>

  <!-- Hero Section -->
  <div class="hero">
    <h1>My Study Groups</h1>
    <p>Manage the groups you've created and track your collaborative learning journey.</p>
    <a href="add_group.php" class="create-btn">+ Create New Group</a>
  </div>

  <!-- Groups Section -->
  <div class="groups-container">
    <?php if ($show_delete_message): ?>
      <div class="alert-message <?php echo $delete_message_type; ?>">
        <?php echo $delete_message; ?>
      </div>
    <?php endif; ?>
    
    <a href="webpage.php" class="back-link">← Back to All Groups</a>
    
    <?php
    if ($result->num_rows > 0) {
        echo "<h2 class='section-title'>Groups I Created (" . $result->num_rows . ")</h2>";
        echo "<div class='groups-grid'>";
        
        $gradients = ['gradient-1', 'gradient-2', 'gradient-3', 'gradient-4', 'gradient-5', 'gradient-6'];
        $index = 0;
        
        while ($row = $result->fetch_assoc()) {
            $gradient = $gradients[$index % count($gradients)];
            $initial = strtoupper(substr($row['group_name'], 0, 1));
            
            // Get member count for this group
            $member_count_query = $conn->prepare("SELECT COUNT(*) as count FROM group_members WHERE group_id = ?");
            $member_count_query->bind_param("i", $row['id']);
            $member_count_query->execute();
            $member_result = $member_count_query->get_result();
            $member_count = $member_result->fetch_assoc()['count'];
            $member_count_query->close();

            echo "<div class='group-card'>";
            echo "<div class='creator-badge'>✨ Created by You</div>";
            echo "<div class='card-image $gradient'>$initial</div>";
            echo "<div class='card-content'>";
            echo "<div class='card-title'>" . htmlspecialchars($row['group_name']) . "</div>";
            echo "<div class='card-subject'>📚 " . htmlspecialchars($row['subject']) . "</div>";
            echo "<div class='card-schedule'>🕐 " . date('M d, Y - g:i A', strtotime($row['meeting_schedule'])) . "</div>";
            echo "<div class='card-schedule'>👥 " . $member_count . " member(s)</div>";
            echo "<div class='card-actions'>";
            echo "<a href='join_group.php?id=" . $row['id'] . "' class='btn btn-primary'>View Details</a>";
            echo "<button onclick='confirmDelete(" . $row['id'] . ")' class='btn btn-danger'>Delete</button>";
            echo "</div>";
            echo "</div>";
            echo "</div>";
            
            $index++;
        }
        echo "</div>";
    } else {
        echo "<div class='no-groups'>";
        echo "<div class='no-groups-icon'>📚</div>";
        echo "<h2>You haven't created any groups yet</h2>";
        echo "<p style='margin-top: 15px;'>Start your learning journey by creating your first study group!</p>";
        echo "<a href='add_group.php' class='create-btn' style='margin-top: 25px; display: inline-block;'>+ Create Your First Group</a>";
        echo "</div>";
    }

    $stmt->close();
    $conn->close();
    ?>
  </div>

  <script>
    function toggleDropdown() {
      const dropdown = document.getElementById('dropdownMenu');
      dropdown.classList.toggle('show');
    }

    // Close dropdown when clicking outside
    window.onclick = function(event) {
      if (!event.target.matches('.dropdown-toggle') && !event.target.matches('.dropdown-toggle *')) {
        const dropdown = document.getElementById('dropdownMenu');
        if (dropdown && dropdown.classList.contains('show')) {
          dropdown.classList.remove('show');
        }
      }
    }

    function confirmDelete(groupId) {
      if (confirm('Are you sure you want to delete this group? This action cannot be undone and all members will lose access.')) {
        window.location.href = 'delete_group.php?id=' + groupId;
      }
    }
  </script>

</body>
</html>