<?php
/**
 * One-time Admin User Creation Script
 * Run this file once to create the admin316 user
 * Then delete this file for security
 */

include('databases.php');

// Admin credentials
$admin_username = 'admin316';
$admin_password = 'admin316';
$admin_email = 'admin@grouphub.com';

// Hash the password
$hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);

// Check if admin already exists
$check = $conn->prepare("SELECT id FROM users WHERE username = ?");
$check->bind_param("s", $admin_username);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Admin Already Exists</title>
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
                color: #f59e0b;
                margin-bottom: 20px;
            }
            p {
                color: #374151;
                margin-bottom: 20px;
                line-height: 1.6;
            }
            .info {
                background: #fef3c7;
                padding: 15px;
                border-radius: 8px;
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
            }
        </style>
    </head>
    <body>
        <div class='message-box'>
            <h1>⚠️ Admin User Already Exists</h1>
            <div class='info'>
                <strong>Username:</strong> admin316<br>
                <strong>Email:</strong> admin@grouphub.com
            </div>
            <p>The admin account is already set up. You can now login with the admin credentials.</p>
            <p><strong>For security, please delete this file (create_admin.php) from your server.</strong></p>
            <a href='login.php'>Go to Login</a>
            <a href='dashboard.php' style='background: #e5e7eb; color: #374151; margin-left: 10px;'>Admin Dashboard</a>
        </div>
    </body>
    </html>";
    $check->close();
    $conn->close();
    exit();
}

$check->close();

// Create admin user
$stmt = $conn->prepare("INSERT INTO users (username, email, password, created_at) VALUES (?, ?, ?, NOW())");
$stmt->bind_param("sss", $admin_username, $admin_email, $hashed_password);

if ($stmt->execute()) {
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Admin Created Successfully</title>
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
                border-left: 4px solid #6d28d9;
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
                background: #fee2e2;
                padding: 15px;
                border-radius: 8px;
                color: #991b1b;
                margin: 20px 0;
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
            <h1>✅ Admin User Created Successfully!</h1>
            
            <div class='credentials'>
                <div class='credential-item'>
                    <div class='credential-label'>Username</div>
                    <div class='credential-value'>admin316</div>
                </div>
                <div class='credential-item'>
                    <div class='credential-label'>Password</div>
                    <div class='credential-value'>admin316</div>
                </div>
                <div class='credential-item'>
                    <div class='credential-label'>Email</div>
                    <div class='credential-value'>admin@grouphub.com</div>
                </div>
            </div>
            
            <div class='warning'>
                <strong>⚠️ IMPORTANT SECURITY STEP:</strong><br>
                Please delete the file <code>create_admin.php</code> from your server immediately after noting down these credentials!
            </div>
            
            <p>You can now login with these credentials to access the Admin Dashboard and Reports.</p>
            
            <a href='login.php'>Login Now</a>
        </div>
    </body>
    </html>";
} else {
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Error Creating Admin</title>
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
            }
            .error {
                background: #fee2e2;
                padding: 15px;
                border-radius: 8px;
                margin: 20px 0;
                color: #991b1b;
                border-left: 4px solid #ef4444;
            }
        </style>
    </head>
    <body>
        <div class='message-box'>
            <h1>❌ Error Creating Admin</h1>
            <div class='error'>
                " . $conn->error . "
            </div>
            <p>Please check your database connection and try again.</p>
        </div>
    </body>
    </html>";
}

$stmt->close();
$conn->close();
?>