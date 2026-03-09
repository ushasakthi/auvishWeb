Open XAMPP Control Panel and start:

Apache
MySQL

Create database:

Go to http://localhost/phpmyadmin
Create DB named exactly: auvishWeb
In phpMyAdmin, open auvishWeb -> SQL tab -> run this minimal schema:

CREATE TABLE users (
id INT AUTO_INCREMENT PRIMARY KEY,
username VARCHAR(100) NOT NULL UNIQUE,
password VARCHAR(255) NOT NULL,
email VARCHAR(150) NOT NULL UNIQUE
);

CREATE TABLE products (
id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(255) NOT NULL,
description TEXT,
price DECIMAL(10,2) NOT NULL,
image VARCHAR(255),
color VARCHAR(100),
size VARCHAR(50),
category VARCHAR(100) NOT NULL
);

CREATE TABLE cart (
id INT AUTO_INCREMENT PRIMARY KEY,
user_id INT NOT NULL,
product_id INT NOT NULL,
quantity INT NOT NULL DEFAULT 1,
price DECIMAL(10,2) NOT NULL,
added_at DATETIME NOT NULL
);

CREATE TABLE inquiries (
id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(150) NOT NULL,
email VARCHAR(150) NOT NULL,
phone VARCHAR(50),
subject VARCHAR(255) NOT NULL,
message TEXT NOT NULL,
response TEXT,
is_responded TINYINT(1) DEFAULT 0
);

CREATE TABLE delivery_addresses (
id INT AUTO_INCREMENT PRIMARY KEY,
address TEXT NOT NULL,
city VARCHAR(100) NOT NULL,
postal_code VARCHAR(20) NOT NULL,
country VARCHAR(100) NOT NULL
);

Run project:
Home page:
Admin login: http://localhost/auvishWeb/admin/auth/adminlogin.php
If localhost doesn’t open, use Apache port URL like http://localhost/auvishWeb/customer/home-page/Home.php.

Run MailHog
Go to:
https://github.com/mailhog/MailHog/releases

Download the Windows MailHog.exe file.

Open Command Prompt and run:
MailHog.exe

Open your browser:
http://localhost:8025

SMTP Host: localhost
SMTP Port: 1025
Username: (leave empty)
Password: (leave empty)

Implemtation
