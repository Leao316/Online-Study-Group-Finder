<?php
/**
 * Registration with Immediate Email Verification
 */

include "databases.php";

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'leaorafael772@gmail.com'); 
define('SMTP_PASSWORD', 'fyma lere paer szqj'); 
define('FROM_EMAIL', 'leaorafael772@gmail.com');
define('FROM_NAME', 'GroupHub');
define('MULTI_ACCOUNT_EMAIL', 'leaorafael772@gmail.com');

$success_message = "";
$error_message = "";
$show_verification = false;
$registered_username = "";
$registered_user_id = 0;

// Handle verification code submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verify_code'])) {
    $code = trim($_POST['code']);
    $user_id = intval($_POST['user_id']);
    
    $stmt = $conn->prepare("SELECT verification_token, token_expiry, username FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if (strtotime($user['token_expiry']) < time()) {
            $error_message = "Verification code has expired. Please register again.";
            $show_verification = false;
        } elseif ($user['verification_token'] === $code) {
            // Mark as verified
            $update = $conn->prepare("UPDATE users SET is_verified = 1, verification_token = NULL, token_expiry = NULL WHERE id = ?");
            $update->bind_param("i", $user_id);
            $update->execute();
            $update->close();
            
            $success_message = "✅ Account verified successfully! You can now login.";
            $show_verification = false;
        } else {
            $error_message = "Invalid verification code. Please try again.";
            $show_verification = true;
            $registered_user_id = $user_id;
        }
    }
    $stmt->close();
}
// Handle registration
elseif ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['verify_code'])) {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if ($password !== $confirm_password) {
        $error_message = "Passwords do not match!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Check if username already exists
        $check_username = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $check_username->bind_param("s", $name);
        $check_username->execute();
        $username_result = $check_username->get_result();

        if ($username_result->num_rows > 0) {
            $error_message = "Username already taken!";
        } else {
            // Special handling for multi-account email
            if ($email === MULTI_ACCOUNT_EMAIL) {
                // Allow multiple accounts with this email
                $verification_code = sprintf("%06d", mt_rand(0, 999999));
                $token_expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                
                $stmt = $conn->prepare("INSERT INTO users (username, email, password, verification_token, token_expiry, is_verified, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
                $stmt->bind_param("sssss", $name, $email, $hashed_password, $verification_code, $token_expiry);

                if ($stmt->execute()) {
                    $registered_user_id = $conn->insert_id;
                    $registered_username = $name;
                    
                    // Send verification email
                    if (sendVerificationEmail($email, $name, $verification_code)) {
                        $show_verification = true;
                    } else {
                        $error_message = "Registration successful but failed to send verification email. Please contact support.";
                    }
                } else {
                    $error_message = "Registration failed! Error: " . $stmt->error;
                }
                $stmt->close();
            } else {
                // Normal email - check if it's already registered
                $check_email = $conn->prepare("SELECT * FROM users WHERE email = ?");
                $check_email->bind_param("s", $email);
                $check_email->execute();
                $email_result = $check_email->get_result();

                if ($email_result->num_rows > 0) {
                    $error_message = "Email already registered!";
                } else {
                    // Generate verification code
                    $verification_code = sprintf("%06d", mt_rand(0, 999999));
                    $token_expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                    
                    $stmt = $conn->prepare("INSERT INTO users (username, email, password, verification_token, token_expiry, is_verified, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
                    $stmt->bind_param("sssss", $name, $email, $hashed_password, $verification_code, $token_expiry);

                    if ($stmt->execute()) {
                        $registered_user_id = $conn->insert_id;
                        $registered_username = $name;
                        
                        // Send verification email
                        if (sendVerificationEmail($email, $name, $verification_code)) {
                            $show_verification = true;
                        } else {
                            $error_message = "Registration successful but failed to send verification email. Please contact support.";
                        }
                    } else {
                        $error_message = "Registration failed! Error: " . $stmt->error;
                    }
                    $stmt->close();
                }
                $check_email->close();
            }
        }
        $check_username->close();
    }
}

function sendVerificationEmail($to_email, $username, $code) {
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
        $mail->addAddress($to_email, $username);
        
        $mail->isHTML(true);
        $mail->Subject = 'Verify Your GroupHub Account';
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
                .warning { background: #fef3c7; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #f59e0b; color: #92400e; }
                .footer { text-align: center; margin-top: 20px; color: #6b7280; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Welcome to GroupHub!</h1>
                </div>
                <div class="content">
                    <h2>Hi ' . htmlspecialchars($username) . ',</h2>
                    <p>Thank you for registering! Please verify your account with this code:</p>
                    <div class="code-box">
                        <div class="code">' . $code . '</div>
                    </div>
                    <p>Enter this code on the verification page to activate your account.</p>
                    <div class="warning">
                        <strong>⚠️ IMPORTANT:</strong> This code will expire in 15 minutes.
                    </div>
                </div>
                <div class="footer">
                    <p>&copy; 2025 GroupHub. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ';
        
        $mail->AltBody = "Hi $username,\n\nYour GroupHub verification code is: $code\n\nThis code will expire in 15 minutes.";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $show_verification ? 'Verify Email' : 'Register'; ?> | GroupHub</title>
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
    
    .alert-box.success {
      background: linear-gradient(135deg, #d1fae5, #a7f3d0);
      color: #065f46;
      border-left: 4px solid #10b981;
    }
    
    .alert-box.error {
      background: linear-gradient(135deg, #fee2e2, #fecaca);
      color: #991b1b;
      border-left: 4px solid #ef4444;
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
  </style>
</head>

<body>

  <div class="container">
    <?php if ($show_verification): ?>
      <!-- Verification Screen -->
      <h1>Verify Your <span class="gradient-text">Email</span></h1>
      <h4>Enter the 6-digit code we sent to your email</h4>

      <div class="verification-info">
        <h3>✉️ Check Your Email</h3>
        <p>We've sent a verification code to your email address.</p>
        <ul>
          <li>Check your inbox for <strong><?php echo htmlspecialchars($registered_username); ?></strong></li>
          <li>Enter the 6-digit code below</li>
          <li>Code expires in 15 minutes</li>
        </ul>
      </div>

      <?php if (!empty($error_message)): ?>
        <div class="alert-box error">
          <?php echo $error_message; ?>
        </div>
      <?php endif; ?>

      <form method="POST" class="register-form">
        <input type="hidden" name="user_id" value="<?php echo $registered_user_id; ?>">
        
        <label for="code">Verification Code</label>
        <input type="text" id="code" name="code" class="code-input" required maxlength="6" pattern="[0-9]{6}" placeholder="000000" autofocus>

        <button type="submit" name="verify_code">Verify Account</button>

        <p class="small-text">Didn't receive the code? <a href="register.php">Register again</a></p>
      </form>

    <?php else: ?>
      <!-- Registration Screen -->
      <h1>Welcome to <span class="gradient-text">GroupHub</span></h1>
      <h4>Find study partners and groupmates who share your learning goals – 
        <span class="accent">connect, collaborate, and grow with groups that fit your vibe.</span>
      </h4>

      <?php if (!empty($success_message)): ?>
        <div class="alert-box success">
          <?php echo $success_message; ?>
          <br><a href="login.php" style="color: #065f46; font-weight: 700; text-decoration: underline;">Click here to login</a>
        </div>
      <?php endif; ?>

      <?php if (!empty($error_message)): ?>
        <div class="alert-box error">
          <?php echo $error_message; ?>
        </div>
      <?php endif; ?>

      <form method="POST" class="register-form">
        <label for="fullname">Full Name / Username</label>
        <input type="text" id="fullname" name="name" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <label for="password">Password</label>
        <div class="password-wrapper">
          <input type="password" id="password" name="password" required>
          <button type="button" class="toggle-password" onclick="togglePassword('password', this)">👁️</button>
        </div>

        <label for="confirm_password">Confirm Password</label>
        <div class="password-wrapper">
          <input type="password" id="confirm_password" name="confirm_password" required>
          <button type="button" class="toggle-password" onclick="togglePassword('confirm_password', this)">👁️</button>
        </div>

        <button type="submit">Join Now</button>

        <p class="small-text">Already have an account? <a href="login.php">Login here</a></p>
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