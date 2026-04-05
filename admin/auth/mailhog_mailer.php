<?php

function mailhog_send_email($to_email, $subject, $body)
{
    $host = "localhost";
    $port = 1025;
    $timeout = 10;

    $from_email = "no-reply@auvishcloset.local";
    $from_name = "Auvish Closet Admin";

    $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
    if (!$socket) {
        return false;
    }

    $expect_ok = function ($response) {
        return preg_match("/^(220|221|235|250|251|252|334|354)/", $response) === 1;
    };

    $read_response = function ($socket) {
        $response = "";
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === " ") {
                break;
            }
        }
        return $response;
    };

    $send_command = function ($socket, $command) use ($read_response, $expect_ok) {
        fwrite($socket, $command . "\r\n");
        $response = $read_response($socket);
        return $expect_ok($response);
    };

    $greeting = $read_response($socket);
    if (!$expect_ok($greeting)) {
        fclose($socket);
        return false;
    }

    if (
        !$send_command($socket, "HELO localhost")
        || !$send_command($socket, "MAIL FROM:<" . $from_email . ">")
        || !$send_command($socket, "RCPT TO:<" . $to_email . ">")
        || !$send_command($socket, "DATA")
    ) {
        fclose($socket);
        return false;
    }

    $headers = array(
        "From: " . $from_name . " <" . $from_email . ">",
        "To: <" . $to_email . ">",
        "Subject: " . $subject,
        "MIME-Version: 1.0",
        "Content-Type: text/plain; charset=UTF-8",
    );

    $message_data = implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.";
    fwrite($socket, $message_data . "\r\n");
    $data_response = $read_response($socket);
    if (!$expect_ok($data_response)) {
        fclose($socket);
        return false;
    }

    $send_command($socket, "QUIT");
    fclose($socket);
    return true;
}

function mailhog_send_customer_verification_email($to_email, $full_name, $verification_link)
{
    $full_name = trim((string) $full_name);
    if ($full_name === '') {
        $full_name = 'Customer';
    }

    $subject = 'Verify Your Customer Account';
    $body = "Hello " . $full_name . ",\r\n\r\n"
        . "Welcome to Auvish Closet.\r\n"
        . "Please verify your email address using the link below:\r\n"
        . $verification_link . "\r\n\r\n"
        . "This verification link will expire in 24 hours.\r\n\r\n"
        . "If you did not create this account, please ignore this email.\r\n\r\n"
        . "Auvish Closet";

    return mailhog_send_email($to_email, $subject, $body);
}

function mailhog_send_admin_verification_email($to_email, $full_name, $verification_link)
{
    $full_name = trim((string) $full_name);
    if ($full_name === '') {
        $full_name = 'Admin User';
    }

    $subject = 'Verify Your Admin Account';
    $body = "Hello " . $full_name . ",\r\n\r\n"
        . "Your Auvish Closet admin account is ready.\r\n"
        . "Please verify your email address using the link below before signing in:\r\n"
        . $verification_link . "\r\n\r\n"
        . "This verification link will expire in 24 hours.\r\n\r\n"
        . "If you did not expect this account, please contact Auvish Closet.\r\n\r\n"
        . "Auvish Closet";

    return mailhog_send_email($to_email, $subject, $body);
}
