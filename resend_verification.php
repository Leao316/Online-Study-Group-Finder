<?php
include('databases.php');

// Email Configuration - Same as register.php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'leaorafael772@gmail.com'); 
define('SMTP_PASSWORD', 'fyma lere paer szqj'); 
define('FROM_EMAIL', 'leaorafael772@gmail.com');
define('FROM_NAME', 'GroupHub');


$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    
    // Check if user exists and is not verified
    $stmt = $conn->prepare("SELECT id, username, is_verified FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if ($user['is_verified'] == 1) {
            $message = "This email is already verified. You can log in now.";
            $message_type = "info";
        } else {
            // Generate new verification token
            $verification_token = bin2hex(random_bytes(32));
            $token_expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            // Update token
            $update_stmt = $conn->prepare("UPDATE users SET verification_token = ?, token_expiry = ? WHERE id = ?");
            $update_stmt->bind_param("ssi", $verification_token, $token_expiry, $user['id']);
            $update_stmt->execute();
            $update_stmt->close();
            
            // Send verification email
            $email_sent = sendVerificationEmail($email, $user['username'], $verification_token);
            
            if ($email_sent) {
                $message = "Verification email has been resent! Please check your inbox.";
                $message_type = "success";
            } else {
                $message = "Failed to send verification email. Please try again later.";
                $message_type = "error";
            }
        }
    } else {
        $message = "No account found with this email address.";
        $message_type = "error";
    }
    
    $stmt->close();
}

function sendVerificationEmail($to_email, $username, $token) {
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
        
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $domain = $_SERVER['HTTP_HOST'];
        $verification_link = $protocol . "://" . $domain . dirname($_SERVER['PHP_SELF']) . "/verify_email.php?token=" . $token;
        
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
                .button { display: inline-block; background: linear-gradient(135deg, #6d28d9, #06b6d4); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; margin: 20px 0; font-weight: bold; }
                .footer { text-align: center; margin-top: 20px; color: #6b7280; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Verify Your Email</h1>
                </div>
                <div class="content">
                    <h2>Hi ' . htmlspecialchars($username) . ',</h2>
                    <p>We received a request to resend your verification email. Please verify your email address to complete your registration.</p>
                    <p style="text-align: center;">
                        <a href="' . $verification_link . '" class="button">Verify Email Address</a>
                    </p>
                    <p>Or copy and paste this link in your browser:</p>
                    <p style="word-break: break-all; background: white; padding: 10px; border-radius: 5px;">' . $verification_link . '</p>
                    <p><strong>This link will expire in 24 hours.</strong></p>
                </div>
                <div class="footer">
                    <p>&copy; 2025 GroupHub. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ';
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resend Verification | GroupHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .message-box {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .message-box.success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border-left: 4px solid #10b981;
        }
        
        .message-box.error {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }
        
        .message-box.info {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #1e40af;
            border-left: 4px solid #3b82f6;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Resend <span class="gradient-text">Verification Email</span></h1>
        <h4>Enter your email address to receive a new verification link</h4>
        
        <?php if (!empty($message)): ?>
            <div class="message-box <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="register-form">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required placeholder="Enter your registered email">
            
            <button type="submit">Resend Verification Email</button>
            
            <p class="small-text">
                Remember your password? <a href="login.php">Back to Login</a>
            </p>
        </form>
    </div>
</body>
</html>