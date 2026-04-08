# Auvish Web

`auvishWeb` is a PHP + MySQL web application with two main areas:

- Customer-facing pages under `customer/`
- Admin panel under `admin/`

The project is intended to run locally with XAMPP.

## Project Structure

Key folders:

- `admin/` - admin authentication, dashboard, products, orders, returns, inquiries, users, and roles
- `customer/` - customer home page, auth, account, products, and checkout
- `Image/` - static image assets
- `tables.sql` - database schema
- `permission.sql` - permission seed data

## Requirements

Before running the project, make sure you have:

- XAMPP
- Apache
- MySQL
- phpMyAdmin
- MailHog (optional, for local email testing)

## Local Setup

1. Open XAMPP Control Panel.
2. Start `Apache` and `MySQL`.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Create a database named `auvishWeb`.
5. Select the `auvishWeb` database.
6. Open the `SQL` tab and run the contents of `tables.sql`.
7. Run the contents of `permission.sql`.

## Seed Records

After creating the tables, run these records if you want a basic admin role and login:

```sql
INSERT INTO user_roles (id, role_name)
VALUES (1, 'Admin');

INSERT INTO user_roles (id, role_name)
VALUES (2, 'Support Staff');

INSERT INTO system_users (
    id,
    role_id,
    email,
    password,
    first_name,
    last_name,
    phone,
    is_active,
    failed_login_attempts,
    created_at,
    email_verified_at,
    email_verification_token_hash,
    email_verification_expires_at,
    reset_token_hash,
    reset_token_expires_at
) VALUES (
    1,
    1,
    'admin@gmail.com',
    '$2y$10$xdU.nZL/Nxqtoen7gCBUxe.neHc9Eqyupm8jDt601W74TDMghD2p6',
    'Super',
    'Admin',
    NULL,
    1,
    0,
    CURRENT_TIMESTAMP(),
    CURRENT_TIMESTAMP(),
    NULL,
    NULL,
    NULL,
    NULL
);
```

## Run the Project

Use these local URLs:

- Customer home page: `http://localhost/auvishWeb/customer/home-page/Home.php`
- Admin login: `http://localhost/auvishWeb/admin/auth/adminlogin.php`
- Admin user name : admin@gmail.com, Admin pw : Admin123@

If `localhost` does not open normally, use the Apache port configured in XAMPP.

Example:

- `http://localhost:8080/auvishWeb/customer/home-page/Home.php`

## MailHog Setup

MailHog is useful for testing password resets or other outgoing emails locally.

1. Download MailHog for Windows from `https://github.com/mailhog/MailHog/releases`.
2. Run:

```bash
MailHog.exe
```

3. Open the MailHog inbox at `http://localhost:8025`.

Use the following mail settings in local development:

- SMTP Host: `localhost`
- SMTP Port: `1025`
- Username: leave empty
- Password: leave empty

## Notes

- The database name must be exactly `auvishWeb`.
- Make sure this project folder is inside your XAMPP `htdocs` directory.
- Run the SQL files in this order:
  1. `tables.sql`
  2. seed records above
  3. `permission.sql`
