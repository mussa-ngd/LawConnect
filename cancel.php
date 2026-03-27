<?php
include 'includes/config.php';
include 'includes/functions.php'; // Include the new functions file
session_start();

// Verify authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: login.php");
    exit();
}

// Get appointment ID
$appointment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($appointment_id <= 0) {
    $_SESSION['error'] = "Invalid appointment ID.";
    header("Location: client_dashboard.php");
    exit();
}

try {
    // Verify the appointment belongs to this client and get client_name for notification
    $stmt = $pdo->prepare("SELECT a.*, c.first_name, c.last_name FROM appointments a
                          JOIN clients c ON a.client_email = c.email
                          JOIN users u ON c.user_id = u.id
                          WHERE a.id = ? AND u.id = ?");
    $stmt->execute([$appointment_id, $_SESSION['user_id']]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        $_SESSION['error'] = "Appointment not found or you don't have permission to cancel it.";
        header("Location: client_dashboard.php");
        exit();
    }

    // Check if cancellation is allowed (only for pending/confirmed appointments)
    if ($appointment['status'] === 'cancelled') {
        $_SESSION['error'] = "This appointment is already cancelled.";
        header("Location: client_dashboard.php");
        exit();
    }

    // Update appointment status
    $stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled', cancelled_at = NOW() WHERE id = ?");
    $stmt->execute([$appointment_id]);

    // Get lawyer info to send notification
    $stmt = $pdo->prepare("SELECT email, name FROM lawyers WHERE id = ?");
    $stmt->execute([$appointment['lawyer_id']]);
    $lawyer = $stmt->fetch();

    // Send notification email to lawyer
    if ($lawyer) {
        $to = $lawyer['email'];
        $subject = "Appointment Cancellation";
        $client_full_name = htmlspecialchars($appointment['first_name'] . ' ' . $appointment['last_name']);
        $message = "Your appointment with " . $client_full_name . " on " .
                  date('F j, Y', strtotime($appointment['appointment_date'])) . " at " .
                  date('g:i A', strtotime($appointment['appointment_time'])) . " has been cancelled.\n\n" .
                  "Reason: Client-initiated cancellation";

        sendEmail($to, $subject, $message); // Using the new function
    }

    $_SESSION['success'] = "Appointment cancelled successfully!";
    header("Location: client_dashboard.php");
    exit();

} catch (PDOException $e) {
    $_SESSION['error'] = "Error cancelling appointment: " . $e->getMessage();
    header("Location: client_dashboard.php");
    exit();
}
?>
