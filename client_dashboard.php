<?php
include 'includes/config.php';
include 'includes/header.php';

// Force login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: login.php");
    exit();
}

// Get client info with JOIN to ensure data consistency
$stmt = $pdo->prepare("SELECT c.*, c.profile_image FROM clients c 
                      JOIN users u ON c.user_id = u.id 
                      WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch();

if (!$client) {
    // If client profile is not found, log out the user and redirect to login
    session_unset();
    session_destroy();
    $_SESSION['error'] = "Client profile not found. Please log in again.";
    header("Location: login.php");
    exit();
}

// Get appointments with lawyer info
// This query now includes 'actions' column for consistency with the old dashboard.php
// It also fetches 'id' for cancellation links.
$stmt = $pdo->prepare("SELECT a.*, l.name as lawyer_name, l.specialization
                      FROM appointments a
                      JOIN lawyers l ON a.lawyer_id = l.id
                      WHERE a.client_email = ?
                      ORDER BY a.appointment_date DESC, a.appointment_time DESC");
$stmt->execute([$client['email']]);
$appointments = $stmt->fetchAll();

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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="dashboard-container">
    <h2>Welcome, <?= htmlspecialchars($client['first_name']) ?></h2>

    

    <?php if (!empty($success_message)): ?>
        <div class="alert success"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
        <div class="alert error"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>
    
    <div class="dashboard-section">
        <h3>Your Appointments</h3>
        
        <?php if (empty($appointments)): ?>
            <p class="no-appointments">You have no upcoming appointments.</p>
        <?php else: ?>
            <table class="appointments-table">
                <thead>
                    <tr>
                        <th>Lawyer</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Actions</th> <!-- Added Actions column -->
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $apt): ?>
                    <tr>
                        <td><?= htmlspecialchars($apt['lawyer_name']) ?></td>
                        <td><?= date('M j, Y', strtotime($apt['appointment_date'])) ?></td>
                        <td><?= date('g:i a', strtotime($apt['appointment_time'])) ?></td>
                        <td>
                            <span class="status-badge status-<?= htmlspecialchars($apt['status']) ?>">
                                <?= ucfirst($apt['status']) ?>
                                <?php if ($apt['status'] === 'cancelled' && !empty($apt['cancelled_at'])): ?>
                                    (on <?= date('M j, Y', strtotime($apt['cancelled_at'])) ?>)
                                <?php endif; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($apt['status'] == 'pending'): ?>
                                <a href="cancel.php?id=<?= $apt['id'] ?>" class="btn btn-small btn-danger">Cancel</a>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <a href="book.php" class="btn">Book New Appointment</a>
    </div>

    <div class="account-info-card">
        <div class="account-info-header">
            <h3>My Account</h3>
            <span class="status-badge">Active</span>
        </div>
        <div class="account-details">
            <div class="detail">
                <span class="label">Name:</span>
                <span class="value"><?= htmlspecialchars($client['first_name'] . ' ' . $client['last_name']) ?></span>
            </div>
            <div class="detail">
                <span class="label">Email:</span>
                <span class="value"><?= htmlspecialchars($client['email']) ?></span>
            </div>
            <div class="detail">
                <span class="label">Phone:</span>
                <span class="value"><?= htmlspecialchars($client['phone']) ?></span>
            </div>
            <div class="detail">
                <span class="label">Member Since:</span>
                <span class="value"><?= date('F Y', strtotime($client['created_at'])) ?></span>
            </div>
        </div>
    </div>

    <div class="dashboard-actions">
        <a href="change_password.php" class="btn btn-primary">Change Password</a>
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>
