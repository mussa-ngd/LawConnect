<?php
// filepath: includes/header.php

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Set session cookie parameters before starting session
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'],
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off',  // Auto-detect HTTPS
        'httponly' => true,
        'samesite' => 'Lax' // More compatible than 'Strict'
    ]);
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LawConnect - Legal Solutions</title>
    <link rel="stylesheet" href="/lawconnect/style.css">
    <script src="/lawconnect/script.js" defer></script>
</head>
<body>
    <header>
        <div class="container">
            <h1>
                <a href="/lawconnect/index.php" class="logo-link">LawConnect</a>
            </h1>
            <nav>
                <ul>
                    <li><a href="/lawconnect/index.php">Home</a></li>
                    <li><a href="/lawconnect/lawyers.php">Our Lawyers</a></li>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'client'): ?>
                        <li><a href="/lawconnect/client_dashboard.php">My Dashboard</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <div class="account-status">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === 'client'): ?>
                        <div class="logged-in">
                            <span>Welcome, <?= htmlspecialchars($_SESSION['first_name'] ?? 'Client') ?></span>
                            <a href="/lawconnect/logout.php" class="logout-btn">Logout</a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="logged-out">
                        <a href="/lawconnect/login.php" class="login-btn">Login</a>
                        <a href="/lawconnect/register.php" class="register-btn">Register</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main>