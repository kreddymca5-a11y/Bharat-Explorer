<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Send users who are already logged in to their dashboard.
if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Bharat Explorer is an independent academic tourism and travel planning application for exploring destinations across India, planning trips and managing travel budgets.">

    <title>Bharat Explorer - Smart Tourism &amp; Travel Planner</title>

    <link rel="manifest"
          href="manifest.webmanifest"
          crossorigin="use-credentials">

    <meta name="theme-color" content="#173b63">

    <link rel="icon"
          type="image/png"
          href="icons/icon-192.png">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #173b63;
        }

        .page-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
        }

        .welcome {
            width: 100%;
            max-width: 440px;
            padding: 36px 24px;
            text-align: center;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .logo {
            width: 110px;
            height: 110px;
            border-radius: 24px;
        }

        h1 {
            margin: 20px 0 10px;
            font-size: clamp(28px, 7vw, 36px);
        }

        .subtitle {
            font-size: 16px;
            font-weight: bold;
            color: #1769aa;
            margin: 0 0 18px;
        }

        p {
            color: #526477;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        .button {
            display: block;
            padding: 14px;
            margin-top: 12px;
            border: 2px solid #173b63;
            border-radius: 8px;
            font-weight: bold;
            text-decoration: none;
        }

        .primary {
            background: #173b63;
            color: white;
        }

        .secondary {
            background: white;
            color: #173b63;
        }

        .button:hover {
            opacity: 0.85;
        }

        .button:focus-visible,
        a:focus-visible {
            outline: 3px solid #f58220;
            outline-offset: 3px;
        }

        .project-notice {
            margin-top: 24px;
            padding: 15px;
            background: #f2f5f9;
            border-left: 4px solid #1769aa;
            border-radius: 8px;
            text-align: left;
        }

        .project-notice strong {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            color: #173b63;
        }

        .project-notice p {
            margin: 0;
            font-size: 13px;
            line-height: 1.7;
            color: #526477;
        }

        /* Website transparency footer */

        .site-footer {
            width: 100%;
            background: #173b63;
            color: white;
            text-align: center;
            padding: 28px 20px;
        }

        .footer-container {
            max-width: 1050px;
            margin: 0 auto;
        }

        .footer-links {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px 25px;
            margin-bottom: 20px;
        }

        .footer-links a {
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        .footer-divider {
            border: 0;
            border-top: 1px solid rgba(255, 255, 255, 0.25);
            margin: 20px 0;
        }

        .footer-project {
            color: white;
            font-size: 14px;
            font-weight: bold;
            margin: 10px 0;
        }

        .footer-disclaimer {
            color: #dbeafe;
            font-size: 13px;
            line-height: 1.7;
            margin: 10px auto;
            max-width: 700px;
        }

        .footer-contact {
            color: #dbeafe;
            font-size: 13px;
            margin: 15px 0;
        }

        .footer-contact a {
            color: white;
            overflow-wrap: anywhere;
        }

        .footer-copyright {
            color: #dbeafe;
            font-size: 12px;
            margin: 15px 0 0;
        }

        @media (max-width: 600px) {

            .page-content {
                padding: 20px 15px;
            }

            .welcome {
                padding: 28px 20px;
            }

            .logo {
                width: 95px;
                height: 95px;
            }

            .footer-links {
                gap: 15px;
            }

            .footer-links a {
                font-size: 13px;
            }

            .site-footer {
                padding: 24px 15px;
            }

        }

    </style>

    <link rel="stylesheet" href="css/pwa.css">

    <link rel="apple-touch-icon"
          href="icons/icon-192.png">

</head>

<body>

    <div class="page-content">

        <main class="welcome">

            <img
                src="icons/icon-192.png"
                alt="Bharat Explorer logo"
                class="logo"
            >

            <h1>Bharat Explorer</h1>

            <p class="subtitle">
                Smart Tourism &amp; Travel Planner
            </p>

            <p>
                Discover destinations across India,
                plan your trips, explore intelligent
                travel recommendations and manage
                your travel budgets.
            </p>

            <a href="login.php"
               class="button primary">

                Login

            </a>

            <a href="register.php"
               class="button secondary">

                Create Account

            </a>

            <!-- Independent Project Information -->

            <div class="project-notice">

                <strong>About Bharat Explorer</strong>

                <p>
                    Bharat Explorer is an independent academic
                    tourism and travel planning project.
                    It is not an official government tourism
                    website or commercial travel agency.
                    Booking features are for demonstration
                    purposes, and no online payments are processed.
                </p>

            </div>

            <!-- Bharat Explorer PWA Panel -->

            <section
                id="pwaPanel"
                class="pwa-panel"
                aria-labelledby="pwaHeading"
                hidden>

                <h3 id="pwaHeading">
                    Bharat Explorer App
                </h3>

                <p
                    id="pwaStatus"
                    class="pwa-status"
                    role="status"
                    aria-live="polite">

                    Checking application availability...

                </p>

                <div class="pwa-actions">

                    <button
                        type="button"
                        id="pwaInstallButton"
                        class="pwa-button"
                        hidden>

                        Install Bharat Explorer

                    </button>

                    <button
                        type="button"
                        id="pwaUpdateButton"
                        class="pwa-button pwa-update-button"
                        hidden>

                        Update Application

                    </button>

                </div>

                <details
                    id="pwaInstallHelp"
                    class="pwa-help"
                    hidden>

                    <summary>
                        How to install Bharat Explorer
                    </summary>

                    <p>
                        <strong>Android:</strong>
                        Open the browser menu and look for
                        Install app or Add to Home screen.
                    </p>

                    <p>
                        <strong>iPhone or iPad:</strong>
                        Open Safari, select Share and then
                        Add to Home Screen.
                    </p>

                    <p>
                        <strong>Desktop:</strong>
                        Look for the installation icon in the
                        address bar or the browser menu.
                    </p>

                    <p>
                        Installation availability depends on your
                        browser and device. Travel information and
                        account features require a server connection.
                    </p>

                </details>

            </section>

        </main>

    </div>

    <!-- Website Transparency Footer -->

    <footer class="site-footer">

        <div class="footer-container">

            <nav
                class="footer-links"
                aria-label="Website information">

                <a href="about.php">
                    About Us
                </a>

                <a href="privacy_policy.php">
                    Privacy Policy
                </a>

                <a href="terms_conditions.php">
                    Terms &amp; Conditions
                </a>

                <a href="contact.php">
                    Contact Us
                </a>

            </nav>

            <hr class="footer-divider">

            <p class="footer-project">

                Independent Academic Tourism Project

            </p>

            <p class="footer-disclaimer">

                Bharat Explorer provides tourism information
                and travel planning assistance. Destination
                costs, hotel listings and booking records may
                contain demonstration data. Users should
                independently verify travel information
                before making actual reservations.

            </p>

            <p class="footer-contact">

                Support:

                <a href="mailto:bharatexplorer.project@gmail.com">

                    bharatexplorer.project@gmail.com

                </a>

            </p>

            <p class="footer-copyright">

                &copy; <?= date("Y") ?> Bharat Explorer.
                All rights reserved.

            </p>

        </div>

    </footer>

    <script src="js/pwa.js" defer></script>

</body>

</html>