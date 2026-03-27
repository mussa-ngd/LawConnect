<?php 
include 'includes/config.php';
include 'includes/header.php'; 
?>

<h2>Our Legal Team</h2>
<div class="lawyers-grid">
    <?php
    $stmt = $pdo->query("SELECT * FROM lawyers");
    while ($lawyer = $stmt->fetch()) {
        echo '<div class="lawyer-card">';
        echo '<h3>' . htmlspecialchars($lawyer['name']) . '</h3>';
        echo '<p class="specialization">' . htmlspecialchars($lawyer['specialization']) . '</p>';
        echo '<p>' . htmlspecialchars($lawyer['bio']) . '</p>';
        echo '<p>Contact: ' . htmlspecialchars($lawyer['email']) . '</p>';
        echo '<a href="book.php?lawyer=' . $lawyer['id'] . '" class="btn">Book Consultation</a>';
        echo '</div>';
    }
    ?>
</div>

<?php include 'includes/footer.php'; ?>