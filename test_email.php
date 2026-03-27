<?php
include 'includes/functions.php';

$result = sendEmailNotification(
    'test@localhost',  // Change to an email account you've set up in Mercury
    'Test Email',
    'This is a test email from LawConnect.'
);

if ($result) {
    echo "Email sent successfully! Check Mercury Mail to see if it was received.";
} else {
    echo "Failed to send email. Check the logs/ directory for details.";
    
    // Display last error if available
    $lastError = error_get_last();
    if (is_array($lastError)) {
        echo "<br>Last error: " . $lastError['message'];
    }
}