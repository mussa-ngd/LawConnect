<?php
include 'includes/config.php';
include 'includes/functions.php'; // Include the new functions file
session_start();

// Verify authentication for lawyer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit();
}

// Get appointment ID
$appointment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($appointment_id <= 0) {
    $_SESSION['error'] = "Invalid appointment ID.";
    header("Location: lawyer_dashboard.php");
    exit();
}

try {
    // Verify the appointment belongs to this lawyer
    $stmt = $pdo->prepare("SELECT a.*, c.name as client_name, c.email as client_email, l.email as lawyer_email
                          FROM appointments a
                          JOIN clients c ON a.client_email = c.email
                          JOIN lawyers l ON a.lawyer_id = l.id
                          WHERE a.id = ? AND l.user_id = ?");
    $stmt->execute([$appointment_id, $_SESSION['user_id']]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        $_SESSION['error'] = "Appointment not found or you don't have permission to confirm it.";
        header("Location: lawyer_dashboard.php");
        exit();
    }

    // Check if confirmation is allowed (only for pending appointments)
    if ($appointment['status'] !== 'pending') {
        $_SESSION['error'] = "This appointment cannot be confirmed (status is '{$appointment['status']}').";
        header("Location: lawyer_dashboard.php");
        exit();
    }

    // Update appointment status to 'confirmed'
    $stmt = $pdo->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?");
    $stmt->execute([$appointment_id]);

    // Send notification email to client
    $to_client = $appointment['client_email'];
    $subject_client = "Your Appointment Has Been Confirmed!";
    $message_client = "Dear " . htmlspecialchars($appointment['client_name']) . ",\n\n" .
                      "Your appointment with " . htmlspecialchars($appointment['lawyer_name']) . " on " .
                      date('F j, Y', strtotime($appointment['appointment_date'])) . " at " .
                      date('g:i A', strtotime($appointment['appointment_time'])) . " has been CONFIRMED.\n\n" .
                      "Purpose: " . htmlspecialchars($appointment['purpose']) . "\n\n" .
                      "Thank you.";

    sendEmailNotification($to_client, $subject_client, $message_client);

    $_SESSION['success'] = "Appointment confirmed successfully!";
    header("Location: lawyer_dashboard.php");
    exit();

} catch (PDOException $e) {
    $_SESSION['error'] = "Error confirming appointment: " . $e->getMessage();
    header("Location: lawyer_dashboard.php");
    exit();
}
?>
