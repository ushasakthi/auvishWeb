<?php
require_once __DIR__ . '/../auth/mailhog_mailer.php';

function mailhog_send_system_user_welcome($to_email, $full_name, $plain_password, $verification_link)
{
    $subject = 'Your System User Account';
    $body = "Hello " . $full_name . ",\r\n\r\n"
        . "Your system user account has been created.\r\n"
        . "Email: " . $to_email . "\r\n"
        . "Temporary Password: " . $plain_password . "\r\n\r\n"
        . "Verify your email before signing in:\r\n"
        . $verification_link . "\r\n\r\n"
        . "This verification link will expire in 24 hours.\r\n\r\n"
        . "Regards,\r\n"
        . "Auvish Closet";

    return mailhog_send_email($to_email, $subject, $body);
}

