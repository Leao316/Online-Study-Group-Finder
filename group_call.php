<?php
include('databases.php');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Handle leave call action
if (isset($_GET['action']) && $_GET['action'] === 'leave' && isset($_GET['id'])) {
    $group_id = intval($_GET['id']);
    $user_id = $_SESSION['user_id'];
    
    // Check if user is the creator
    $creator_check = $conn->prepare("SELECT creator_id FROM study_groups WHERE id = ?");
    $creator_check->bind_param("i", $group_id);
    $creator_check->execute();
    $creator_result = $creator_check->get_result();
    
    if ($creator_result->num_rows > 0) {
        $group_data = $creator_result->fetch_assoc();
        
        // If user is the creator, delete the group
        if ($group_data['creator_id'] == $user_id) {
            // Delete group members first
            $delete_members = $conn->prepare("DELETE FROM group_members WHERE group_id = ?");
            $delete_members->bind_param("i", $group_id);
            $delete_members->execute();
            $delete_members->close();
            
            // Delete the group
            $delete_group = $conn->prepare("DELETE FROM study_groups WHERE id = ?");
            $delete_group->bind_param("i", $group_id);
            $delete_group->execute();
            $delete_group->close();
            
            $creator_check->close();
            $conn->close();
            
            // Redirect to my groups with deleted message
            header("Location: my_groups.php?deleted=creator_left");
            exit();
        }
    }
    $creator_check->close();
    
    // If not creator, just redirect back
    header("Location: webpage.php");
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

// Check if user is a member
$member_check = $conn->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
$member_check->bind_param("ii", $group_id, $_SESSION['user_id']);
$member_check->execute();
$is_member = $member_check->get_result()->num_rows > 0;
$member_check->close();

if (!$is_member) {
    die("You must be a member to join this call. <a href='join_group.php?id=$group_id'>Join the group first</a>");
}

// Get all members in this group
$members_query = $conn->prepare("
    SELECT u.id, u.username, u.email 
    FROM group_members gm 
    JOIN users u ON gm.user_id = u.id 
    WHERE gm.group_id = ? 
    ORDER BY u.username ASC
");
$members_query->bind_param("i", $group_id);
$members_query->execute();
$members_result = $members_query->get_result();

$members = [];
while ($member = $members_result->fetch_assoc()) {
    $members[] = $member;
}
$members_query->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($group['group_name']); ?> - Voice Call | GroupHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Inter', sans-serif;
      background: #1e1f22;
      color: #ffffff;
      overflow: hidden;
      height: 100vh;
    }

    .call-container {
      display: flex;
      height: 100vh;
    }

    /* Sidebar */
    .sidebar {
      width: 300px;
      background: #2b2d31;
      display: flex;
      flex-direction: column;
      border-right: 1px solid #1e1f22;
    }

    .group-header {
      padding: 16px;
      background: #232428;
      border-bottom: 1px solid #1e1f22;
      font-weight: 700;
      font-size: 16px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .creator-badge {
      background: linear-gradient(90deg, #f59e0b, #ef4444);
      color: white;
      padding: 2px 8px;
      border-radius: 12px;
      font-size: 0.7rem;
      font-weight: 700;
    }

    .voice-channel {
      padding: 16px;
      border-bottom: 1px solid #1e1f22;
    }

    .channel-name {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 14px;
      font-weight: 600;
      margin-bottom: 12px;
      color: #b5bac1;
    }

    .members-list {
      display: flex;
      flex-direction: column;
      gap: 8px;
      padding: 0 8px;
    }

    .member {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 8px;
      border-radius: 6px;
      transition: background 0.2s;
      cursor: pointer;
    }

    .member:hover {
      background: #35373c;
    }

    .member-avatar {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      background: linear-gradient(135deg, #6d28d9, #06b6d4);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: 14px;
      position: relative;
    }

    .member-avatar.speaking {
      box-shadow: 0 0 0 3px #23a559;
      animation: pulse 1.5s ease-in-out infinite;
    }

    @keyframes pulse {
      0%, 100% { box-shadow: 0 0 0 3px #23a559; }
      50% { box-shadow: 0 0 0 5px #23a559; }
    }

    .status-indicator {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: #23a559;
      position: absolute;
      bottom: -2px;
      right: -2px;
      border: 2px solid #2b2d31;
    }

    .status-indicator.muted {
      background: #f23f42;
    }

    .member-info {
      flex: 1;
    }

    .member-name {
      font-weight: 600;
      color: #f2f3f5;
    }

    .member-status {
      font-size: 12px;
      color: #80848e;
    }

    .member-icons {
      display: flex;
      gap: 6px;
    }

    .icon {
      width: 20px;
      height: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 14px;
    }

    .muted { color: #f23f42; }
    .deafened { color: #80848e; }

    /* Main Content */
    .main-content {
      flex: 1;
      display: flex;
      flex-direction: column;
    }

    .top-bar {
      height: 48px;
      background: #313338;
      border-bottom: 1px solid #1e1f22;
      display: flex;
      align-items: center;
      padding: 0 16px;
      gap: 12px;
    }

    .voice-icon {
      color: #b5bac1;
      font-size: 20px;
    }

    .channel-title {
      font-weight: 600;
      font-size: 16px;
      color: #f2f3f5;
    }

    /* Video Grid */
    .video-grid {
      flex: 1;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 16px;
      padding: 16px;
      overflow-y: auto;
      background: #1e1f22;
    }

    .video-tile {
      position: relative;
      background: #232428;
      border-radius: 12px;
      overflow: hidden;
      aspect-ratio: 16/9;
      display: flex;
      align-items: center;
      justify-content: center;
      border: 2px solid transparent;
      transition: border-color 0.2s;
    }

    .video-tile.speaking {
      border-color: #23a559;
      animation: videoPulse 1.5s ease-in-out infinite;
    }

    @keyframes videoPulse {
      0%, 100% { border-color: #23a559; }
      50% { border-color: #2dc770; }
    }

    .video-placeholder {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      background: linear-gradient(135deg, #6d28d9, #06b6d4);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 32px;
      font-weight: 700;
    }

    .video-name {
      position: absolute;
      bottom: 12px;
      left: 12px;
      background: rgba(0, 0, 0, 0.7);
      padding: 6px 12px;
      border-radius: 6px;
      font-size: 14px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    /* Controls Bar */
    .controls-bar {
      height: 80px;
      background: #232428;
      border-top: 1px solid #1e1f22;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 16px;
      padding: 0 16px;
    }

    .control-btn {
      width: 48px;
      height: 48px;
      border-radius: 50%;
      background: #3f4147;
      border: none;
      color: #f2f3f5;
      font-size: 20px;
      cursor: pointer;
      transition: all 0.2s;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .control-btn:hover {
      background: #4e5058;
    }

    .control-btn.active {
      background: #23a559;
    }

    .control-btn.muted-btn {
      background: #f23f42;
    }

    .control-btn.leave-btn {
      background: #f23f42;
      width: 56px;
    }

    .control-btn.leave-btn:hover {
      background: #d83639;
    }

    .screen-share-btn {
      background: #5865f2;
    }

    .screen-share-btn:hover {
      background: #4752c4;
    }

    /* Chat Panel */
    .chat-panel {
      width: 350px;
      background: #313338;
      border-left: 1px solid #1e1f22;
      display: flex;
      flex-direction: column;
    }

    .chat-header {
      height: 48px;
      padding: 0 16px;
      display: flex;
      align-items: center;
      border-bottom: 1px solid #1e1f22;
      font-weight: 600;
      font-size: 16px;
    }

    .chat-messages {
      flex: 1;
      overflow-y: auto;
      padding: 16px;
      display: flex;
      flex-direction: column;
      gap: 16px;
    }

    .message {
      display: flex;
      gap: 12px;
    }

    .message-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: linear-gradient(135deg, #6d28d9, #06b6d4);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      flex-shrink: 0;
    }

    .message-content {
      flex: 1;
    }

    .message-header {
      display: flex;
      align-items: baseline;
      gap: 8px;
      margin-bottom: 4px;
    }

    .message-author {
      font-weight: 600;
      font-size: 14px;
      color: #f2f3f5;
    }

    .message-time {
      font-size: 12px;
      color: #80848e;
    }

    .message-text {
      font-size: 14px;
      color: #dbdee1;
      line-height: 1.5;
    }

    .chat-input-container {
      padding: 16px;
      border-top: 1px solid #1e1f22;
    }

    .chat-input {
      width: 100%;
      padding: 12px;
      background: #383a40;
      border: none;
      border-radius: 8px;
      color: #ffffff;
      font-size: 14px;
      font-family: 'Inter', sans-serif;
      outline: none;
    }

    .chat-input::placeholder {
      color: #80848e;
    }

    /* Warning Modal */
    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.8);
      z-index: 9999;
      justify-content: center;
      align-items: center;
    }

    .modal.show {
      display: flex;
    }

    .modal-content {
      background: #2b2d31;
      padding: 30px;
      border-radius: 16px;
      max-width: 500px;
      text-align: center;
    }

    .modal-content h2 {
      color: #f23f42;
      margin-bottom: 15px;
      font-size: 24px;
    }

    .modal-content p {
      color: #b5bac1;
      margin-bottom: 25px;
      line-height: 1.6;
    }

    .modal-buttons {
      display: flex;
      gap: 10px;
      justify-content: center;
    }

    .modal-btn {
      padding: 12px 24px;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      font-size: 14px;
      transition: all 0.2s;
    }

    .modal-btn-danger {
      background: #f23f42;
      color: white;
    }

    .modal-btn-danger:hover {
      background: #d83639;
    }

    .modal-btn-secondary {
      background: #3f4147;
      color: white;
    }

    .modal-btn-secondary:hover {
      background: #4e5058;
    }

    /* Scrollbar */
    ::-webkit-scrollbar {
      width: 8px;
    }

    ::-webkit-scrollbar-track {
      background: transparent;
    }

    ::-webkit-scrollbar-thumb {
      background: #1e1f22;
      border-radius: 4px;
    }

    ::-webkit-scrollbar-thumb:hover {
      background: #2b2d31;
    }

    @media (max-width: 1024px) {
      .chat-panel {
        display: none;
      }
    }

    @media (max-width: 768px) {
      .sidebar {
        width: 240px;
      }

      .video-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>

  <!-- Warning Modal -->
  <div class="modal" id="leaveModal">
    <div class="modal-content">
      <h2>⚠️ Warning!</h2>
      <?php if ($is_creator): ?>
        <p><strong>You are the creator of this group.</strong></p>
        <p>If you leave this call, <strong>the group will be permanently deleted</strong> and all members will lose access.</p>
        <p>Are you sure you want to leave and delete this group?</p>
      <?php else: ?>
        <p>Are you sure you want to leave this call?</p>
      <?php endif; ?>
      
      <div class="modal-buttons">
        <button class="modal-btn modal-btn-danger" onclick="confirmLeave()">
          <?php echo $is_creator ? 'Yes, Delete Group' : 'Yes, Leave Call'; ?>
        </button>
        <button class="modal-btn modal-btn-secondary" onclick="closeModal()">
          Cancel
        </button>
      </div>
    </div>
  </div>

  <div class="call-container">
    <!-- Sidebar -->
    <div class="sidebar">
      <div class="group-header">
        🎓 <?php echo htmlspecialchars($group['group_name']); ?>
        <?php if ($is_creator): ?>
          <span class="creator-badge">CREATOR</span>
        <?php endif; ?>
      </div>
      
      <div class="voice-channel">
        <div class="channel-name">
          🔊 Voice Channel
        </div>
        
        <div class="members-list" id="membersList">
          <?php foreach ($members as $member): ?>
            <div class="member" data-user-id="<?php echo $member['id']; ?>">
              <div class="member-avatar" data-avatar="<?php echo $member['id']; ?>">
                <?php echo strtoupper(substr($member['username'], 0, 1)); ?>
                <div class="status-indicator"></div>
              </div>
              <div class="member-info">
                <div class="member-name">
                  <?php echo htmlspecialchars($member['username']); ?>
                  <?php if ($member['id'] == $_SESSION['user_id']): ?>
                    (You)
                  <?php endif; ?>
                </div>
                <div class="member-status">In voice</div>
              </div>
              <div class="member-icons" data-icons="<?php echo $member['id']; ?>">
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
      <div class="top-bar">
        <span class="voice-icon">🔊</span>
        <span class="channel-title">Voice Channel - <?php echo htmlspecialchars($group['subject']); ?></span>
      </div>

      <div class="video-grid" id="videoGrid">
        <?php foreach ($members as $index => $member): ?>
          <div class="video-tile" data-tile="<?php echo $member['id']; ?>">
            <div class="video-placeholder">
              <?php echo strtoupper(substr($member['username'], 0, 1)); ?>
            </div>
            <div class="video-name">
              <?php echo htmlspecialchars($member['username']); ?>
              <?php if ($member['id'] == $_SESSION['user_id']): ?>
                (You)
              <?php endif; ?>
              <span class="mic-status" data-mic="<?php echo $member['id']; ?>">🎤</span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="controls-bar">
        <button class="control-btn" id="micBtn" title="Mute/Unmute">
          🎤
        </button>
        <button class="control-btn" id="cameraBtn" title="Camera On/Off">
          📹
        </button>
        <button class="control-btn screen-share-btn" id="shareBtn" title="Share Screen">
          🖥️
        </button>
        <button class="control-btn" id="settingsBtn" title="Settings">
          ⚙️
        </button>
        <button class="control-btn leave-btn" id="leaveBtn" title="Leave Call">
          📞
        </button>
      </div>
    </div>

    <!-- Chat Panel -->
    <div class="chat-panel">
      <div class="chat-header">
        💬 Chat
      </div>

      <div class="chat-messages" id="chatMessages">
        <div class="message">
          <div class="message-avatar">G</div>
          <div class="message-content">
            <div class="message-header">
              <span class="message-author">GroupHub Bot</span>
              <span class="message-time"><?php echo date('g:i A'); ?></span>
            </div>
            <div class="message-text">
              Welcome to <?php echo htmlspecialchars($group['group_name']); ?>! Start collaborating with your study group.
              <?php if ($is_creator): ?>
                <br><br><strong>⚠️ Note:</strong> As the group creator, if you leave this call, the group will be permanently deleted.
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="chat-input-container">
        <input type="text" class="chat-input" id="chatInput" placeholder="Send a message...">
      </div>
    </div>
  </div>

  <script>
    const currentUserId = <?php echo $_SESSION['user_id']; ?>;
    const members = <?php echo json_encode($members); ?>;
    const isCreator = <?php echo $is_creator ? 'true' : 'false'; ?>;
    const groupId = <?php echo $group_id; ?>;
    
    // Control buttons state
    let isMuted = false;
    let isCameraOff = false;

    // Microphone control
    document.getElementById('micBtn').addEventListener('click', function() {
      isMuted = !isMuted;
      this.classList.toggle('muted-btn');
      this.textContent = isMuted ? '🔇' : '🎤';
      
      const userMicIcon = document.querySelector(`[data-mic="${currentUserId}"]`);
      if (userMicIcon) {
        userMicIcon.textContent = isMuted ? '🔇' : '🎤';
      }
      
      const userStatusIndicator = document.querySelector(`[data-avatar="${currentUserId}"] .status-indicator`);
      if (userStatusIndicator) {
        if (isMuted) {
          userStatusIndicator.classList.add('muted');
        } else {
          userStatusIndicator.classList.remove('muted');
        }
      }
      
      const userIcons = document.querySelector(`[data-icons="${currentUserId}"]`);
      if (userIcons) {
        userIcons.innerHTML = isMuted ? '<span class="icon muted">🔇</span>' : '';
      }
    });

    // Camera control
    document.getElementById('cameraBtn').addEventListener('click', function() {
      isCameraOff = !isCameraOff;
      this.classList.toggle('active');
      this.style.opacity = isCameraOff ? '0.5' : '1';
    });

    // Screen share
    document.getElementById('shareBtn').addEventListener('click', function() {
      this.classList.toggle('active');
      if (this.classList.contains('active')) {
        addChatMessage('System', 'You started sharing your screen');
      } else {
        addChatMessage('System', 'You stopped sharing your screen');
      }
    });

    // Settings
    document.getElementById('settingsBtn').addEventListener('click', function() {
      alert('Settings panel coming soon!');
    });

    // Leave call - show modal
    document.getElementById('leaveBtn').addEventListener('click', function() {
      document.getElementById('leaveModal').classList.add('show');
    });

    function closeModal() {
      document.getElementById('leaveModal').classList.remove('show');
    }

    function confirmLeave() {
      window.location.href = 'group_call.php?action=leave&id=' + groupId;
    }

    // Chat functionality
    function addChatMessage(author, text) {
      const chatMessages = document.getElementById('chatMessages');
      const now = new Date();
      const time = now.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
      
      const messageEl = document.createElement('div');
      messageEl.className = 'message';
      
      const initial = author === 'System' ? 'S' : (author === 'You' ? '<?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>' : author.charAt(0));
      
      messageEl.innerHTML = `
        <div class="message-avatar">${initial}</div>
        <div class="message-content">
          <div class="message-header">
            <span class="message-author">${author}</span>
            <span class="message-time">${time}</span>
          </div>
          <div class="message-text">${text}</div>
        </div>
      `;
      chatMessages.appendChild(messageEl);
      chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    document.getElementById('chatInput').addEventListener('keypress', function(e) {
      if (e.key === 'Enter' && this.value.trim()) {
        addChatMessage('You', this.value);
        this.value = '';
      }
    });

    // Simulate random speaking indicators
    setInterval(() => {
      members.forEach(member => {
        if (Math.random() > 0.8) {
          const tile = document.querySelector(`[data-tile="${member.id}"]`);
          const avatar = document.querySelector(`[data-avatar="${member.id}"]`);
          
          if (tile && !tile.classList.contains('speaking')) {
            tile.classList.add('speaking');
            if (avatar) avatar.classList.add('speaking');
            
            setTimeout(() => {
              tile.classList.remove('speaking');
              if (avatar) avatar.classList.remove('speaking');
            }, 2000);
          }
        }
      });
    }, 3000);

    // Close modal on ESC key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closeModal();
      }
    });

    // Warning message for creators
    if (isCreator) {
      setTimeout(() => {
        addChatMessage('System', '⚠️ Remember: As the group creator, leaving this call will permanently delete the group!');
      }, 2000);
    }
  </script>

</body>
</html>