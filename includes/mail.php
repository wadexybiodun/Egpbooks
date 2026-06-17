<?php
require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendMail($to, $subject, $body, $altBody = '') {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = !empty(SMTP_USER);
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody ?: strip_tags($body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail Error: " . $mail->ErrorInfo);
        return false;
    }
}

function sendOTP($email, $otp) {
    $subject = 'Your EGPBooks OTP Code';
    $body = "
        <html>
        <body style='font-family: Arial, sans-serif; padding: 20px;'>
            <h2>EGPBooks Email Verification</h2>
            <p>Your One-Time Password (OTP) for email verification is:</p>
            <h1 style='color: #2c3e50; letter-spacing: 5px;'>{$otp}</h1>
            <p>This code will expire in 15 minutes.</p>
            <p>If you did not request this, please ignore this email.</p>
            <br>
            <p>Thank you,<br>EGPBooks Team</p>
        </body>
        </html>
    ";
    $altBody = "Your EGPBooks OTP code is: {$otp}. It will expire in 15 minutes.";

    return sendMail($email, $subject, $body, $altBody);
}
