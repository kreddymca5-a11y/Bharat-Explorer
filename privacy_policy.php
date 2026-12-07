<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="description"
          content="Privacy Policy for Bharat Explorer travel planning application.">

    <meta name="theme-color" content="#173b63">

    <title>Privacy Policy - Bharat Explorer</title>

    <link rel="icon"
          type="image/png"
          href="icons/icon-192.png">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #334155;
            line-height: 1.8;
        }

        header {
            background: #173b63;
            color: white;
            padding: 35px 20px;
            text-align: center;
        }

        header h1 {
            margin: 0 0 10px;
        }

        header p {
            margin: 0;
        }

        nav {
            background: white;
            padding: 15px;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 20px;
            border-bottom: 1px solid #e2e8f0;
        }

        nav a {
            color: #173b63;
            font-weight: bold;
            text-decoration: none;
        }

        nav a:hover {
            text-decoration: underline;
        }

        main {
            width: 92%;
            max-width: 950px;
            margin: 30px auto;
            padding: 35px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h2 {
            color: #173b63;
            margin-top: 30px;
            font-size: 22px;
        }

        .notice {
            padding: 18px;
            background: #eaf2fa;
            border-left: 4px solid #173b63;
            border-radius: 6px;
        }

        a {
            color: #1769aa;
        }

        .home-button {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 25px;
            background: #173b63;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .home-button:hover {
            background: #12558b;
        }

        footer {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 22px;
            margin-top: 40px;
        }

        @media (max-width: 600px) {

            main {
                padding: 20px;
                margin: 20px auto;
            }

            header h1 {
                font-size: 26px;
            }

            h2 {
                font-size: 20px;
            }

        }

    </style>

</head>

<body>

<header>

    <h1>Privacy Policy</h1>

    <p>Bharat Explorer - Smart Tourism &amp; Travel Planner</p>

</header>

<nav aria-label="Main navigation">
    <a href="index.php">Home</a>
    <a href="about.php">About Us</a>
    <a href="privacy_policy.php" aria-current="page">Privacy Policy</a>
    <a href="terms_conditions.php">Terms and Conditions</a>
    <a href="contact.php">Contact Us</a>
    <a href="login.php">Login</a>
    <a href="register.php">Create Account</a>
</nav>

<main>

    <p>
        <strong>Last updated:</strong>
        December 7, 2026
    </p>

    <div class="notice">

        Bharat Explorer respects user privacy.
        This policy explains how information is collected,
        used and protected when you use our application.

    </div>

    <h2>1. About Bharat Explorer</h2>

    <p>
        Bharat Explorer is an independent educational tourism
        and travel planning application developed to help
        users explore destinations across India, plan trips,
        manage travel budgets and receive rule-based travel
        recommendations.
    </p>

    <p>
        Bharat Explorer is not an official government
        tourism website.
    </p>

    <h2>2. Information We Collect</h2>

    <p>
        Depending on the features you use, the application
        may collect and store the following information:
    </p>

    <ul>

        <li>Name and email address.</li>

        <li>Account authentication information.</li>

        <li>Selected travel destinations.</li>

        <li>Travel dates and trip preferences.</li>

        <li>Estimated budgets and travel expenses.</li>

        <li>Saved itineraries and favourite destinations.</li>

        <li>Booking records and submitted reviews.</li>

    </ul>

    <h2>3. How We Use Your Information</h2>

    <p>
        Information is used to provide and maintain
        application functionality, including:
    </p>

    <ul>

        <li>Creating and managing user accounts.</li>

        <li>Authenticating registered users.</li>

        <li>Providing personalised travel planning features.</li>

        <li>Managing saved trips and itineraries.</li>

        <li>Calculating travel budgets and expenses.</li>

        <li>Providing application notifications.</li>

        <li>Maintaining application security.</li>

    </ul>

    <h2>4. Passwords and Account Security</h2>

    <p>
        Account passwords are stored using password hashing
        rather than plain-text storage.
    </p>

    <p>
        The application uses authentication, session management
        and access controls to help protect user accounts.
        However, no online system can guarantee complete security.
    </p>

    <p>
        Users should choose strong passwords and keep their
        login credentials confidential.
    </p>

    <p>
        To help prevent unauthorized access and repeated
        password guessing, Bharat Explorer monitors login
        attempts for user and administrator accounts.
    </p>

    <p>
        The application processes submitted email addresses
        and client IP addresses to create keyed hash identifiers
        for login rate limiting. The tracking table stores
        these identifiers, attempt counts, account types,
        tracking scopes and relevant timestamps.
    </p>

    <p>
        These identifiers are used for security purposes
        and are not considered fully anonymous information.
        Passwords are not stored in the login attempt
        tracking table.
    </p>

    <p>
        Excessive login attempts may result in temporary
        login restrictions to help protect accounts
        and application services.
    </p>

    <h2>5. Cookies and Browser Storage</h2>

    <p>
        Bharat Explorer uses session cookies to maintain
        authenticated user sessions.
    </p>

    <p>
        The hosting provider may also use cookies for
        security and service operation.
    </p>

    <p>
        The Progressive Web Application may use service workers
        and browser cache storage to provide installation,
        application updates and a public offline fallback page.
    </p>

    <p>
        The application's service worker is designed not to
        cache authenticated PHP pages or private account data.
    </p>

    <p>
        Authentication session cookies use HttpOnly and
        SameSite protections. Secure cookie protection is
        applied when the application detects an HTTPS
        connection.
    </p>

    <p>
        Logging out through the application ends the
        authenticated session and removes its session cookie.
    </p>

    <h2>6. Third-Party Services</h2>

    <p>
        Bharat Explorer uses external services and libraries
        to support certain application features.
    </p>

    <ul>

        <li>
            Open-Meteo for weather information and forecasts.
        </li>

        <li>
            OpenStreetMap for map information.
        </li>

        <li>
            Leaflet for interactive map functionality.
        </li>

        <li>
            Google Maps for external navigation links.
        </li>

        <li>
            External content delivery networks for
            application libraries.
        </li>

        <li>
            InfinityFree for website hosting.
        </li>

    </ul>

    <p>
        These services may process technical information,
        such as IP addresses, browser information and
        requested destination coordinates, according to
        their respective privacy policies.
    </p>

    <h2>7. Location Information</h2>

    <p>
        Travel maps and weather recommendations use
        destination coordinates to display relevant information.
    </p>

    <p>
        Bharat Explorer provides a Smart Directions feature
        that helps users obtain travel directions to
        selected destinations.
    </p>

    <p>
        When users request directions using their current
        location, the application may request permission
        through the browser's geolocation service.
    </p>

    <p>
        Providing access to your current location is optional.
        Users may deny location permission, manually enter
        a starting location or choose to use Google Maps
        to determine their starting location.
    </p>

    <p>
        Current location coordinates obtained through the
        Smart Directions feature are processed within the
        browser and are not stored in the Bharat Explorer
        application database by this feature.
    </p>

    <p>
        When users choose to open directions using their
        current location, the starting location coordinates
        and selected destination coordinates are included
        in the navigation link sent to Google Maps.
        Manually entered starting locations are also shared
        with Google Maps when opening directions.
    </p>

    <p>
        Google Maps and other external navigation services
        may request access to device location and process
        location information according to their respective
        privacy policies and permission settings.
    </p>

    <p>
        Users can manage or revoke location permissions
        at any time through their browser or device settings.
    </p>

    <h2>8. Bookings and Payments</h2>

    <p>
        Bharat Explorer currently provides travel planning
        and demonstration booking functionality.
    </p>

    <p>
        Application booking records do not represent
        confirmed commercial reservations.
    </p>

    <p>
        The application does not currently process
        online payments or request credit card,
        debit card or banking information.
    </p>

    <h2>9. Information Sharing</h2>

    <p>
        Bharat Explorer does not sell user personal information.
    </p>

    <p>
        Information may be processed by hosting and external
        service providers when necessary to operate
        application features, or disclosed when legally required.
    </p>

    <h2>10. Data Retention</h2>

    <p>
        Account information and saved travel records may
        remain in the application database while required
        for account management and application functionality.
    </p>

    <p>
        Backup copies may retain information for a period
        after changes or deletion.
    </p>

    <p>
        Login attempt tracking records become eligible for
        automatic removal when they have not been updated
        for more than 24 hours and no active login
        restriction remains.
    </p>

    <p>
        Automatic cleanup runs periodically during login
        activity. Records may therefore remain longer
        when cleanup has not yet occurred.
    </p>

    <h2>11. User Privacy Choices</h2>

    <p>
        Registered users can access available account settings
        to update their profile information and password.
    </p>

    <p>
        Users may request correction or deletion of their
        personal information from the application administrator.
    </p>

    <p>
        Users can also manage cookies and application storage
        through their browser settings.
    </p>

    <h2>12. Children's Privacy</h2>

    <p>
        Bharat Explorer is not specifically directed
        towards children.
    </p>

    <p>
        Children should use online services with appropriate
        parental or guardian guidance.
    </p>

    <h2>13. Changes to This Privacy Policy</h2>

    <p>
        This privacy policy may be updated when application
        features, data practices or applicable requirements change.
    </p>

    <p>
        Updated versions will be published on this page
        with a revised update date.
    </p>

    <h2>14. Contact Information</h2>

    <p>
        For questions regarding privacy, account information
        or personal data requests, please contact the
        Bharat Explorer application administrator.
    </p>

    <p>
        Website:
        <a href="https://bharatexplorer.page.gd/">
            bharatexplorer.page.gd
        </a>
    </p>

    <p>
        Support Email:
        <a href="mailto:bharatexplorer.project@gmail.com">
            bharatexplorer.project@gmail.com
        </a>
    </p>

    <p>
        For further assistance, visit our
        <a href="contact.php">Contact Us page</a>.
    </p>

    <a href="index.php" class="home-button">
        Back to Home
    </a>

</main>

<footer>

    &copy; <?= date("Y") ?> Bharat Explorer.
    All rights reserved.

</footer>

</body>

</html>
