<?php
// filepath: c:\xampp\htdocs\lawconnect\forgot_password.php
session_start();
include 'includes/config.php';
include 'includes/functions.php';

if (isset($_POST['forgot_password'])) {
    $email = $_POST['email'];

    // Validate input
    if (empty($email)) {
        $_SESSION['error'] = "Please enter your email address.";
        header("Location: forgot_password.php");
        exit();
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email format.";
        header("Location: forgot_password.php");
        exit();
    }

    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION['error'] = "Email address not found.";
        header("Location: forgot_password.php");
        exit();
    }

    // Generate a unique token
    $token = bin2hex(random_bytes(32));

    // Store the token in the database (you'll need a 'password_reset_token' column in your 'users' table)
    $stmt = $pdo->prepare("UPDATE users SET password_reset_token = ?, reset_token_expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE email = ?");
    $stmt->execute([$token, $email]);

    // Create a password reset link
    $reset_link = "http://localhost/lawconnect/reset_password.php?token=" . $token; // Adjust the URL

    // Send the email
    $subject = "Password Reset Request";
    $message = "Please click on the following link to reset your password:\n\n" . $reset_link;

    if (sendEmailNotification($email, $subject, $message)) {
        $_SESSION['success'] = "A password reset link has been sent to your email address.";
        header("Location: forgot_password.php");
        exit();
    } else {
        $_SESSION['error'] = "Failed to send password reset email. Please try again later.";
        header("Location: forgot_password.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - LawConnect</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="auth-container">
    <h2>Forgot Password</h2>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="error-message"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['success'])): ?>
        <div class="success-message"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <form method="post" class="auth-form">
        <div class="form-group">
            <label for="email">Email Address:</label>
            <input type="email" id="email" name="email" required>
        </div>

        <button type="submit" name="forgot_password" class="btn">Reset Password</button>
    </form>

    <p>Remember your password? <a href="login.php">Login here</a></p>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>