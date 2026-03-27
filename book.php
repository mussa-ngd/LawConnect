<?php
include 'includes/config.php';
include 'includes/header.php';
include 'includes/functions.php'; // Include the new functions file

// Redirect if not logged in as client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: login.php"); // Changed from auth.php to login.php for consistency
    exit();
}

// Get client info
$stmt = $pdo->prepare("SELECT * FROM clients WHERE user_id = ?");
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

// Check if lawyers exist
$stmt = $pdo->query("SELECT COUNT(*) FROM lawyers");
$lawyerCount = $stmt->fetchColumn();
if ($lawyerCount == 0) {
    $_SESSION['error'] = "No lawyers found in database. Please contact admin.";
    header("Location: client_dashboard.php"); // Redirect to dashboard with error
    exit();
}

// Check if client already has an active appointment (not cancelled)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE client_email = ? AND status != 'cancelled'");
$stmt->execute([$client['email']]);
$existingAppointments = $stmt->fetchColumn();

if ($existingAppointments > 0) {
    $_SESSION['error'] = "You already have an active appointment. Please cancel it before booking a new one.";
    header("Location: client_dashboard.php"); // Redirect to dashboard with error
    exit();
}

$error = '';
$success = '';

// Booking logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_time = strtotime($_POST['appointment_time']);
    $appointment_date = strtotime($_POST['appointment_date']);
    $selected_datetime = strtotime($_POST['appointment_date'] . ' ' . $_POST['appointment_time']);
    $current_time = time();
    $day_of_week = date('N', $appointment_date); // 1 (Monday) through 7 (Sunday)
    $hour = date('G', $appointment_time); // 0 (12am) through 23 (11pm)
	$lawyer_id = $_POST['lawyer_id'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $purpose = $_POST['purpose'];

    // Validate date and time
    if ($day_of_week >= 6) { // Saturday or Sunday
        $error = "Appointments are only available Monday to Friday.";
    } elseif ($hour < 9 || $hour >= 17) { // Outside business hours
        $error = "Appointments are only available between 9 AM and 5 PM.";
    } elseif ($selected_datetime < $current_time) { // Past time
        $error = "You cannot book appointments in the past. Please select a future date and time.";
    } else {
        // Check if the lawyer is already booked at that time
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE lawyer_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'cancelled'");
        $stmt->execute([$lawyer_id, $_POST['appointment_date'], $_POST['appointment_time']]);
        $count = $stmt->fetchColumn();

        if ($count > 0) {
            $error = "Lawyer is already booked at that time. Please choose another time.";
        } else {
        try {
            $pdo->beginTransaction();

            // Insert into appointments table
            $stmt = $pdo->prepare("INSERT INTO appointments (lawyer_id, client_name, client_email, client_phone, appointment_date, appointment_time, purpose) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['lawyer_id'],
                $client['first_name'] . ' ' . $client['last_name'], // Use full client name
                $client['email'],
                $client['phone'],
                $_POST['appointment_date'],
                $_POST['appointment_time'],
                $_POST['purpose']
            ]);

            // Get lawyer info to send notification
            $stmt = $pdo->prepare("SELECT email, name FROM lawyers WHERE id = ?");
            $stmt->execute([$_POST['lawyer_id']]);
            $lawyer = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($lawyer) {
                $subject = "New Appointment Booking";
                $message = "You have a new appointment with " . htmlspecialchars($client['first_name'] . ' ' . $client['last_name']) . " on " .
                          date('l, F j, Y', $selected_datetime) . " at " .
                          date('g:i A', $selected_datetime) . ".\n\n" .
                          "Purpose: " . htmlspecialchars($_POST['purpose']) . "\n\n" .
                          "Client Email: " . htmlspecialchars($client['email']) . "\n" .
                          "Client Phone: " . htmlspecialchars($client['phone']);

                $emailSent = sendEmailNotification($lawyer['email'], $subject, $message);

                if (!$emailSent) {
                    error_log("Failed to send email to lawyer with ID: " . $_POST['lawyer_id']);
                    $_SESSION['error'] .= " and failed to notify the lawyer.";
                }
            }

            $pdo->commit();
            $_SESSION['success'] = "Appointment booked successfully!";
            header("Location: client_dashboard.php"); // Redirect to dashboard on success
            exit();

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Booking failed: " . $e->getMessage();
        }
    }
    }
}

// Get all available lawyers (re-fetch in case of POST error)
$lawyers = $pdo->query("SELECT * FROM lawyers")->fetchAll();
?>

<h2>Book an Appointment</h2>
<?php if (!empty($success)): ?>
    <div class="success-message"><?= $success ?></div>
<?php elseif (!empty($error)): ?>
    <div class="error-message"><?= $error ?></div>
<?php endif; ?>

<form method="post" class="appointment-form">
    <div class="form-group">
        <label for="lawyer_id">Select Lawyer:</label>
        <select name="lawyer_id" id="lawyer_id" required>
            <option value="">-- Choose Lawyer --</option>
            <?php foreach ($lawyers as $lawyer): ?>
                <option value="<?= $lawyer['id'] ?>"
                    <?= (isset($_POST['lawyer_id']) && $_POST['lawyer_id'] == $lawyer['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($lawyer['name']) ?> - <?= htmlspecialchars($lawyer['specialization']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="client_name">Your Name:</label>
        <input type="text" id="client_name" name="client_name" value="<?= htmlspecialchars($client['first_name'] . ' ' . $client['last_name']) ?>" readonly>
    </div>
    <div class="form-group">
        <label for="client_email">Email:</label>
        <input type="email" id="client_email" name="client_email" value="<?= htmlspecialchars($client['email']) ?>" readonly>
    </div>
    <div class="form-group">
        <label for="client_phone">Phone:</label>
        <input type="tel" id="client_phone" name="client_phone" value="<?= htmlspecialchars($client['phone']) ?>" readonly>
    </div>
    <div class="form-group">
        <label for="appointment_date">Date:</label>
        <input type="date" id="appointment_date" name="appointment_date" required
               value="<?= isset($_POST['appointment_date']) ? htmlspecialchars($_POST['appointment_date']) : '' ?>">
    </div>
    <div class="form-group">
        <label for="appointment_time">Time (9AM-5PM only):</label>
        <select id="appointment_time" name="appointment_time" required>
            <option value="">-- Select Time --</option>
            <?php
            $start = strtotime('09:00');
            $end = strtotime('17:00');
            for ($i = $start; $i <= $end; $i += 1800) { // 1800 seconds = 30 minutes
                $time_value = date('H:i', $i);
                $time_display = date('g:i A', $i);
                echo '<option value="' . $time_value . '"' .
                     ((isset($_POST['appointment_time']) && $_POST['appointment_time'] == $time_value) ? 'selected' : '') .
                     '>' . $time_display . '</option>';
            }
            ?>
        </select>
    </div>
    <div class="form-group">
        <label for="purpose">Purpose of Consultation:</label>
        <textarea id="purpose" name="purpose" rows="4" required><?= isset($_POST['purpose']) ? htmlspecialchars($_POST['purpose']) : '' ?></textarea>
    </div>
    <button type="submit" class="btn">Book Appointment</button>
</form>

<?php include 'includes/footer.php'; ?>

<?php
/**
 * Retrieves the email address of a lawyer given their ID.
 *
 * @param PDO $pdo The database connection.
 * @param int $lawyer_id The ID of the lawyer.
 * @return string|false The lawyer's email address, or false if not found.
 */
function getLawyerEmail(PDO $pdo, int $lawyer_id) {
    $stmt = $pdo->prepare("SELECT email FROM lawyers WHERE id = ?");
    $stmt->execute([$lawyer_id]);
    $lawyer = $stmt->fetch();

    return $lawyer ? $lawyer['email'] : false;
}
?>
