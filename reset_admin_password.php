<?php
/**
 * Admin Password Reset Script
 * Run this file to reset admin316 password back to: admin316
 * Then delete this file for security
 */

include('databases.php');

// New password
$new_password = 'admin316';
$admin_username = 'admin316';

// Hash the new password
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// Check if admin exists
$check = $conn->prepare("SELECT id, email FROM users WHERE username = ?");
$check->bind_param("s", $admin_username);
$check->execute();
$result = $check->get_result();

if ($result->num_rows == 0) {
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Admin Not Found</title>
        <style>
            body {
                font-family: 'Inter', sans-serif;
                background: linear-gradient(135deg, #6d28d9, #06b6d4);
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                margin: 0;
            }
            .message-box {
                background: white;
                padding: 40px;
                border-radius: 16px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.2);
                text-align: center;
                max-width: 500px;
            }
            h1 {
                color: #ef4444;
                margin-bottom: 20px;
            }
            p {
                color: #374151;
                margin-bottom: 20px;
                line-height: 1.6;
            }
            .error {
                background: #fee2e2;
                padding: 15px;
                border-radius: 8px;
                margin: 20px 0;
                color: #991b1b;
                border-left: 4px solid #ef4444;
            }
            a {
                display: inline-block;
                background: linear-gradient(90deg, #6d28d9, #06b6d4);
                color: white;
                padding: 12px 24px;
                border-radius: 8px;
                text-decoration: none;
                font-weight: 600;
                margin-top: 10px;
            }
        </style>
    </head>
    <body>
        <div class='message-box'>
            <h1>❌ Admin Account Not Found</h1>
            <div class='error'>
                The admin316 account doesn't exist in the database.
            </div>
            <p>You need to create the admin account first.</p>
            <a href='create_admin.php'>Create Admin Account</a>
        </div>
    </body>
    </html>";
    $check->close();
    $conn->close();
    exit();
}

$admin_data = $result->fetch_assoc();
$check->close();

// Update the password
$update = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
$update->bind_param("ss", $hashed_password, $admin_username);

if ($update->execute()) {
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Password Reset Successful</title>
        <style>
            body {
                font-family: 'Inter', sans-serif;
                background: linear-gradient(135deg, #6d28d9, #06b6d4);
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                margin: 0;
            }
            .message-box {
                background: white;
                padding: 40px;
                border-radius: 16px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.2);
                text-align: center;
                max-width: 500px;
            }
            h1 {
                color: #10b981;
                margin-bottom: 20px;
                font-size: 2rem;
            }
            .success-icon {
                font-size: 4rem;
                margin-bottom: 20px;
            }
            p {
                color: #374151;
                margin-bottom: 20px;
                line-height: 1.6;
            }
            .credentials {
                background: #f3f4f6;
                padding: 20px;
                border-radius: 8px;
                margin: 20px 0;
                border-left: 4px solid #10b981;
            }
            .credential-item {
                margin: 10px 0;
                text-align: left;
            }
            .credential-label {
                font-weight: 600;
                color: #6b7280;
                font-size: 0.9rem;
            }
            .credential-value {
                font-size: 1.1rem;
                color: #0f1724;
                font-family: monospace;
                background: white;
                padding: 8px 12px;
                border-radius: 4px;
                margin-top: 5px;
            }
            .warning {
                background: #fef3c7;
                padding: 15px;
                border-radius: 8px;
                color: #92400e;
                margin: 20px 0;
                border-left: 4px solid #f59e0b;
            }
            a {
                display: inline-block;
                background: linear-gradient(90deg, #6d28d9, #06b6d4);
                color: white;
                padding: 12px 24px;
                border-radius: 8px;
                text-decoration: none;
                font-weight: 600;
                margin-top: 10px;
                transition: all 0.2s;
            }
            a:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 14px rgba(109,40,217,0.25);
            }
        </style>
    </head>
    <body>
        <div class='message-box'>
            <div class='success-icon'>✅</div>
            <h1>Password Reset Successful!</h1>
            
            <p>Your admin password has been successfully reset.</p>
            
            <div class='credentials'>
                <div class='credential-item'>
                    <div class='credential-label'>Username</div>
                    <div class='credential-value'>admin316</div>
                </div>
                <div class='credential-item'>
                    <div class='credential-label'>New Password</div>
                    <div class='credential-value'>admin316</div>
                </div>
                <div class='credential-item'>
                    <div class='credential-label'>Email</div>
                    <div class='credential-value'>" . htmlspecialchars($admin_data['email']) . "</div>
                </div>
            </div>
            
            <div class='warning'>
                <strong>⚠️ IMPORTANT SECURITY STEP:</strong><br>
                Delete the file <code>reset_admin_password.php</code> from your server immediately!
            </div>
            
            <p>You can now login with the reset credentials.</p>
            
            <a href='login.php'>Login Now</a>
            <a href='dashboard.php' style='background: #e5e7eb; color: #374151; margin-left: 10px;'>Go to Dashboard</a>
        </div>
    </body>
    </html>";
} else {
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Error Resetting Password</title>
        <style>
            body {
                font-family: 'Inter', sans-serif;
                background: linear-gradient(135deg, #6d28d9, #06b6d4);
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                margin: 0;
            }
            .message-box {
                background: white;
                padding: 40px;
                border-radius: 16px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.2);
                text-align: center;
                max-width: 500px;
            }
            h1 {
                color: #ef4444;
                margin-bottom: 20px;
            }
            .error {
                background: #fee2e2;
                padding: 15px;
                border-radius: 8px;
                margin: 20px 0;
                color: #991b1b;
                border-left: 4px solid #ef4444;
                text-align: left;
            }
            p {
                color: #374151;
                margin-bottom: 20px;
            }
        </style>
    </head>
    <body>
        <div class='message-box'>
            <h1>❌ Error Resetting Password</h1>
            <div class='error'>
                <strong>Database Error:</strong><br>
                " . $conn->error . "
            </div>
            <p>Please check your database connection and try again.</p>
        </div>
    </body>
    </html>";
}

$update->close();
$conn->close();
?>