# Bharat Explorer

Bharat Explorer is a tourism and travel-planning web application for exploring destinations in India, planning trips, managing bookings, tracking travel expenses, and receiving personalized travel recommendations based on budget, travel duration, number of travellers, and travel interests.

## Features

### User Module

- Explore tourist destinations.
- View destinations on an interactive map.
- Search hotels and filter by maximum price per night.
- Save and remove favourite destinations.
- Create and cancel destination bookings.
- Plan trips and estimate travel budgets.
- Manage saved trips.
- Create and save itineraries.
- Record and track trip expenses.
- Receive personalized travel recommendations.
- Calculate estimated trip expenses.
- View remaining budget and budget utilization.
- View destination ratings and reviews.
- View notifications.
- Manage account settings.
- Change account passwords.
- Use a responsive interface on desktop and mobile screens.

### Admin Module

- Secure administrator login.
- View administrative dashboard statistics.
- Add new tourist destinations.
- Edit existing destinations.
- Manage destination categories.
- Manage estimated costs per person.
- Manage daily costs per person.
- Manage recommended travel seasons.
- Upload destination images.
- Archive and restore destinations.
- View destination recommendation readiness.
- Validate destination information and cost values.
- Create the initial administrator using a command-line setup script.

## Travel Recommendation Systems

Bharat Explorer provides two independent rule-based travel recommendation modules.

### 1. Smart Recommendations

File: `recommendations.php`

Smart Recommendations suggests destinations based on:

- Travel budget.
- Preferred travel category.
- Preferred state.
- Destination ratings and reviews.
- Estimated cost per person.

The recommendation score is calculated using the following factors:

| Factor | Maximum Points |
|---|---:|
| Budget affordability | 40 |
| Travel interest compatibility | 30 |
| Preferred state compatibility | 15 |
| Destination rating | 15 |
| Total | 100 |

Only active destinations with a suitable estimated cost are included.

Archived destinations are excluded from recommendation results.

Categories and states belonging only to archived destinations are also excluded from the preference dropdowns.

This module uses the `estimated_cost` database field.

### 2. AI Travel Recommendations

File: `ai_recommendations.php`

AI Travel Recommendations provides personalized destination suggestions based on total budget, travel duration, number of travellers, and travel interest.

The current implementation uses a deterministic rule-based recommendation engine.

It does not use a trained machine learning model, generative AI, or an external AI API.

### User Inputs

| Input | Supported Range |
|---|---|
| Total travel budget | INR 1 to INR 10,000,000 |
| Number of travel days | 1 to 365 |
| Number of travellers | 1 to 100 |
| Travel interest | Supported destination category |

### Supported Travel Categories

- Beach
- Historical
- Nature
- Religious
- Hill Station
- Adventure
- Wildlife

### Recommendation Process

1. Validate submitted user preferences.
2. Verify the recommendation CSRF token.
3. Retrieve active destinations from the database.
4. Filter destinations according to the selected travel interest.
5. Exclude destinations with missing, zero, or negative daily costs.
6. Calculate the total estimated trip expense.
7. Exclude destinations exceeding the user's budget.
8. Sort affordable destinations from lowest to highest estimated expense.
9. Calculate remaining budget and budget utilization.
10. Display suitable destination recommendations.

### Budget Calculation

Total Estimated Cost =
Daily Cost per Person × Number of Days × Number of Travellers

Remaining Budget =
Total Budget − Total Estimated Cost

Budget Utilization (%) =
(Total Estimated Cost / Total Budget) × 100

Monetary calculations in the recommendation engine use integer paise to reduce floating-point calculation errors.

### Example

User preferences:

- Total budget: ₹10,000
- Travel duration: 3 days
- Number of travellers: 2
- Travel interest: Beach

| Destination | Daily Cost per Person | Total Estimated Cost | Remaining Budget | Budget Used |
|---|---:|---:|---:|---:|
| Mangalore | ₹1,200 | ₹7,200 | ₹2,800 | 72% |
| Gokarna | ₹1,400 | ₹8,400 | ₹1,600 | 84% |
| Goa Beaches | ₹1,600 | ₹9,600 | ₹400 | 96% |

These results are based on illustrative test data and do not represent verified current travel prices.

Travel costs to and from the destination are not included in the calculation.

### Recommendation Engine Files

| File | Purpose |
|---|---|
| `recommendations.php` | Smart destination recommendations |
| `ai_recommendations.php` | Travel recommendation interface and input validation |
| `php/recommendation_engine.php` | Destination filtering and budget calculations |
| `dashboard.php` | User dashboard integration |
| `admin/add_destination.php` | Create destination records |
| `admin/edit_destination.php` | Update destination information |
| `admin/destinations.php` | Manage destinations and recommendation readiness |

## Database Cost Fields

The two recommendation modules use separate database fields.

| Database Field | Purpose |
|---|---|
| `estimated_cost` | Existing estimated destination cost per person |
| `daily_cost_per_person` | Estimated daily destination cost per person |

Smart Recommendations uses `estimated_cost`.

AI Travel Recommendations uses `daily_cost_per_person`.

The existing estimated cost does not necessarily represent a daily cost.

These fields are maintained independently to prevent incorrect budget calculations.

A destination without a daily cost can still appear in Smart Recommendations if it meets that module's requirements.

A destination without an estimated cost can still qualify for AI Travel Recommendations if it has a valid daily cost and meets the other requirements.

Archived destinations are excluded from both recommendation modules.

## Recommendation Readiness

Administrators can view recommendation readiness on the Manage Destinations page.

A destination is ready for the AI Travel Recommendations module when:

- The destination is active.
- The destination has a supported travel category.
- The daily cost per person is greater than zero.

Recommendation readiness does not guarantee that a destination will match every user's preferences or budget.

Archiving a destination makes it ineligible for recommendations.

Restoring a destination makes it eligible again when its recommendation data is valid.

## Technologies

### Frontend

- HTML5
- CSS3
- JavaScript
- Responsive web design

### Backend

- PHP
- PDO
- Session-based authentication

### Database

- MySQL-compatible database
- phpMyAdmin

### Maps

- Leaflet.js
- OpenStreetMap

### Development Tools

- Visual Studio Code
- XAMPP
- Apache
- Git
- GitHub

## System Requirements

- PHP 8.2 or later.
- PDO MySQL extension.
- MySQL-compatible database server.
- Apache or a local PHP development server.
- Modern web browser.
- Internet connection for online map and other external services.
- Writable destination image directory.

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
11. Create an `images` directory in the project root if it does not exist.
12. Ensure PHP can write uploaded images to this directory.
13. Open `http://localhost/Bharat-Explorer/` in your browser.
14. Register a new user account and log in.

Keep the database connection file private.

The repository does not include local destination images, personal database records, or private database credentials.

Destination images and other application data must be added separately.

## Database Migration for Existing Installations

Existing installations created before the daily cost feature may not contain the `daily_cost_per_person` column.

The migration file is:

```text
database/migrations/001_add_daily_cost_per_person.sql
```

### Migration Instructions

1. Back up the existing project folder.
2. Export and securely back up the existing database.
3. Test the migration against a separate copy of the database.
4. Open phpMyAdmin.
5. Select the correct database.
6. Check whether the new column already exists.

```sql
SHOW COLUMNS FROM destinations
LIKE 'daily_cost_per_person';
```

7. If the query returns no matching column, import the migration file.
8. Verify that the new column has been created.
9. Confirm that existing destination records and estimated costs remain unchanged.
10. After successful testing, apply the migration to the intended working database before deploying the updated application.
11. Configure appropriate daily costs through the administrator interface.

The migration adds the following column:

```sql
ALTER TABLE destinations
ADD COLUMN daily_cost_per_person
DECIMAL(10,2) NULL DEFAULT NULL
AFTER estimated_cost;
```

### Migration Safety

- Existing destination records are preserved.
- Existing estimated costs are not overwritten.
- Existing daily costs initially remain unset when the column is added.
- Daily costs must be configured separately.
- Do not automatically copy existing estimated costs into daily costs.
- Do not execute the migration if the column already exists.
- The migration is not designed to be executed repeatedly.

Fresh installations using the updated `database/schema.sql` already contain the new column and do not require this migration.

## Initial Administrator Setup

The supplied database schema does not contain a default administrator account.

To create the initial administrator:

1. Complete the database installation and configuration.
2. Open a terminal in the Bharat-Explorer project directory.
3. Run the following command:

```bash
php scripts/create_initial_admin.php
```

For Windows users using XAMPP PowerShell:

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

Run the setup script only once at a time in a trusted terminal.

Password input is visible while typing.

## Administrator Login

After creating the initial administrator, open:

```text
http://localhost/Bharat-Explorer/admin/login.php
```

Log in using the administrator email and password created during setup.

From the administrator dashboard, open Manage Destinations and select Add Destination.

Configure the destination name, state, description, image, category, estimated cost, daily cost, and best travel season as appropriate.

## Database Information

The supplied `database/schema.sql` file contains the database structure only.

It does not include:

- User accounts.
- Administrator accounts.
- Tourist destination records.
- Hotel records.
- Booking records.
- Trip records.
- Personal information.

Destination-dependent features require suitable data to be added separately.

Map features require valid geographical coordinates.

### AI Recommendation Data Requirements

The recommendation engine uses the following destination fields:

- `id`
- `name`
- `state`
- `description`
- `image`
- `category`
- `daily_cost_per_person`
- `best_season`
- `is_active`

Only active destinations with supported categories and positive daily costs are eligible for AI Travel Recommendations.

The daily cost must represent an estimated cost per person per day in Indian Rupees.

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
- Destination image type and size validation.
- Private database configuration excluded from Git.
- Local destination images excluded from Git.
- Database backup files excluded from Git by ignore rules.
- Recommendation input range validation.
- Recommendation category allowlist validation.
- HTTP 403 responses for invalid or missing recommendation CSRF tokens.
- Command-line restrictions for recommendation test scripts.
- Dedicated test database verification before automated recommendation testing.

These measures improve application security but do not constitute a complete independent security audit.

Production deployments require additional security configuration and review.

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

Keep backups and private configuration files outside publicly accessible directories.

## Testing

The following checks have been completed locally:

### User Module Testing

- User registration and login.
- Favourite destination management.
- Booking creation and cancellation.
- Trip expense management.
- Record ownership validation.
- Notification management.
- Account settings and password changes.
- Responsive mobile layout.

### Administrator Testing

- Administrator login.
- Initial administrator creation.
- Repeated administrator setup prevention.
- Destination creation and display.
- Destination editing.
- Destination cost validation.
- Destination recommendation readiness display.
- Destination archive and restore.
- Preservation of destination costs during archive and restore.

### Database Testing

- Database backup and restore.
- Fresh database schema installation.
- Basic application restoration.
- Existing database migration.
- Preservation of existing estimated costs.
- Creation of the nullable daily cost field.
- Transaction rollback for temporary test records.

### Recommendation Testing

- Travel recommendation calculations.
- Recommendation budget validation.
- Recommendation duration validation.
- Recommendation traveller validation.
- Recommendation category validation.
- Recommendation authentication checks.
- Recommendation CSRF protection checks.
- Recommendation dashboard integration.
- Recommendation mobile responsiveness.
- Archived destination exclusion.
- Restored destination inclusion.
- Missing daily cost exclusion.
- Independent recommendation cost fields.
- Smart Recommendations archive and restore integration.
- AI Travel Recommendations archive and restore integration.

### Repository Testing

- Git repository secret scanning.
- Git whitespace validation.
- PHP syntax validation for updated recommendation and admin files.

## Automated Recommendation Testing

The recommendation test scripts must be executed using a dedicated test database named:

```text
bharat_explorer_ai_test
```

Never run the automated data validation tests against the original working database.

### Test Database Setup

1. Open phpMyAdmin.
2. Create a separate database named `bharat_explorer_ai_test`.
3. Import the updated `database/schema.sql` into the test database.
4. Configure a separate development copy of the application to connect to this test database.
5. Populate the destinations table with the sample data listed below.
6. Ensure that the destinations table uses the InnoDB storage engine.
7. Verify that exactly 14 sample destination records exist before running the tests.

### Required Sample Destination Data

The automated tests expect the following 14 active sample destinations.

| Destination | Category | Daily Cost per Person (INR) |
|---|---|---:|
| Taj Mahal | Historical | 1800 |
| Mysore Palace | Historical | 1200 |
| Hampi | Historical | 1300 |
| Goa Beaches | Beach | 1600 |
| Kerala Backwaters | Nature | 2000 |
| Jaipur | Historical | 1800 |
| Golden Temple | Religious | 1200 |
| India Gate | Historical | 1500 |
| Ooty | Hill Station | 1500 |
| Charminar | Historical | 1000 |
| Mangalore | Beach | 1200 |
| Gokarna | Beach | 1400 |
| Dandeli | Adventure | 1500 |
| Bandipur | Wildlife | 1800 |

Store these sample daily costs in `daily_cost_per_person`.

Set `is_active` to `1` for every sample destination.

Populate the other required database fields with suitable test values.

For the isolated test database only, the same illustrative amounts may be used for `estimated_cost` when testing the existing Smart Recommendations module.

Do not assume that these two cost fields should contain identical values in a real installation.

These costs are illustrative values for software testing, not live tourism prices.

The database schema does not automatically insert this sample data.

### Test Execution

Run the following commands from the project root directory:

```bash
php scripts/test_recommendations.php
php scripts/test_recommendation_validation.php
php scripts/test_recommendation_data.php
```

For Windows users using XAMPP PowerShell:

```powershell
& "C:\xampp\php\php.exe" ".\scripts\test_recommendations.php"

& "C:\xampp\php\php.exe" ".\scripts\test_recommendation_validation.php"

& "C:\xampp\php\php.exe" ".\scripts\test_recommendation_data.php"
```

### Automated Test Results

| Test Script | Total Checks | Passed | Failed |
|---|---:|---:|---:|
| Recommendation result test | 1 | 1 | 0 |
| Input validation tests | 18 | 18 | 0 |
| Destination data validation tests | 18 | 18 | 0 |
| Total | 37 | 37 | 0 |

Automated test pass rate: 100%.

These results were obtained during local testing on December 1, 2026, using the dedicated sample database.

The destination data validation script inserts temporary test records within a database transaction and rolls back the transaction after testing.

The script also verifies that:

- The original 14 destination records are preserved.
- Original destination field values remain unchanged.
- Archived destinations are excluded.
- Missing, zero, and negative daily costs are excluded.
- Existing estimated costs do not override daily cost calculations.
- Destinations are sorted by estimated trip expense.
- Remaining budget and budget utilization are calculated correctly.

Database auto-increment counters may advance even when temporary records are rolled back.

Passing these tests does not guarantee that the application is free from all defects or security vulnerabilities.

## Project Structure

```text
Bharat-Explorer/
|
|-- admin/
|   |-- add_destination.php
|   |-- dashboard.php
|   |-- destinations.php
|   |-- edit_destination.php
|   |-- login.php
|   |-- update_destination_status.php
|
|-- database/
|   |-- schema.sql
|   |-- migrations/
|       |-- 001_add_daily_cost_per_person.sql
|
|-- php/
|   |-- db_connection.example.php
|   |-- recommendation_engine.php
|
|-- scripts/
|   |-- create_initial_admin.php
|   |-- test_recommendations.php
|   |-- test_recommendation_validation.php
|   |-- test_recommendation_data.php
|
|-- ai_recommendations.php
|-- recommendations.php
|-- dashboard.php
|-- destinations.php
|-- trip_planner.php
|-- trip_expenses.php
|-- login.php
|-- logout.php
|-- .gitignore
|-- README.md
```

The structure above highlights important project files and is not an exhaustive listing.

Local files such as `php/db_connection.php` and the `images` directory are excluded from the public repository.

## Current Limitations

- Travel costs are approximate estimates.
- Live hotel and transportation prices are not integrated into the recommendation engine.
- Recommendation calculations do not include transportation to and from the destination.
- Recommendation quality depends on the accuracy of destination data.
- The recommendation engine currently uses rule-based logic rather than machine learning.
- Destination images and application records must be configured separately after installation.
- Existing installations require the database migration before using the updated daily cost functionality.

## Future Enhancements

- Machine learning-based destination recommendations.
- Personalized recommendations using user travel history.
- AI-powered itinerary generation.
- Intelligent daily expense distribution.
- Real-time hotel and transportation price integration.
- Weather-aware travel recommendations.
- Multilingual support.
- Progressive Web Application support.
- Offline travel information.
- Advanced administrative analytics.
- Cloud deployment.

## Project Status

The core tourism and travel-planning modules are implemented.

The rule-based travel recommendation feature, database migration, administrator integration, and automated recommendation testing have been completed in the local development environment.

Additional enhancements and production deployment remain future work.

## GitHub Repository

https://github.com/kreddymca5-a11y/Bharat-Explorer

---

Bharat Explorer | Smart Tourism and Travel Planning System