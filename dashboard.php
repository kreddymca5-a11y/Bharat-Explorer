<?php

declare(strict_types=1);

require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Redirect users who are not logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Traveler';

if ($user_id < 1) {
    header('Location: login.php');
    exit;
}


// Prevent caching of authenticated dashboard content.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Generate a secure logout CSRF token.
if (
    !isset($_SESSION["logout_csrf_token"]) ||
    !is_string($_SESSION["logout_csrf_token"]) ||
    strlen($_SESSION["logout_csrf_token"]) !== 64
) {
    $_SESSION["logout_csrf_token"] = bin2hex(random_bytes(32));
}

// Safely display HTML content.
function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}


/* =========================================
   DASHBOARD STATISTICS
========================================= */

$unread_count = null;
$saved_itinerary_count = null;

try {

    require_once __DIR__ . '/php/db_connection.php';

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Load unread notifications.
    $stmt = $conn->prepare(
        'SELECT COUNT(*)
         FROM notifications
         WHERE user_id = :user_id
           AND is_read = 0'
    );

    $stmt->execute([
        'user_id' => $user_id
    ]);

    $unread_count = (int) $stmt->fetchColumn();

    // Count the current user's saved itineraries.
    $stmt = $conn->prepare(
        'SELECT COUNT(*)
         FROM saved_itineraries
         WHERE user_id = :user_id'
    );

    $stmt->execute([
        'user_id' => $user_id
    ]);

    $saved_itinerary_count = (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log(
        'Dashboard statistics: ' . $e->getMessage()
    );
}


/* =========================================
   INTELLIGENT TRAVEL PLANNING FEATURES
========================================= */

$smartCards = [

    [
        'icon' => "\u{1F916}",
        'title' => 'AI Travel Recommendations',
        'description' => 'Discover suitable tourist destinations based on your total budget, travel duration, number of travellers and personal interests.',
        'url' => 'ai_recommendations.php',
        'button' => 'Get AI Recommendations',
        'style' => 'ai-recommendation-button'
    ],

    [
        'icon' => "\u{1F5D3}\u{FE0F}",
        'title' => 'Intelligent Itinerary Generator',
        'description' => 'Generate personalized day-by-day travel plans with morning, afternoon and evening activities based on your interests and budget.',
        'url' => 'itinerary.php',
        'button' => 'Generate Intelligent Itinerary',
        'style' => 'itinerary-button'
    ],

    [
        'icon' => "\u{1F4B0}",
        'title' => 'Smart Budget Planner',
        'description' => 'Automatically distribute your travel budget across accommodation, food, transport and sightseeing. Review daily budget estimates.',
        'url' => 'budget_planner.php',
        'button' => 'Plan Your Budget',
        'style' => 'budget-button'
    ],

    [
        'icon' => "\u{1F4BE}",
        'title' => 'Saved Itineraries',
        'description' => 'Access your saved travel plans, traveller counts, daily activities and expense estimates. Edit expenses or print your itinerary.',
        'url' => 'saved_itineraries.php',
        'button' => 'View Saved Itineraries',
        'style' => 'expense-button'
    ]
];


/* =========================================
   GENERAL TOURISM FEATURES
========================================= */

$cards = [

    [
        'icon' => "\u{1F30D}",
        'title' => 'Explore Destinations',
        'description' => 'Discover beautiful tourist places, historical monuments and natural attractions.',
        'url' => 'destinations.php',
        'button' => 'Explore Now',
        'style' => ''
    ],

    [
        'icon' => "\u{1F4C5}",
        'title' => 'Book Destination',
        'description' => 'Plan your journey and book your preferred tourist destination.',
        'url' => 'booking.php',
        'button' => 'Book Now',
        'style' => ''
    ],

    [
        'icon' => "\u{1F4CB}",
        'title' => 'My Bookings',
        'description' => 'View and manage your existing destination bookings.',
        'url' => 'my_bookings.php',
        'button' => 'View Bookings',
        'style' => ''
    ],

    [
        'icon' => "\u{1F3E8}",
        'title' => 'Explore Hotels',
        'description' => 'Discover hotels and filter accommodation according to your budget.',
        'url' => 'php/hotels.php',
        'button' => 'Explore Hotels',
        'style' => ''
    ],

    [
        'icon' => "\u{2764}\u{FE0F}",
        'title' => 'My Favourites',
        'description' => 'View and manage your saved favourite tourist destinations.',
        'url' => 'my_favorites.php',
        'button' => 'View Favourites',
        'style' => 'favorite-button'
    ],

    [
        'icon' => "\u{1F5FA}\u{FE0F}",
        'title' => 'Smart Trip Planner',
        'description' => 'Create personalized travel plans, select destinations and dates, and estimate your trip budget.',
        'url' => 'trip_planner.php',
        'button' => 'Plan Your Trip',
        'style' => ''
    ],

    [
        'icon' => "\u{1F9F3}",
        'title' => 'My Trips',
        'description' => 'View and manage your saved trip plans, travel duration, budget details and trip status.',
        'url' => 'my_trips.php',
        'button' => 'View My Trips',
        'style' => ''
    ],

    [
        'icon' => "\u{1F4B3}",
        'title' => 'Trip Expense Tracker',
        'description' => 'Track actual travel expenses, manage your budget, monitor remaining funds and visualize spending.',
        'url' => 'trip_expenses.php',
        'button' => 'Manage Expenses',
        'style' => 'expense-button'
    ],

    [
        'icon' => "\u{1F4CD}",
        'title' => 'Interactive Destination Map',
        'description' => 'Explore destinations across India using an interactive map, search locations and get directions.',
        'url' => 'destination_map.php',
        'button' => 'Explore Map',
        'style' => 'map-button'
    ],

    [
        'icon' => "\u{2728}",
        'title' => 'Smart Recommendations',
        'description' => 'Discover personalized tourist destinations based on your budget, interests and preferred state.',
        'url' => 'recommendations.php',
        'button' => 'Get Recommendations',
        'style' => 'recommendation-button'
    ],

    [
        'icon' => "\u{1F326}\u{FE0F}",
        'title' => 'Live Weather Information',
        'description' => 'Check current weather, temperature, humidity, rain probability, forecasts and travel suggestions.',
        'url' => 'weather.php',
        'button' => 'Check Live Weather',
        'style' => 'weather-button'
    ]
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Dashboard - Bharat Explorer</title>

    <style>

        /* =====================================
           GENERAL DESIGN
        ===================================== */

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #263238;
            margin: 0;
        }

        h2,
        h3 {
            color: #173b63;
        }


        /* =====================================
           HEADER
        ===================================== */

        header {
            background: #173b63;
            color: white;
            padding: 20px 30px 30px;
        }

        .header-inner {
            max-width: 1300px;
            margin: auto;
        }

        .header-actions {
            display: flex;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 10px;
        }

        .header-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 14px;
            border: 1px solid rgba(255,255,255,0.6);
            border-radius: 7px;
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .header-link:hover,
        .header-link:focus-visible {
            background: white;
            color: #173b63;
        }

        .notification-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 22px;
            height: 22px;
            padding: 0 6px;
            border-radius: 999px;
            background: #dc3545;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }

        .header-brand {
            text-align: center;
        }

        .header-brand h1 {
            margin: 14px 0 10px;
            font-size: 36px;
        }

        .header-brand p {
            margin-bottom: 0;
        }


        /* =====================================
           MAIN CONTAINER
        ===================================== */

        .container {
            max-width: 1300px;
            margin: 35px auto;
            padding: 20px;
        }


        /* =====================================
           WELCOME SECTION
        ===================================== */

        .welcome {
            background: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .welcome h2 {
            margin-top: 0;
            font-size: 28px;
        }

        .welcome p {
            color: #555;
            line-height: 1.6;
        }


        /* =====================================
           QUICK STATISTICS
        ===================================== */

        .quick-stats {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%,220px),1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.07);
        }

        .stat-card h3 {
            margin: 8px 0;
            font-size: 16px;
        }

        .stat-number {
            color: #1769aa;
            font-size: 32px;
            font-weight: bold;
            margin: 12px 0;
        }

        .stat-link {
            color: #1769aa;
            font-size: 14px;
            text-decoration: none;
            font-weight: bold;
        }

        .stat-link:hover {
            text-decoration: underline;
        }


        /* =====================================
           SECTION HEADINGS
        ===================================== */

        .section-heading {
            margin: 35px 0 20px;
        }

        .section-heading h2 {
            margin: 0 0 10px;
            font-size: 25px;
        }

        .section-heading p {
            margin: 0;
            color: #555;
            line-height: 1.6;
        }


        /* =====================================
           SMART TRAVEL PLANNING SECTION
        ===================================== */

        .smart-section {
            background: #eaf1fa;
            border: 1px solid #d7e3f2;
            border-radius: 14px;
            padding: 25px;
            margin-bottom: 40px;
        }

        .smart-section .section-heading {
            margin-top: 0;
        }

        .smart-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%,250px),1fr));
            gap: 20px;
        }

        .smart-card {
            border-top: 4px solid #1769aa;
        }


        /* =====================================
           GENERAL FEATURE CARDS
        ===================================== */

        .grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%,250px),1fr));
            gap: 25px;
        }

        .card {
            background: white;
            padding: 30px 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: transform 0.3s;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .icon {
            font-size: 45px;
            margin-bottom: 15px;
        }

        .card h3 {
            color: #173b63;
            margin: 10px 0;
            font-size: 20px;
        }

        .card p {
            color: #555;
            line-height: 1.6;
            margin-bottom: 20px;
            flex-grow: 1;
        }


        /* =====================================
           BUTTONS
        ===================================== */

        .button {
            display: inline-block;
            padding: 12px 20px;
            background: #1769aa;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 14px;
            line-height: 1.5;
        }

        .button:hover {
            filter: brightness(0.88);
        }

        .button:focus-visible,
        .stat-link:focus-visible {
            outline: 3px solid #1769aa;
            outline-offset: 4px;
        }

        .favorite-button,
        .logout-button {
            background: #dc3545;
        }

        .expense-button {
            background: #198754;
        }

        .review-button {
            background: #e0a800;
            color: #173b63;
        }

        .map-button {
            background: #6f42c1;
        }

        .recommendation-button {
            background: #00897b;
        }

        .ai-recommendation-button {
            background: linear-gradient(
                135deg,
                #173b63,
                #6f42c1
            );
        }

        .itinerary-button {
            background: #00838f;
        }

        .budget-button {
            background: #198754;
        }

        .weather-button {
            background: #0284c7;
        }


        /* =====================================
           INFORMATION NOTE
        ===================================== */

        .planning-note {
            background: white;
            border-left: 4px solid #1769aa;
            padding: 15px 18px;
            border-radius: 6px;
            margin-top: 22px;
            color: #455a64;
            font-size: 14px;
            line-height: 1.6;
        }


        /* =====================================
           LOGOUT AND FOOTER
        ===================================== */

        .logout-section {
            text-align: center;
            margin-top: 40px;
        }

        footer {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }


        /* =====================================
           RESPONSIVE DESIGN
        ===================================== */

        @media (max-width: 600px) {

            header {
                padding: 15px 15px 25px;
            }

            .header-brand h1 {
                font-size: 26px;
            }

            .container {
                margin: 20px auto;
                padding: 15px;
            }

            .welcome {
                padding: 20px;
            }

            .welcome h2 {
                font-size: 23px;
            }

            .smart-section {
                padding: 15px;
            }

            .grid,
            .smart-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .card {
                padding: 25px 15px;
            }

            .button {
                width: 100%;
                text-align: center;
            }

            .section-heading h2 {
                font-size: 22px;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            .card {
                transition: none;
            }

            .card:hover {
                transform: none;
            }
        }

    </style>

    <link rel="manifest" href="manifest.webmanifest" crossorigin="use-credentials">
    <meta name="theme-color" content="#173b63">
    <link rel="icon" type="image/png" href="icons/icon-192.png">
    <link rel="stylesheet" href="css/pwa.css">
    <link rel="apple-touch-icon" href="icons/icon-192.png">
</head>

<body>


<!-- =========================================
     HEADER
========================================= -->

<header>

    <div class="header-inner">

        <nav
            class="header-actions"
            aria-label="Account navigation"
        >

            <!-- NOTIFICATIONS -->

            <a
                href="notifications.php"
                class="header-link"

                <?php if (
                    $unread_count !== null &&
                    $unread_count > 0
                ): ?>

                    aria-label="Notifications, <?= $unread_count ?> unread"

                <?php endif; ?>
            >

                <span aria-hidden="true">
                    &#128276;
                </span>

                Notifications

                <?php if (
                    $unread_count !== null &&
                    $unread_count > 0
                ): ?>

                    <span
                        class="notification-count"
                        aria-hidden="true"
                    >

                        <?= $unread_count ?>

                    </span>

                <?php endif; ?>

            </a>


            <!-- SETTINGS -->

            <a
                href="settings.php"
                class="header-link"
            >

                <span aria-hidden="true">
                    &#9881;&#65039;
                </span>

                Settings

            </a>

        </nav>


        <div class="header-brand">

            <h1>Bharat Explorer</h1>

            <p>
                Discover the Beauty of India
            </p>

        </div>

    </div>

</header>


<main class="container">
    <!-- Bharat Explorer PWA Panel -->
    <section
        id="pwaPanel"
        class="pwa-panel"
        aria-labelledby="pwaHeading"
        hidden>

        <h3 id="pwaHeading">Bharat Explorer App</h3>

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

        <details id="pwaInstallHelp" class="pwa-help" hidden>

            <summary>How to install Bharat Explorer</summary>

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


    <!-- =====================================
         WELCOME SECTION
    ===================================== -->

    <section class="welcome">

        <h2>

            Welcome, <?= escapeHtml($user_name) ?>!

        </h2>

        <p>

            Explore India, discover destinations,
            generate intelligent travel itineraries
            and plan your next adventure.

        </p>

    </section>


    <!-- =====================================
         QUICK STATISTICS
    ===================================== -->

    <section
        class="quick-stats"
        aria-label="Account overview"
    >

        <div class="stat-card">

            <h3>
                📋 Saved Itineraries
            </h3>

            <div class="stat-number">

                <?= $saved_itinerary_count === null
                    ? 'Unavailable'
                    : $saved_itinerary_count ?>

            </div>

            <a
                href="saved_itineraries.php"
                class="stat-link"
            >

                View Saved Plans

            </a>

        </div>


        <div class="stat-card">

            <h3>
                🔔 Unread Notifications
            </h3>

            <div class="stat-number">

                <?= $unread_count === null
                    ? 'Unavailable'
                    : $unread_count ?>

            </div>

            <a
                href="notifications.php"
                class="stat-link"
            >

                View Notifications

            </a>

        </div>


        <div class="stat-card">

            <h3>
                ✨ Smart Planning Tools
            </h3>

            <div class="stat-number">

                <?= count($smartCards) ?>

            </div>

            <a
                href="#smart-planning"
                class="stat-link"
            >

                Explore Planning Tools

            </a>

        </div>

    </section>


    <!-- =====================================
         INTELLIGENT TRAVEL PLANNING
    ===================================== -->

    <section
        class="smart-section"
        id="smart-planning"
    >

        <div class="section-heading">

            <h2>
                🤖 Smart & Intelligent Travel Planning
            </h2>

            <p>

                Discover personalized destinations,
                generate daily itineraries and
                manage your estimated travel budget.

            </p>

        </div>


        <div class="smart-grid">

            <?php foreach ($smartCards as $card): ?>

                <article class="card smart-card">

                    <div
                        class="icon"
                        aria-hidden="true"
                    >

                        <?= escapeHtml($card['icon']) ?>

                    </div>


                    <h3>

                        <?= escapeHtml($card['title']) ?>

                    </h3>


                    <p>

                        <?= escapeHtml(
                            $card['description']
                        ) ?>

                    </p>


                    <a

                        href="<?= escapeHtml(
                            $card['url']
                        ) ?>"

                        class="button <?= escapeHtml(
                            $card['style']
                        ) ?>"

                    >

                        <?= escapeHtml(
                            $card['button']
                        ) ?>

                    </a>

                </article>

            <?php endforeach; ?>

        </div>


        <div class="planning-note">

            <strong>Planning information:</strong>

            Intelligent recommendations and itineraries
            use rule-based algorithms.

            Budget amounts are planning estimates,
            not verified prices or actual expenses.

            Use the Trip Expense Tracker to record
            your actual travel spending.

        </div>

    </section>


    <!-- =====================================
         GENERAL TOURISM FEATURES
    ===================================== -->

    <section>

        <div class="section-heading">

            <h2>
                🌍 Explore & Manage Your Travel
            </h2>

            <p>

                Discover destinations, book trips,
                explore hotels and manage your
                travel experience.

            </p>

        </div>


        <div class="grid">

            <?php foreach ($cards as $card): ?>

                <article class="card">

                    <div
                        class="icon"
                        aria-hidden="true"
                    >

                        <?= escapeHtml($card['icon']) ?>

                    </div>


                    <h3>

                        <?= escapeHtml($card['title']) ?>

                    </h3>


                    <p>

                        <?= escapeHtml(
                            $card['description']
                        ) ?>

                    </p>


                    <a

                        href="<?= escapeHtml(
                            $card['url']
                        ) ?>"

                        class="button <?= escapeHtml(
                            $card['style']
                        ) ?>"

                    >

                        <?= escapeHtml(
                            $card['button']
                        ) ?>

                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- =====================================
         LOGOUT
    ===================================== -->

    <div class="logout-section">

        <form method="POST" action="logout.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeHtml($_SESSION['logout_csrf_token']) ?>"
            >

            <button
                type="submit"
                class="button logout-button"
                style="border: none; cursor: pointer; font: inherit;"
            >
                Logout
            </button>

        </form>

    </div>

</main>


<!-- =========================================
     FOOTER
========================================= -->

<footer>

    <p>

        &copy; <?= date('Y') ?>

        Bharat Explorer | Explore Incredible India

    </p>

</footer>

<script src="js/pwa.js" defer></script>
</body>

</html>