<?php

function password_strength_requirements_text(): string
{
    return 'Use at least 8 characters with an uppercase letter, lowercase letter, number, and special character.';
}

function password_strength_html_pattern(): string
{
    return '(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}';
}

function password_strength_error(string $password): string
{
    if (strlen($password) < 8) {
        return password_strength_requirements_text();
    }

    if (!preg_match('/[a-z]/', $password)) {
        return password_strength_requirements_text();
    }

    if (!preg_match('/[A-Z]/', $password)) {
        return password_strength_requirements_text();
    }

    if (!preg_match('/\d/', $password)) {
        return password_strength_requirements_text();
    }

    if (!preg_match('/[^A-Za-z\d]/', $password)) {
        return password_strength_requirements_text();
    }

    return '';
}
