Open XAMPP Control Panel and start:

Apache
MySQL

Create database:

Go to http://localhost/phpmyadmin
Create DB named exactly: auvishWeb
In phpMyAdmin, open auvishWeb -> SQL tab -> run tables.sql in schema:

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
