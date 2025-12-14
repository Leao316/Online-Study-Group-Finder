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
    $reported_user_id = intval($_POST['reported_user_id']);
    $report_reason = trim($_POST['report_reason']);
    $report_details = trim($_POST['report_details']);
    $reporter_id = $_SESSION['user_id'];
    
    // Validate
    if (empty($reported_user_id) || empty($report_reason) || empty($report_details)) {
        $error_message = "Please fill in all fields.";
    } elseif ($reported_user_id == $reporter_id) {
        $error_message = "You cannot report yourself.";
    } else {
        // Insert report
        $stmt = $conn->prepare("INSERT INTO user_reports (reporter_id, reported_user_id, report_reason, report_details) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $reporter_id, $reported_user_id, $report_reason, $report_details);
        
        if ($stmt->execute()) {
            $success_message = "Report submitted successfully. Admin will review it shortly.";
        } else {
            $error_message = "Error submitting report. Please try again.";
        }
        $stmt->close();
    }
}

// Get all users for dropdown (exclude current user)
$users_query = $conn->prepare("SELECT id, username, email FROM users WHERE id != ? ORDER BY username ASC");
$users_query->bind_param("i", $_SESSION['user_id']);
$users_query->execute();
$users_result = $users_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Report User | GroupHub</title>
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
      background: linear-gradient(135deg, #ef4444, #dc2626);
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

    select, textarea {
      width: 100%;
      padding: 12px 15px;
      border: 2px solid #e5e7eb;
      border-radius: 10px;
      font-size: 1rem;
      font-family: 'Inter', sans-serif;
      outline: none;
      transition: all 0.2s;
    }

    select:focus, textarea:focus {
      border-color: #ef4444;
      box-shadow: 0 0 5px rgba(239,68,68,0.2);
    }

    textarea {
      resize: vertical;
      min-height: 150px;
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
      background: linear-gradient(90deg, #ef4444, #dc2626);
      color: white;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(239, 68, 68, 0.3);
    }

    .btn-secondary {
      background: #e5e7eb;
      color: #374151;
    }

    .btn-secondary:hover {
      background: #d1d5db;
    }

    .warning-box {
      background: #fef3c7;
      border-left: 4px solid #f59e0b;
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 25px;
      color: #92400e;
    }

    .warning-box strong {
      display: block;
      margin-bottom: 5px;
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
    <a href="webpage.php" class="back-link">← Back to Home</a>

    <div class="form-card">
      <div class="form-header">
        <h1>🚨 Report User</h1>
        <p>Help us maintain a safe and respectful community</p>
      </div>

      <div class="form-body">
        <div class="warning-box">
          <strong>⚠️ Important:</strong>
          False reports may result in action against your account. Only report genuine violations of community guidelines.
        </div>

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
            <label for="reported_user_id">
              Select User to Report <span class="required">*</span>
            </label>
            <select id="reported_user_id" name="reported_user_id" required>
              <option value="">-- Choose a user --</option>
              <?php while ($user = $users_result->fetch_assoc()): ?>
                <option value="<?php echo $user['id']; ?>">
                  <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                </option>
              <?php endwhile; ?>
            </select>
            <div class="hint">Select the user you want to report</div>
          </div>

          <div class="form-group">
            <label for="report_reason">
              Reason for Report <span class="required">*</span>
            </label>
            <select id="report_reason" name="report_reason" required>
              <option value="">-- Select a reason --</option>
              <option value="Spam">Spam</option>
              <option value="Harassment">Harassment or Bullying</option>
              <option value="Inappropriate Content">Inappropriate Content</option>
              <option value="Hate Speech">Hate Speech</option>
              <option value="Impersonation">Impersonation</option>
              <option value="Scam">Scam or Fraud</option>
              <option value="Other">Other</option>
            </select>
            <div class="hint">What type of violation is this?</div>
          </div>

          <div class="form-group">
            <label for="report_details">
              Details <span class="required">*</span>
            </label>
            <textarea 
              id="report_details" 
              name="report_details" 
              placeholder="Please provide specific details about the incident. Include what happened, when it happened, and any other relevant information..."
              required
              maxlength="1000"
            ></textarea>
            <div class="hint">Be as specific as possible (max 1000 characters)</div>
          </div>

          <div class="button-group">
            <button type="submit" class="btn btn-primary">
              📝 Submit Report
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
$users_query->close();
$conn->close();
?>