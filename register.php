<?php
include 'includes/config.php';
include 'includes/header.php';
// Start session only if not already started

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $dob = $_POST['dob']; // Date of Birth
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    

    try {
        // Validate input
        if (empty($email) || empty($password) || empty($first_name) || empty($last_name) || empty($phone) || empty($dob) || empty($address) || empty($city)) {
            throw new Exception("All fields are required.");
        }

        // Basic email format validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format.");
        }

        // Password length validation (minlength="8" is also in HTML)
        if (strlen($password) < 8) {
            throw new Exception("Password must be at least 8 characters long.");
        }

        // Check if email exists in users table
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            throw new Exception("Email already registered!");
        }

        // Handle profile image upload
        

        // Start transaction
        $pdo->beginTransaction();
        
        // Insert into users table
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role) VALUES (?, ?, 'client')");
        if (!$stmt->execute([$email, $hashedPassword])) {
            throw new Exception("Failed to create user account.");
        }
        
        $user_id = $pdo->lastInsertId();
        
        // Insert into clients table
        $stmt = $pdo->prepare("INSERT INTO clients (user_id, first_name, last_name, email, phone, date_of_birth, address, city) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt->execute([$user_id, $first_name, $last_name, $email, $phone, $dob, $address, $city])) {
            throw new Exception("Failed to create client profile.");
        }
        
        $pdo->commit();

        // Auto-login after registration
        $_SESSION['user_id'] = $user_id;
        $_SESSION['role'] = 'client';
        $_SESSION['email'] = $email;
        session_regenerate_id(true); // Regenerate session ID for security
        
        $_SESSION['success'] = "Account created successfully! Welcome!";
        header("Location: client_dashboard.php");
        exit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}
?>

<div class="auth-container">
    <h2>Create Client Account</h2>
    
    <?php if ($error): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="post" action="" enctype="multipart/form-data">
        <div class="form-group">
            <label for="first_name">First Name:</label>
            <input type="text" id="first_name" name="first_name" value="<?= isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : '' ?>" required>
        </div>
        
        <div class="form-group">
            <label for="last_name">Last Name:</label>
            <input type="text" id="last_name" name="last_name" value="<?= isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : '' ?>" required>
        </div>
        
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required>
        </div>
        
        <div class="form-group">
            <label for="phone">Phone:</label>
            <input type="tel" id="phone" name="phone" value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>" required>
        </div>

        <div class="form-group">
            <label for="dob">Date of Birth:</label>
            <input type="date" id="dob" name="dob" value="<?= isset($_POST['dob']) ? htmlspecialchars($_POST['dob']) : '' ?>" required>
        </div>

        <div class="form-group">
            <label for="address">Address:</label>
            <input type="text" id="address" name="address" value="<?= isset($_POST['address']) ? htmlspecialchars($_POST['address']) : '' ?>" required>
        </div>

        <div class="form-group">
            <label for="city">City:</label>
            <input type="text" id="city" name="city" value="<?= isset($_POST['city']) ? htmlspecialchars($_POST['city']) : '' ?>" required>
        </div>        
        
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required minlength="8">
        </div>
        
        <button type="submit" class="btn">Register</button>
    </form>
    
    <p>Already have an account? <a href="login.php">Login here</a></p>
</div>

<?php include 'includes/footer.php'; ?>
