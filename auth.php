<?php
// filepath: c:\xampp\htdocs\lawconnect\auth.php

session_start(); // Start the session   

session_regenerate_id(true); // Regenerate session ID to prevent session fixation attacks

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'includes/config.php';

// Define constants for login attempt limiting
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 300); // 5 minutes in seconds

// Function to get client IP address
function getClientIP() {
    if (isset($_SERVER['HTTP_CLIENT_IP']) && !empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

// Function to check password strength
function checkPasswordStrength($password) {
    $errors = [];

    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }

    if (!preg_match("/[A-Z]/", $password)) {
        $errors[] = "Password must contain at least one uppercase letter.";
    }

    if (!preg_match("/[a-z]/", $password)) {
        $errors[] = "Password must contain at least one lowercase letter.";
    }

    if (!preg_match("/[0-9]/", $password)) {
        $errors[] = "Password must contain at least one number.";
    }

    if (!preg_match("/[!@#$%^&*()_+]/", $password)) {
        $errors[] = "Password must contain at least one special character.";
    }

    return $errors;
}

if (isset($_POST['register'])) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate input
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
        $_SESSION['error'] = "Please fill all fields.";
        header("Location: register.php");
        exit();
    }

    if ($password !== $confirm_password) {
        $_SESSION['error'] = "Passwords do not match.";
        header("Location: register.php");
        exit();
    }

    // Check password strength
    $password_errors = checkPasswordStrength($password);
    if (!empty($password_errors)) {
        $_SESSION['error'] = implode("<br>", $password_errors);
        header("Location: register.php");
        exit();
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $count = $stmt->fetchColumn();

    if ($count > 0) {
        $_SESSION['error'] = "Email already exists. Please use a different email.";
        header("Location: register.php");
        exit();
    }

    try {
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert into users table
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role) VALUES (?, ?, 'client')");
        $stmt->execute([$email, $hashed_password]);
        $user_id = $pdo->lastInsertId();

        // Insert into clients table
        $stmt = $pdo->prepare("INSERT INTO clients (user_id, first_name, last_name, email, phone) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $first_name, $last_name, $email, $phone]);

        // Set session variables
        $_SESSION['user_id'] = $user_id;
        $_SESSION['role'] = 'client';
        $_SESSION['username'] = $first_name;
        $_SESSION['first_name'] = $first_name;

        // Regenerate session ID
        session_regenerate_id(true);

        // Redirect to client dashboard
        header("Location: client_dashboard.php");
        exit();

    } catch (PDOException $e) {
        $_SESSION['error'] = "Registration failed: " . $e->getMessage();
        header("Location: register.php");
        exit();
    }

} elseif (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $ip_address = getClientIP();

    // Before the login attempt check, ensure the table exists
    try {
        $pdo->query("SELECT 1 FROM `login_attempts` LIMIT 1");
    } catch (PDOException $e) {
        // If table doesn't exist, create it
        $pdo->exec("CREATE TABLE IF NOT EXISTS `login_attempts` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `ip_address` varchar(45) NOT NULL,
            `attempts` int(11) NOT NULL DEFAULT 0,
            `last_attempt` datetime NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `ip_address` (`ip_address`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }

    // Then proceed with the login attempt check
    $stmt = $pdo->prepare("SELECT `last_attempt`, `attempts` FROM `login_attempts` WHERE `ip_address` = ?");
    $stmt->execute([$ip_address]);
    $login_attempt = $stmt->fetch();

    if ($login_attempt) {
        $last_attempt_time = strtotime($login_attempt['last_attempt']);
        $lockout_expiry_time = $last_attempt_time + LOCKOUT_TIME;

        if ($login_attempt['attempts'] >= MAX_LOGIN_ATTEMPTS && time() < $lockout_expiry_time) {
            $_SESSION['error'] = "Account locked. Please try again after " . gmdate("i:s", $lockout_expiry_time - time()) . " minutes.";
            header("Location: login.php");
            exit();
        }
    }

    // 1. Validate input (basic example)
    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Please fill all fields.";
        header("Location: login.php");
        exit();
    }

    try {
        // 2. Query the database
        $stmt = $pdo->prepare("SELECT users.id, users.password_hash, clients.first_name, users.role FROM users INNER JOIN clients ON users.id = clients.user_id WHERE users.email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // 3. Verify user and password
        if ($user && password_verify($password, $user['password_hash'])) {
            // Reset login attempts on successful login
            $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
            $stmt->execute([$ip_address]);

            // 4. **Crucial: Check user role**
            // 4. **Crucial: Set session variables**
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['first_name']; // Or fetch username from users table
            $_SESSION['first_name'] = $user['first_name'];

            // 5. Regenerate session ID
            session_regenerate_id(true);

            // 6. **Crucial: Redirect to dashboard**
            header("Location: client_dashboard.php");
            exit();
        } else {
            // Increment login attempts
            if ($login_attempt) {
                $attempts = $login_attempt['attempts'] + 1;
                $stmt = $pdo->prepare("UPDATE login_attempts SET attempts = ?, last_attempt = NOW() WHERE ip_address = ?");
                $stmt->execute([$attempts, $ip_address]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, attempts, last_attempt) VALUES (?, 1, NOW())");
                $stmt->execute([$ip_address]);
            }

            $_SESSION['error'] = "Invalid email or password.";
            header("Location: login.php");
            exit();
        }

    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header("Location: login.php");
        exit();
    }

} else {
    header("Location: login.php"); // Or index.php
    exit();
}
?>