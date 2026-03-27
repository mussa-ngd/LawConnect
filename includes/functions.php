<?php
/**
 * includes/functions.php
 *
 * This file contains helper functions used across the application.
 */

/**
 * Simplified email sending function with proper error handling
 */
function sendEmailNotification($to, $subject, $message) {
    // For development, just log the email
    error_log("Email to: $to\nSubject: $subject\nMessage: $message");
    return true; // Simulate success
    
    // For production, use PHPMailer or similar:
    /*
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.example.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'user@example.com';
        $mail->Password = 'secret';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // Recipients
        $mail->setFrom('noreply@lawconnect.com', 'LawConnect');
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
    */
}

/**
 * Basic sanitization function
 */
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Redirect with message
 */
function redirectWithMessage($url, $type, $message) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION[$type] = $message;
    header("Location: $url");
    exit();
}

/**
 * Unified email sending function
 */
function sendEmail($to, $subject, $message) {
    return sendEmailNotification($to, $subject, $message);
}

/**
 * Lawyer-specific email function
 */
function sendEmailToLawyer($lawyer_email, $subject, $message) {
    // Add lawyer-specific formatting if needed
    $formattedMessage = "Dear Lawyer,\n\n$message\n\n";
    $formattedMessage .= "Best regards,\nLawConnect Team";
    
    return sendEmailNotification($lawyer_email, $subject, $formattedMessage);
}