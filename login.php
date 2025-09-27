<?php
// Include database connection
require_once 'database.php';

$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'register') {
            // Registration form submitted
            $studentname = sanitize_input($_POST['studentname']);
            $email = sanitize_input($_POST['email']);
            $password = sanitize_input($_POST['password']);
            $confirm_password = sanitize_input($_POST['confirm_password']);
            
            // Validate password match
            if ($password !== $confirm_password) {
                $message = "Passwords do not match!";
                $message_type = 'error';
            } else {
                $result = register_user($conn, $studentname, $email, $password);
                $message = $result['message'];
                $message_type = $result['success'] ? 'success' : 'error';
            }
            
        } elseif ($_POST['action'] == 'login') {
            // Login form submitted
            $studentname = sanitize_input($_POST['login_studentname']);
            $password = sanitize_input($_POST['login_password']);
            
            $result = login_user($conn, $studentname, $password);
            $message = $result['message'];
            $message_type = $result['success'] ? 'success' : 'error';
            
            if ($result['success']) {
                // Start session and redirect to dashboard
                session_start();
                $_SESSION['studentname'] = $result['user']['studentname'];
                $_SESSION['email'] = $result['user']['email'];
                $_SESSION['registry_date'] = $result['user']['registry_date'];
                header("Location: announcements.php");
                exit();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IETI College - Authentication</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Message Display -->
    <?php if (!empty($message)): ?>
        <div class="message <?php echo $message_type; ?>">
            <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="container">
        <!-- Left Panel - Login -->
        <div class="panel left-panel">
            <div class="content">
                <div class="logo">
                    <h2>IETI COLLEGE OF SCIENCE AND TECHNOLOGY, INC</h2>
                </div>
                <h3>Welcome Back!</h3>
                <p>To keep connected with us please login with your personal info</p>
                
                <!-- Login Button -->
                <button class="btn btn-outline" id="signInBtn">SIGN IN</button>
            </div>
            <div class="decorative-shapes">
                <div class="shape diamond"></div>
                <div class="shape triangle"></div>
            </div>
        </div>

        <!-- Right Panel - Register -->
        <div class="panel right-panel">
            <div class="content">
                <h3>Create Account</h3>
                
                <!-- Social Login Buttons -->
                <div class="social-login">
                    <button class="social-btn facebook">
                        <i class="fab fa-facebook-f"></i>
                    </button>
                    <button class="social-btn google">
                        <i class="fab fa-google-plus-g"></i>
                    </button>
                    <button class="social-btn linkedin">
                        <i class="fab fa-linkedin-in"></i>
                    </button>
                </div>
                
                <p class="divider">or register with your information:</p>
                
                <!-- Registration Form -->
                <form method="POST" action="" class="auth-form" id="registerForm">
                    <input type="hidden" name="action" value="register">
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" name="studentname" placeholder="Student Name" required>
                    </div>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" placeholder="Email Address" required>
                    </div>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" placeholder="Password" required>
                    </div>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                    </div>
                    <button type="submit" class="btn btn-filled">SIGN UP</button>
                </form>
            </div>
            <div class="decorative-shapes">
                <div class="shape red-triangle"></div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>