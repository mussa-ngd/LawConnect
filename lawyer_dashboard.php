<?php
include 'includes/config.php';
include 'includes/header.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php"); // Changed from auth.php to login.php for consistency
    exit();
}

// Get lawyer's appointments
$stmt = $pdo->prepare("SELECT a.*, c.first_name, c.last_name, c.email as client_email
                      FROM appointments a
                      JOIN clients c ON a.client_email = c.email
                      JOIN lawyers l ON a.lawyer_id = l.id
                      WHERE l.user_id = ?
                      ORDER BY a.appointment_date, a.appointment_time");
$stmt->execute([$_SESSION['user_id']]);
$appointments = $stmt->fetchAll();

// Mark notifications as read (assuming 'notification_sent' is a flag for new appointments)
// This query might need to be more specific if 'notification_sent' is used for other purposes.
// For now, it marks all pending appointments for this lawyer as "notified".
$pdo->prepare("UPDATE appointments SET notification_sent = TRUE WHERE lawyer_id = (SELECT id FROM lawyers WHERE user_id = ?)")
    ->execute([$_SESSION['user_id']]);

// Display success/error messages from session
$success_message = '';
$error_message = '';
if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>

<div class="dashboard-container">
    <h2>Your Appointments</h2>

    <?php if (!empty($success_message)): ?>
        <div class="alert success"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
        <div class="alert error"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <?php if (empty($appointments)): ?>
        <p class="no-appointments">You have no upcoming appointments.</p>
    <?php else: ?>
        <table class="appointments-table">
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Purpose</th> <!-- Added purpose for better context -->
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $appt): ?>
                <tr>
                    <td><?= htmlspecialchars($appt['first_name'] . ' ' . $appt['last_name']) ?></td>
                    <td><?= date('M j, Y', strtotime($appt['appointment_date'])) ?></td>
                    <td><?= date('g:i A', strtotime($appt['appointment_time'])) ?></td>
                    <td><?= htmlspecialchars($appt['purpose']) ?></td>
                    <td>
                        <span class="status-badge status-<?= htmlspecialchars($appt['status']) ?>">
                            <?= ucfirst($appt['status']) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($appt['status'] == 'pending'): ?>
                        <a href="confirm.php?id=<?= $appt['id'] ?>" class="btn btn-small">Confirm</a>
                        <a href="cancel.php?id=<?= $appt['id'] ?>" class="btn btn-small btn-danger">Cancel</a>
                        <?php elseif ($appt['status'] == 'confirmed'): ?>
                            Confirmed
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
