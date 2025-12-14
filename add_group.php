<?php
include('databases.php');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success_message = "";
$error_message = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $group_name = trim($_POST['group_name']);
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $creator_id = $_SESSION['user_id'];

    // Validate inputs
    if (empty($group_name) || empty($subject)) {
        $error_message = "Please fill in all required fields.";
    } else {
        // Set a default schedule (current timestamp)
        $schedule = date('Y-m-d H:i:s');
        
        // Insert into database
        $stmt = $conn->prepare("INSERT INTO study_groups (group_name, subject, meeting_schedule, description, creator_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $group_name, $subject, $schedule, $description, $creator_id);
        
        if ($stmt->execute()) {
            $new_group_id = $conn->insert_id;
            
            // Automatically add creator as a member
            $member_stmt = $conn->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
            $member_stmt->bind_param("ii", $new_group_id, $creator_id);
            $member_stmt->execute();
            $member_stmt->close();
            
            $stmt->close();
            $conn->close();
            
            // Redirect to the new group page
            header("Location: join_group.php?id=" . $new_group_id);
            exit();
        } else {
            $error_message = "Error creating group. Please try again.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create New Group | GroupHub</title>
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
      max-width: 700px;
      margin: 50px auto;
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

    .form-card {
      background: white;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 20px 60px rgba(0,0,0,0.2);
    }

    .form-header {
      background: linear-gradient(135deg, #6d28d9, #06b6d4);
      padding: 40px;
      color: white;
      text-align: center;
    }

    .form-header h1 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 10px;
    }

    .form-header p {
      opacity: 0.95;
      font-size: 1rem;
    }

    .form-body {
      padding: 40px;
    }

    .message {
      padding: 15px 20px;
      border-radius: 10px;
      margin-bottom: 25px;
      font-weight: 500;
    }

    .message.success {
      background: #d1fae5;
      color: #065f46;
      border-left: 4px solid #10b981;
    }

    .message.error {
      background: #fee2e2;
      color: #991b1b;
      border-left: 4px solid #ef4444;
    }

    .form-group {
      margin-bottom: 25px;
    }

    label {
      display: block;
      font-weight: 600;
      margin-bottom: 8px;
      color: #374151;
      font-size: 0.95rem;
    }

    label .required {
      color: #ef4444;
    }

    input[type="text"],
    textarea {
      width: 100%;
      padding: 12px 15px;
      border: 2px solid #e5e7eb;
      border-radius: 10px;
      font-size: 1rem;
      font-family: 'Inter', sans-serif;
      outline: none;
      transition: all 0.2s;
    }

    input:focus,
    textarea:focus {
      border-color: #6d28d9;
      box-shadow: 0 0 5px rgba(109,40,217,0.2);
    }

    textarea {
      resize: vertical;
      min-height: 120px;
    }

    .hint {
      font-size: 0.85rem;
      color: #6b7280;
      margin-top: 5px;
    }

    .button-group {
      display: flex;
      gap: 15px;
      margin-top: 30px;
    }

    .btn {
      flex: 1;
      padding: 15px 30px;
      border: none;
      border-radius: 12px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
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

    .btn-secondary {
      background: #e5e7eb;
      color: #374151;
    }

    .btn-secondary:hover {
      background: #d1d5db;
    }

    @media (max-width: 768px) {
      .container {
        margin: 20px auto;
      }

      .form-header {
        padding: 30px 20px;
      }

      .form-header h1 {
        font-size: 1.5rem;
      }

      .form-body {
        padding: 25px 20px;
      }

      .button-group {
        flex-direction: column;
      }
    }
  </style>
</head>
<body>

  <div class="container">
    <a href="<?php echo isset($_SESSION['came_from_my_groups']) ? 'my_groups.php' : 'webpage.php'; ?>" class="back-link">← Back to Groups</a>

    <div class="form-card">
      <div class="form-header">
        <h1>✨ Create New Study Group</h1>
        <p>Start your collaborative learning journey today!</p>
      </div>

      <div class="form-body">
        <?php if (!empty($success_message)): ?>
          <div class="message success">
            <?php echo $success_message; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
          <div class="message error">
            <?php echo $error_message; ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="">
          <div class="form-group">
            <label for="group_name">
              Group Name <span class="required">*</span>
            </label>
            <input 
              type="text" 
              id="group_name" 
              name="group_name" 
              placeholder="e.g., Advanced Calculus Study Squad"
              required
              maxlength="100"
            >
            <div class="hint">Choose a clear, descriptive name for your study group</div>
          </div>

          <div class="form-group">
            <label for="subject">
              Subject <span class="required">*</span>
            </label>
            <input 
              type="text" 
              id="subject" 
              name="subject" 
              placeholder="e.g., Mathematics, Computer Science, Biology"
              required
              maxlength="100"
            >
            <div class="hint">What subject or topic will your group focus on?</div>
          </div>

          <div class="form-group">
            <label for="description">
              Description (Optional)
            </label>
            <textarea 
              id="description" 
              name="description" 
              placeholder="Describe your study group's goals, topics to cover, and what members can expect..."
              maxlength="500"
            ></textarea>
            <div class="hint">Help others understand what your group is about (max 500 characters)</div>
          </div>

          <div class="button-group">
            <button type="submit" class="btn btn-primary">
              🚀 Create Group
            </button>
            <a href="webpage.php" class="btn btn-secondary">
              Cancel
            </a>
          </div>
        </form>
      </div>
    </div>
  </div>

</body>
</html>

<?php
$conn->close();
?>