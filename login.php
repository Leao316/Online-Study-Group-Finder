<?php
include('databases.php');
session_start();

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'leaorafael772@gmail.com'); 
define('SMTP_PASSWORD', 'fyma lere paer szqj'); 
define('FROM_EMAIL', 'leaorafael772@gmail.com');
define('FROM_NAME', 'GroupHub');
define('MULTI_ACCOUNT_EMAIL', 'leaorafael772@gmail.com');

// Define inactivity period (7 days)
define('INACTIVITY_DAYS', 7);

$error_message = "";
$show_verification = false;
$show_account_selection = false;
$user_email = "";
$user_id = 0;
$multiple_accounts = [];
$needs_reverification = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Step 3: Verify the code
    if (isset($_POST['verify_code'])) {
        $code = trim($_POST['code']);
        $user_id = intval($_POST['user_id']);
        
        $stmt = $conn->prepare("SELECT verification_token, token_expiry, username FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if (strtotime($user['token_expiry']) < time()) {
                $error_message = "Verification code has expired. Please login again to receive a new code.";
                $show_verification = false;
            } elseif ($user['verification_token'] === $code) {
                $update = $conn->prepare("UPDATE users SET is_verified = 1, verification_token = NULL, token_expiry = NULL, last_login = NOW() WHERE id = ?");
                $update->bind_param("i", $user_id);
                $update->execute();
                $update->close();
                
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $user['username'];
                
                header("Location: webpage.php");
                exit;
            } else {
                $error_message = "Invalid verification code. Please try again.";
                $show_verification = true;
            }
        }
        $stmt->close();
    }
    // Step 2: Account selected from multiple accounts
    elseif (isset($_POST['select_account'])) {
        $selected_user_id = intval($_POST['selected_user_id']);
        $password = $_POST['stored_password'];
        
        $stmt = $conn->prepare("SELECT id, username, password, is_verified, last_login FROM users WHERE id = ?");
        $stmt->bind_param("i", $selected_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // Check if user needs re-verification (inactive for 7+ days)
                $needs_reverification = false;
                if ($user['last_login']) {
                    $days_since_login = (time() - strtotime($user['last_login'])) / (60 * 60 * 24);
                    if ($days_since_login >= INACTIVITY_DAYS) {
                        $needs_reverification = true;
                    }
                }
                
                if ($user['is_verified'] == 0 || $needs_reverification) {
                    // Send verification code
                    $verification_code = sprintf("%06d", mt_rand(0, 999999));
                    $token_expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                    
                    $update = $conn->prepare("UPDATE users SET verification_token = ?, token_expiry = ? WHERE id = ?");
                    $update->bind_param("ssi", $verification_code, $token_expiry, $user['id']);
                    $update->execute();
                    $update->close();
                    
                    sendVerificationEmail($user['username'], $verification_code, $needs_reverification);
                    
                    $show_verification = true;
                    $user_id = $user['id'];
                } else {
                    // Update last login and log them in
                    $update_login = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $update_login->bind_param("i", $user['id']);
                    $update_login->execute();
                    $update_login->close();
                    
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['username'];
                    header("Location: webpage.php");
                    exit;
                }
            }
        }
        $stmt->close();
    }
    // Step 1: Initial login with email and password
    else {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        // Check if this is the multi-account email
        if ($email === MULTI_ACCOUNT_EMAIL) {
            // Get all accounts with this email
            $stmt = $conn->prepare("SELECT id, username, is_verified FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                // Verify password with first account to check if password is correct
                $temp_accounts = [];
                while ($acc = $result->fetch_assoc()) {
                    $temp_accounts[] = $acc;
                }
                
                // Check password against the first account
                $pass_check = $conn->prepare("SELECT password FROM users WHERE id = ?");
                $pass_check->bind_param("i", $temp_accounts[0]['id']);
                $pass_check->execute();
                $pass_result = $pass_check->get_result();
                $pass_data = $pass_result->fetch_assoc();
                $pass_check->close();
                
                // For multi-account email, we check password separately for each account
                $valid_accounts = [];
                foreach ($temp_accounts as $acc) {
                    $check_pass = $conn->prepare("SELECT password FROM users WHERE id = ?");
                    $check_pass->bind_param("i", $acc['id']);
                    $check_pass->execute();
                    $check_result = $check_pass->get_result();
                    $check_data = $check_result->fetch_assoc();
                    
                    if (password_verify($password, $check_data['password'])) {
                        $valid_accounts[] = $acc;
                    }
                    $check_pass->close();
                }
                
                if (count($valid_accounts) > 1) {
                    // Multiple accounts found - show selection
                    $show_account_selection = true;
                    $multiple_accounts = $valid_accounts;
                    $_SESSION['temp_password'] = $password;
                } elseif (count($valid_accounts) == 1) {
                    // Only one account matches password
                    $user = $valid_accounts[0];
                    
                    if ($user['is_verified'] == 1) {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['username'];
                        header("Location: webpage.php");
                        exit;
                    } else {
                        $verification_code = sprintf("%06d", mt_rand(0, 999999));
                        $token_expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                        
                        $update = $conn->prepare("UPDATE users SET verification_token = ?, token_expiry = ? WHERE id = ?");
                        $update->bind_param("ssi", $verification_code, $token_expiry, $user['id']);
                        $update->execute();
                        $update->close();
                        
                        sendVerificationEmail($user['username'], $verification_code);
                        
                        $show_verification = true;
                        $user_id = $user['id'];
                    }
                } else {
                    $error_message = "Invalid password!";
                }
            } else {
                $error_message = "No account found with that email.";
            }
            $stmt->close();
        } else {
            // Normal email login (single account)
            $stmt = $conn->prepare("SELECT id, username, password, is_verified FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();

                if (password_verify($password, $user['password'])) {
                    if ($user['is_verified'] == 1) {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['username'];
                        header("Location: webpage.php");
                        exit;
                    } else {
                        $verification_code = sprintf("%06d", mt_rand(0, 999999));
                        $token_expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                        
                        $update = $conn->prepare("UPDATE users SET verification_token = ?, token_expiry = ? WHERE id = ?");
                        $update->bind_param("ssi", $verification_code, $token_expiry, $user['id']);
                        $update->execute();
                        $update->close();
                        
                        sendVerificationEmail($user['username'], $verification_code);
                        
                        $show_verification = true;
                        $user_id = $user['id'];
                    }
                } else {
                    $error_message = "Invalid password! Please try again.";
                }
            } else {
                $error_message = "No account found with that email.";
            }
            $stmt->close();
        }
    }
}

function sendVerificationEmail($username, $code, $is_reverification = false) {
    if (!file_exists(__DIR__ . '/phpmailer/PHPMailer.php')) {
        return false;
    }
    
    require_once(__DIR__ . '/phpmailer/PHPMailer.php');
    require_once(__DIR__ . '/phpmailer/SMTP.php');
    require_once(__DIR__ . '/phpmailer/Exception.php');
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        
        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress(MULTI_ACCOUNT_EMAIL, $username);
        
        $subject = $is_reverification ? 'Re-verify Your GroupHub Account' : 'Your GroupHub Verification Code';
        $message_text = $is_reverification ? 
            "You haven't logged in for a while. Please verify your account again for security." :
            "Please verify your account to complete login.";
        
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #6d28d9, #06b6d4); padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .header h1 { color: white; margin: 0; }
                .content { background: #f9fafb; padding: 30px; border-radius: 0 0 10px 10px; }
                .code-box { background: white; border: 3px dashed #6d28d9; padding: 20px; text-align: center; margin: 20px 0; border-radius: 10px; }
                .code { font-size: 36px; font-weight: bold; letter-spacing: 10px; color: #6d28d9; font-family: monospace; }
                .account-badge { background: linear-gradient(135deg, #6d28d9, #06b6d4); color: white; padding: 5px 12px; border-radius: 12px; font-size: 12px; margin-top: 10px; display: inline-block; }
                .warning { background: #fef3c7; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #f59e0b; color: #92400e; }
                .security-notice { background: #dbeafe; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3b82f6; color: #1e40af; }
                .footer { text-align: center; margin-top: 20px; color: #6b7280; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>' . ($is_reverification ? 'Security Check' : 'GroupHub Verification') . '</h1>
                    <div class="account-badge">Account: ' . htmlspecialchars($username) . '</div>
                </div>
                <div class="content">
                    <h2>Hi ' . htmlspecialchars($username) . ',</h2>
                    <p>' . $message_text . '</p>
                    ' . ($is_reverification ? '<div class="security-notice"><strong>🔒 Security Notice:</strong> You haven\'t logged in for ' . INACTIVITY_DAYS . ' days. For your account security, please verify your identity.</div>' : '') . '
                    <p>Your verification code is:</p>
                    <div class="code-box">
                        <div class="code">' . $code . '</div>
                    </div>
                    <p>Enter this code on the verification page to complete your login.</p>
                    <div class="warning">
                        <strong>⚠️ IMPORTANT:</strong> This code will expire in 15 minutes. If you did not request this code, please ignore this email.
                    </div>
                </div>
                <div class="footer">
                    <p>&copy; 2025 GroupHub. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ';
        
        $mail->AltBody = "Hi $username,\n\n$message_text\n\nYour GroupHub verification code is: $code\n\nThis code will expire in 15 minutes.";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang='en'>
<head>
  <meta charset='UTF-8'>
  <meta name='viewport' content='width=device-width, initial-scale=1.0'>
  <title><?php echo $show_verification ? 'Verify Email' : ($show_account_selection ? 'Select Account' : 'Login'); ?> | GroupHub</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .password-wrapper {
      position: relative;
      width: 100%;
    }

    .password-wrapper input {
      width: 100%;
      padding-right: 40px;
    }

    .toggle-password {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      user-select: none;
      font-size: 20px;
      color: #666;
      background: none;
      border: none;
      padding: 5px;
    }

    .toggle-password:hover {
      color: #333;
    }
    
    .alert-box {
      padding: 15px 20px;
      border-radius: 10px;
      margin-bottom: 20px;
      font-weight: 500;
      animation: slideIn 0.3s ease-out;
    }
    
    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
    
    .alert-box.error {
      background: linear-gradient(135deg, #fee2e2, #fecaca);
      color: #991b1b;
      border-left: 4px solid #ef4444;
    }
    
    .alert-box.info {
      background: linear-gradient(135deg, #dbeafe, #bfdbfe);
      color: #1e40af;
      border-left: 4px solid #3b82f6;
    }
    
    .code-input {
      font-size: 24px;
      letter-spacing: 10px;
      text-align: center;
      font-family: monospace;
      font-weight: bold;
    }
    
    .verification-info {
      background: linear-gradient(135deg, #d1fae5, #a7f3d0);
      padding: 20px;
      border-radius: 10px;
      margin-bottom: 20px;
      border-left: 4px solid #10b981;
      text-align: left;
    }
    
    .verification-info h3 {
      color: #065f46;
      margin-bottom: 10px;
      font-size: 1.2rem;
    }
    
    .verification-info p {
      color: #047857;
      margin: 5px 0;
      line-height: 1.6;
    }
    
    .verification-info ul {
      margin: 10px 0 10px 20px;
      color: #047857;
    }

    .account-card {
      background: #f9fafb;
      border: 2px solid #e5e7eb;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 15px;
      cursor: pointer;
      transition: all 0.3s;
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .account-card:hover {
      border-color: #6d28d9;
      background: white;
      transform: translateY(-3px);
      box-shadow: 0 4px 12px rgba(109,40,217,0.2);
    }

    .account-card input[type="radio"] {
      width: 20px;
      height: 20px;
      cursor: pointer;
    }

    .account-avatar {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      background: linear-gradient(135deg, #6d28d9, #06b6d4);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 700;
      font-size: 1.5rem;
    }

    .account-info {
      flex: 1;
    }

    .account-name {
      font-weight: 700;
      font-size: 1.1rem;
      color: #0f1724;
      margin-bottom: 3px;
    }

    .account-status {
      font-size: 0.85rem;
      color: #6b7280;
    }

    .account-badge {
      background: linear-gradient(135deg, #10b981, #059669);
      color: white;
      padding: 4px 10px;
      border-radius: 12px;
      font-size: 0.75rem;
      font-weight: 700;
    }
  </style>
</head>
<body>
  <div class='container'>
    <?php if ($show_account_selection): ?>
      <!-- Account Selection Screen -->
      <h1>Select Your Account</h1>
      <h4>Choose which account you want to login to</h4>

      <?php if (!empty($error_message)): ?>
        <div class='alert-box error'>
          <?php echo $error_message; ?>
        </div>
      <?php endif; ?>

      <form method='POST' class='login-form'>
        <input type="hidden" name="stored_password" value="<?php echo htmlspecialchars($_SESSION['temp_password'] ?? ''); ?>">
        
        <?php foreach ($multiple_accounts as $account): ?>
          <label class="account-card">
            <input type="radio" name="selected_user_id" value="<?php echo $account['id']; ?>" required>
            <div class="account-avatar">
              <?php echo strtoupper(substr($account['username'], 0, 1)); ?>
            </div>
            <div class="account-info">
              <div class="account-name"><?php echo htmlspecialchars($account['username']); ?></div>
              <div class="account-status">
                <?php echo $account['is_verified'] ? 'Verified Account' : 'Needs Verification'; ?>
              </div>
            </div>
            <?php if ($account['is_verified']): ?>
              <span class="account-badge">✓ Verified</span>
            <?php endif; ?>
          </label>
        <?php endforeach; ?>

        <button type='submit' name='select_account'>Continue with Selected Account</button>

        <p class='small-text'><a href='login.php'>← Back to Login</a></p>
      </form>

    <?php elseif ($show_verification): ?>
      <!-- Verification Code Screen -->
      <h1>Verify Your Email</h1>
      <h4>Enter the 6-digit code sent to your email</h4>

      <div class="verification-info">
        <h3>✉️ Check Your Email</h3>
        <p>We've sent a 6-digit verification code to your email address.</p>
        <ul>
          <li>Check your inbox (and spam folder)</li>
          <li>Enter the code below</li>
          <li>Code expires in 15 minutes</li>
        </ul>
      </div>

      <?php if (!empty($error_message)): ?>
        <div class='alert-box error'>
          <?php echo $error_message; ?>
        </div>
      <?php endif; ?>

      <form method='POST' class='login-form'>
        <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
        
        <label for='code'>Verification Code</label>
        <input type='text' id='code' name='code' class='code-input' required maxlength="6" pattern="[0-9]{6}" placeholder="000000">

        <button type='submit' name='verify_code'>Verify & Login</button>

        <p class='small-text'>Didn't receive the code? <a href='login.php'>Try again</a></p>
      </form>

    <?php else: ?>
      <!-- Normal Login Screen -->
      <h1>Welcome to GroupHub</h1>
      <h4>Connect with your study partners and collaborate seamlessly!</h4>

      <?php if (!empty($error_message)): ?>
        <div class='alert-box error'>
          <?php echo $error_message; ?>
        </div>
      <?php endif; ?>

      <form method='POST' class='login-form'>
        <label for='email'>Email</label>
        <input type='email' id='email' name='email' required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">

        <label for='password'>Password</label>
        <div class="password-wrapper">
          <input type='password' id='password' name='password' required>
          <button type="button" class="toggle-password" onclick="togglePassword('password', this)">👁️</button>
        </div>

        <button type='submit'>Login</button>

        <p class='small-text'>Don't have an account? <a href='register.php'>Register here</a></p>
      </form>
    <?php endif; ?>
  </div>

  <script>
    function togglePassword(fieldId, button) {
      const field = document.getElementById(fieldId);
      if (field.type === "password") {
        field.type = "text";
        button.textContent = "🙈";
      } else {
        field.type = "password";
        button.textContent = "👁️";
      }
    }

    // Auto-format code input
    const codeInput = document.getElementById('code');
    if (codeInput) {
      codeInput.addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
      });
    }
  </script>
</body>
</html>