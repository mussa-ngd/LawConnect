<?php
// includes/email_utility.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Adjust path if PHPMailer is not installed via Composer (e.g., manually placed)
require 'vendor/autoload.php'; // If using Composer
// If not using Composer, you'd include specific PHPMailer files like:
// require 'path/to/PHPMailer/src/Exception.php';
// require 'path/to/PHPMailer/src/PHPMailer.php';
// require 'path/to/PHPMailer/src/SMTP.php';

function sendAppointmentNotificationEmail($lawyerEmail, $lawyerName, $clientName, $appointmentDetails) {
    $mail = new PHPMailer(true); // true enables exceptions

    try {
        // Server settings (configure these with your SMTP details)
        $mail->isSMTP();
        $mail->Host       = 'smtp.example.com'; // Your SMTP server
        $mail->SMTPAuth   = true;
        $mail->Username   = 'your_email@example.com'; // SMTP username
        $mail->Password   = 'your_email_password';   // SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // Use ENCRYPTION_SMTPS for SSL/465, ENCRYPTION_STARTTLS for TLS/587
        $mail->Port       = 587; // SMTP port (e.g., 587 for TLS, 465 for SSL)

        // Recipients
        $mail->setFrom('no-reply@yourdomain.com', 'LawConnect Appointments'); // Your 'from' email and name
        $mail->addAddress($lawyerEmail, $lawyerName); // Add a recipient

        // Content
        $mail->isHTML(true); // Set email format to HTML
        $mail->Subject = 'New Client Appointment Scheduled - Action Required';
        $mail->Body    = "
            <p>Dear Mr./Ms. <strong>{$lawyerName}</strong>,</p>
            <p>A new client appointment has been scheduled with you:</p>
            <ul>
                <li><strong>Client Name:</strong> {$clientName}</li>
                <li><strong>Date:</strong> {$appointmentDetails['date']}</li>
                <li><strong>Time:</strong> {$appointmentDetails['time']}</li>
                <li><strong>Reason/Details:</strong> {$appointmentDetails['reason']}</li>
            </ul>
            <p>Please log in to your dashboard at <a href='http://yourdomain.com/lawyer_dashboard.php'>LawConnect</a> to review and confirm this appointment.</p>
            <p>Thank you.</p>
            <p>LawConnect Team</p>
        ";
        $mail->AltBody = "Dear Mr./Ms. {$lawyerName},\n\nA new client appointment has been scheduled with you:\nClient Name: {$clientName}\nDate: {$appointmentDetails['date']}\nTime: {$appointmentDetails['time']}\nReason/Details: {$appointmentDetails['reason']}\n\nPlease log in to your dashboard at http://yourdomain.com/lawyer_dashboard.php to review and confirm this appointment.\n\nThank you.\nLawConnect Team";

        $mail->send();
        return true; // Email sent successfully
    } catch (Exception $e) {
        // Log the error for debugging, but don't expose it to the user
        error_log("Email could not be sent to {$lawyerEmail}. Mailer Error: {$mail->ErrorInfo}");
        return false; // Email sending failed
    }
}