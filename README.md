# Library Borrowing System - PHP, MySQL, Bootstrap

This project follows the uploaded system-flow requirements:
- Database: `library_borrowing`
- Tables: `members`, `borrowings`
- Registration with password hashing
- Login using username/name and password with `password_verify()`
- Sessions
- Borrowing form
- View, update, and delete borrowing records
- Logout
- Bootstrap layout and alerts

## Setup

1. Copy this folder into your web server folder, for example:
   - XAMPP: `htdocs/library_borrowing_bootstrap`
   - WAMP: `www/library_borrowing_bootstrap`

2. Open phpMyAdmin and import `database.sql`.

3. Update `db_connect.php` if your MySQL username or password is different.

4. Open this URL in your browser:
   `http://localhost/library_borrowing_bootstrap/register.php`

## Login details

Register first. Then log in using:
- Username: the `Name` entered during registration
- Password: the password entered during registration
