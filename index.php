<?php
session_start(); // Ensure session is started before any output
include 'includes/header.php';

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'client') {
    include 'includes/config.php';

    // Get client info
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $client = $stmt->fetch();

    // Get appointments
    $appointments = [];
    if ($client) {
        $stmt = $pdo->prepare("SELECT a.*, l.name as lawyer_name FROM appointments a JOIN lawyers l ON a.lawyer_id = l.id WHERE a.client_email = ? ORDER BY a.appointment_date DESC, a.appointment_time DESC");
        $stmt->execute([$client['email']]);
        $appointments = $stmt->fetchAll();
    }
}
?>
<section class="hero">
    <h2>Professional Legal Services</h2>
    <p>Connecting clients with expert lawyers for all legal needs.</p>
    <a href="book.php" class="btn">Book a Consultation</a>

    <div class="auth-buttons">
        <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="login.php" class="btn btn-small">Login</a>
            <a href="register.php" class="btn btn-small">Register</a>
        <?php else: ?>
            <a href="logout.php" class="btn btn-small">Logout</a>
        <?php endif; ?>
    </div>
</section>

<div class="services">
    <h3>Our Practice Areas</h3>
    <div class="service-grid">
        <div class="service">
            <h4>Family Law</h4>
            <p>Divorce, child custody, and family matters.</p>
        </div>
        <div class="service">
            <h4>Corporate Law</h4>
            <p>Business formation, contracts, and compliance.</p>
        </div>
        <div class="service">
            <h4>Criminal Defense</h4>
            <p>Protecting your rights in criminal cases.</p>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'client' && !empty($appointments)): ?>
    <div class="attendance-section"> <!-- Removed inline style -->
        <h3>Your Appointments</h3>
        <table class="appointments-table">
            <thead>
                <tr>
                    <th>Lawyer</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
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
                            <?= isset($apt['status']) ? ucfirst($apt['status']) : 'N/A' ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
