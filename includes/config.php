<?php
/**
 * config.php
 *
 * Database configuration and connection setup.
 */

$host = 'localhost';
$db   = 'lawconnect';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
    exit;
}

// Create clients table if it doesn't exist
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS clients (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            first_name VARCHAR(255) NOT NULL,
            last_name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(20),
            dob DATE,
            address VARCHAR(255),
            city VARCHAR(255),
            profile_image VARCHAR(255),
            FOREIGN KEY (user_id) REFERENCES users(id)
        )
    ");
} catch (PDOException $e) {
    echo "Table creation failed: " . $e->getMessage();
    exit;
}

// Add this after database connection
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'client' && !isset($_SESSION['first_name'])) {
    $stmt = $pdo->prepare("SELECT first_name FROM clients WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $client = $stmt->fetch();
    if ($client) {
        $_SESSION['first_name'] = $client['first_name'];
    }
}
?>