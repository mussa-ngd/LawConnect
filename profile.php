<?php
// After authentication...

try {
    $stmt = $pdo->prepare("
        SELECT u.*, c.* 
        FROM users u
        LEFT JOIN clients c ON u.id = c.user_id
        WHERE u.id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);

    // Now $client contains all user and client information
    if ($client) {
        // Data is valid, proceed
    } else {
        // Handle the case where no client data is found
        echo "No client data found for this user.";
    }
} catch (PDOException $e) {
    // Handle database errors
    echo "Database error: " . $e->getMessage();
}