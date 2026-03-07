<?php

function mailhog_send_system_user_welcome($to_email, $full_name, $plain_password)
{
    $host = "localhost";
    $port = 1025;
    $timeout = 10;

    $from_email = "no-reply@auvishcloset.local";
    $from_name = "Auvish Closet Admin";

    $subject = "Your System User Account";
    $body = "Hello " . $full_name . ",\r\n\r\n"
        . "Your system user account has been created.\r\n"
        . "Email: " . $to_email . "\r\n"
        . "Temporary Password: " . $plain_password . "\r\n\r\n"
        . "Please log in and update your password when the reset feature is enabled.\r\n\r\n"
        . "Regards,\r\n"
        . "Auvish Closet";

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

