# Bharat Explorer

Bharat Explorer is a tourism and travel-planning web application for exploring destinations in India, planning trips, and tracking travel expenses.

## Features

- Explore tourist destinations and view them on a map.
- Search hotels and filter by maximum price per night.
- Save favourite destinations.
- Create and cancel destination bookings.
- Plan trips, estimate budgets, and manage saved trips.
- Create and save itineraries.
- Record and track trip expenses.
- View notifications and manage account settings.
- Use a responsive interface on desktop and mobile screens.

## Technologies

- HTML, CSS, and JavaScript
- PHP with PDO
- MySQL-compatible database
- Apache and phpMyAdmin through XAMPP

## Local Installation

1. Install XAMPP and start Apache and MySQL.
2. Copy the project folder into XAMPP's `htdocs` directory and name it `Bharat-Explorer`.
3. Open `http://localhost/phpmyadmin/` in your browser.
4. Create a database named `bharat_explorer`.
5. Select `bharat_explorer`, open the Import tab, and import `database/schema.sql`.
6. Copy `php/db_connection.example.php` to `php/db_connection.php`. Edit the new file and enter your local database username and password. Keep this file private.
7. Open `http://localhost/Bharat-Explorer/` in your browser.
8. Register a new account and log in.

**Note:** The supplied SQL file creates the database structure only. It does not include user accounts, destinations, hotels, or other records. Destination-dependent features require suitable data to be added separately. The weather feature requires an internet connection.

## Backup and Restore

Back up both the project folder and the database SQL export. The PHP files alone do not contain the database records.

To test a backup safely, restore it into a separate database and use a separate copy of the application. Update only the copied application's database connection. Do not import a test backup into the working database.

## Testing

The project has undergone functional and mobile-layout checks. A database restore and a basic application restore test were also completed locally. These checks do not establish that every feature is free of defects.

## Important Notes

- This project is configured for local development. Review security and deployment settings before making it publicly accessible.
- Do not publish database passwords, private user records, or an unredacted SQL backup in a public repository.
