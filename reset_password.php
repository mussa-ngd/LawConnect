<?php
session_start();
include 'includes/config.php';

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    // Verify the token
    $stmt = $pdo->prepare("SELECT id, email FROM users WHERE password_reset_token = ? AND reset_token_expires_at > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION['error'] = "Invalid or expired password reset token.";
        header("Location: login.php");
        exit();
    }

    if (isset($_POST['reset_password'])) {
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        // Validate input
        if (empty($password) || empty($confirm_password)) {
            $_SESSION['error'] = "Please fill all fields.";
            header("Location: reset_password.php?token=" . $token);
            exit();
        }

        if ($password !== $confirm_password) {
            $_SESSION['error'] = "Passwords do not match.";
            header("Location: reset_password.php?token=" . $token);
            exit();
        }

        // Check password strength
        $errors = [];
        if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters";
        if (!preg_match("/[A-Z]/", $password)) $errors[] = "Need at least one uppercase letter";
        if (!preg_match("/[a-z]/", $password)) $errors[] = "Need at least one lowercase letter";
        if (!preg_match("/[0-9]/", $password)) $errors[] = "Need at least one number";
        
        if (!empty($errors)) {
            $_SESSION['error'] = implode("<br>", $errors);
            header("Location: reset_password.php?token=" . $token);
            exit();
        }

        // Hash the new password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Update the password and clear the token
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, password_reset_token = NULL, reset_token_expires_at = NULL WHERE id = ?");
        $stmt->execute([$hashed_password, $user['id']]);

        $_SESSION['success'] = "Your password has been reset successfully. Please login.";
        header("Location: login.php");
        exit();
    }
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="auth-container">
        <h2>Reset Password</h2>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <form method="post" class="auth-form">
            <div class="form-group">
                <label for="password">New Password:</label>
                <input type="password" id="password" name="password" required minlength="8">
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password:</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
            </div>
            
            <button type="submit" name="reset_password" class="btn">Reset Password</button>
        </form>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
<?php
} else {
    header("Location: login.php");
    exit();
}
?>