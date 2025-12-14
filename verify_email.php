<?php
include('databases.php');
session_start();

$status = 'processing';
$message = '';
$title = '';

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Check if token exists and is not expired
    $stmt = $conn->prepare("SELECT id, username, email, is_verified, token_expiry FROM users WHERE verification_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Check if already verified
        if ($user['is_verified'] == 1) {
            $status = 'already_verified';
            $title = 'Already Verified';
            $message = 'Your email has already been verified. You can now log in to your account.';
        } 
        // Check if token expired
        elseif (strtotime($user['token_expiry']) < time()) {
            $status = 'expired';
            $title = 'Link Expired';
            $message = 'This verification link has expired. Please register again or contact support.';
        } 
        // Verify the account
        else {
            $update_stmt = $conn->prepare("UPDATE users SET is_verified = 1, verification_token = NULL, token_expiry = NULL WHERE id = ?");
            $update_stmt->bind_param("i", $user['id']);
            
            if ($update_stmt->execute()) {
                $status = 'success';
                $title = 'Email Verified!';
                $message = 'Congratulations! Your email has been successfully verified. You can now log in to your GroupHub account.';
            } else {
                $status = 'error';
                $title = 'Verification Failed';
                $message = 'An error occurred while verifying your email. Please try again or contact support.';
            }
            
            $update_stmt->close();
        }
    } else {
        $status = 'invalid';
        $title = 'Invalid Link';
        $message = 'This verification link is invalid. Please check your email or register again.';
    }
    
    $stmt->close();
} else {
    $status = 'no_token';
    $title = 'No Token';
    $message = 'No verification token provided. Please check your email for the verification link.';
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> | GroupHub</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 24px;
            padding: 60px;
            max-width: 600px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .icon {
            font-size: 100px;
            margin-bottom: 25px;
            animation: bounce 1s ease-in-out;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
        
        h1 {
            font-size: 2.5rem;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #6d28d9, #06b6d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        p {
            color: #6b7280;
            font-size: 1.1rem;
            line-height: 1.8;
            margin-bottom: 30px;
        }
        
        .status-box {
            padding: 25px;
            border-radius: 12px;
            margin: 30px 0;
        }
        
        .status-box.success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            border-left: 4px solid #10b981;
        }
        
        .status-box.error,
        .status-box.expired,
        .status-box.invalid,
        .status-box.no_token {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            border-left: 4px solid #ef4444;
        }
        
        .status-box.already_verified {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border-left: 4px solid #f59e0b;
        }
        
        .status-box h3 {
            margin-bottom: 10px;
            font-size: 1.3rem;
        }
        
        .status-box.success h3 { color: #065f46; }
        .status-box.error h3,
        .status-box.expired h3,
        .status-box.invalid h3,
        .status-box.no_token h3 { color: #991b1b; }
        .status-box.already_verified h3 { color: #92400e; }
        
        .status-box p {
            margin: 0;
        }
        
        .status-box.success p { color: #047857; }
        .status-box.error p,
        .status-box.expired p,
        .status-box.invalid p,
        .status-box.no_token p { color: #b91c1c; }
        .status-box.already_verified p { color: #b45309; }
        
        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 15px 35px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #6d28d9, #06b6d4);
            color: white;
            box-shadow: 0 4px 15px rgba(109,40,217,0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(109,40,217,0.5);
        }
        
        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }
        
        .btn-secondary:hover {
            background: #d1d5db;
        }
        
        @media (max-width: 600px) {
            .container {
                padding: 40px 30px;
            }
            
            h1 {
                font-size: 2rem;
            }
            
            .icon {
                font-size: 80px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($status == 'success'): ?>
            <div class="icon">✅</div>
        <?php elseif ($status == 'already_verified'): ?>
            <div class="icon">✔️</div>
        <?php else: ?>
            <div class="icon">❌</div>
        <?php endif; ?>
        
        <h1><?php echo htmlspecialchars($title); ?></h1>
        
        <div class="status-box <?php echo $status; ?>">
            <h3><?php echo $title; ?></h3>
            <p><?php echo htmlspecialchars($message); ?></p>
        </div>
        
        <div class="btn-group">
            <?php if ($status == 'success' || $status == 'already_verified'): ?>
                <a href="login.php" class="btn btn-primary">
                    🔐 Login Now
                </a>
                <a href="webpage.php" class="btn btn-secondary">
                    🏠 Go to Home
                </a>
            <?php else: ?>
                <a href="register.php" class="btn btn-primary">
                    📝 Register Again
                </a>
                <a href="login.php" class="btn btn-secondary">
                    🔐 Back to Login
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>