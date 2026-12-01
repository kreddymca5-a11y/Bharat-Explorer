
# Bharat Explorer

Bharat Explorer is a tourism and travel-planning web application for exploring destinations in India, planning trips, managing bookings, and tracking travel expenses.

## Features

### User Module

- Explore tourist destinations and view them on an interactive map.
- Search hotels and filter by maximum price per night.
- Save and remove favourite destinations.
- Create and cancel destination bookings.
- Plan trips and estimate travel budgets.
- Manage saved trips.
- Create and save itineraries.
- Record and track trip expenses.
- View notifications.
- Manage account settings and change passwords.
- Use a responsive interface on desktop and mobile screens.

### Admin Module

- Secure administrator login.
- View administrative dashboard statistics.
- Add new tourist destinations.
- Edit existing destinations.
- Archive and restore destinations.
- Upload destination images.
- Create the initial administrator using a command-line setup script.

## Technologies

- HTML5
- CSS3
- JavaScript
- PHP with PDO
- MySQL-compatible database
- Leaflet.js
- OpenStreetMap
- Apache
- XAMPP
- phpMyAdmin
- Git and GitHub

## System Requirements

- PHP 8.2 or later
- PDO MySQL extension
- MySQL-compatible database server
- Apache or a local PHP development server
- Modern web browser
- Internet connection for online map and weather services

## Local Installation

1. Install XAMPP.
2. Start Apache and MySQL using the XAMPP Control Panel.
3. Copy or clone the project into XAMPP's `htdocs` directory.
4. Name the project folder `Bharat-Explorer`.
5. Open `http://localhost/phpmyadmin/`.
6. Create a database named `bharat_explorer`.
7. Select the database and open the Import tab.
8. Import `database/schema.sql`.
9. Copy `php/db_connection.example.php` to `php/db_connection.php`.
10. Configure the database name, username, and password in the copied file.
11. Create an `images` directory in the project root if it does not exist. Ensure that PHP can write uploaded images to this directory.
12. Open `http://localhost/Bharat-Explorer/` in your browser.
13. Register a new user account and log in.

Keep the database connection file private.

## Initial Administrator Setup

The supplied database schema does not contain a default administrator account.

To create the initial administrator:

1. Complete the database installation and configuration.
2. Open a terminal in the Bharat-Explorer project directory.
3. Run the following command:

```bash
php scripts/create_initial_admin.php
```

For Windows users using XAMPP PowerShell, if PHP is not available in PATH, run:

```powershell
& "C:\xampp\php\php.exe" ".\scripts\create_initial_admin.php"
```

4. Enter the administrator name.
5. Enter a valid email address.
6. Enter a strong password containing at least 12 characters and no more than 72 bytes.
7. Confirm the password.
8. Wait for the administrator creation success message.

The setup script:

- Runs only through the command line.
- Validates administrator input.
- Hashes passwords before storing them.
- Uses prepared SQL statements.
- Refuses to create another administrator when an administrator already exists.

Run the setup script only once at a time in a trusted terminal. Password input is visible while typing.

## Administrator Login

After creating the initial administrator, open:

```text
http://localhost/Bharat-Explorer/admin/login.php
```

Log in using the administrator email and password created during setup.

From the administrator dashboard, open Manage Destinations and select Add Destination to create tourist destination records.

## Database Information

The supplied `database/schema.sql` file contains the database structure only.

It does not include:

- User accounts
- Administrator accounts
- Tourist destinations
- Hotel records
- Booking records
- Trip records
- Personal information

Destination-dependent features require suitable data to be added separately. Map features also require valid geographical coordinates.

## Security Features

- Password hashing and verification.
- Prepared SQL statements using PDO.
- Session-based authentication.
- Administrator access restrictions.
- CSRF protection for implemented sensitive operations.
- User ownership validation for protected records.
- Server-side input validation.
- HTML output escaping.
- Destination archive and restore functionality.
- Private database configuration excluded from Git.

## Backup and Restore

Back up both the project folder and the database SQL export.

The PHP files alone do not contain the database records.

To test a backup safely:

1. Create a separate test database.
2. Restore the backup into the test database.
3. Use a separate copy of the application.
4. Update only the copied application's database configuration.
5. Verify the required application features.

Do not import a test backup into the working database.

## Testing

The following checks have been completed locally:

- User registration and login.
- Administrator login.
- Initial administrator creation.
- Repeated administrator setup prevention.
- Destination creation and display.
- Favourite destination management.
- Booking creation and cancellation.
- Trip expense management.
- Record ownership validation.
- Notification management.
- Account settings and password changes.
- Responsive mobile layout.
- Database backup and restore.
- Fresh database schema installation.
- Basic application restoration.
- Git repository secret scanning.

These checks do not establish that every feature is free of defects or that the application is ready for production deployment.

## Future Enhancements

- AI-powered travel recommendations.
- Intelligent itinerary generation.
- Advanced budget recommendations.
- Progressive Web Application (PWA) support.
- Online hotel booking integration.
- Multilingual support.
- Advanced tourism analytics.

## Important Notes

- This project is intended for local development.
- Review security and deployment settings before public deployment.
- Never publish database passwords or private user records.
- Do not commit unredacted database backups.
- Uploaded destination images are excluded from the Git repository.
- Internet access is required for online map and weather services.
- AI-powered features listed under Future Enhancements are planned features, not currently implemented.
- AI-powered features listed under Future Enhancements are planned features, not currently implemented.
