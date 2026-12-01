
<?php
session_start();

// Redirect users who are not logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Traveler';

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Load unread notifications for the logged-in user.
$unread_count = null;

try {
    require_once __DIR__ . '/php/db_connection.php';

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

} catch (PDOException $e) {
    error_log(
        'Dashboard notification count: ' . $e->getMessage()
    );
}

// Dashboard features.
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
        'icon' => "\u{1F4B0}",
        'title' => 'Trip Expense Tracker',
        'description' => 'Track travel expenses, manage your budget, monitor remaining funds and visualize spending.',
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

    // NEW: AI Travel Recommendations.
    [
        'icon' => "\u{1F916}",
        'title' => 'AI Travel Recommendations',
        'description' => 'Discover personalized destinations based on your total budget, trip duration, number of travellers and travel interests.',
        'url' => 'ai_recommendations.php',
        'button' => 'Get AI Recommendations',
        'style' => 'ai-recommendation-button'
    ],

    [
        'icon' => "\u{1F5D3}\u{FE0F}",
        'title' => 'Smart Travel Itinerary',
        'description' => 'Generate day-by-day travel itineraries, plan sightseeing activities and calculate your budget.',
        'url' => 'itinerary.php',
        'button' => 'Generate Itinerary',
        'style' => 'itinerary-button'
    ],
    [
        'icon' => "\u{1F4BE}",
        'title' => 'Saved Itineraries',
        'description' => 'View saved day-by-day itineraries, check planned activities and review or edit daily expenses.',
        'url' => 'saved_itineraries.php',
        'button' => 'View Saved Itineraries',
        'style' => 'expense-button'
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

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard - Bharat Explorer</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            margin: 0;
        }

        header {
            background: #173b63;
            color: white;
            padding: 20px 30px 30px;
        }

        .header-inner {
            max-width: 1200px;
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
            border: 1px solid rgba(255, 255, 255, 0.6);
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
        }

        .header-brand p {
            margin-bottom: 0;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }

        .welcome {
            background: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        h2 {
            color: #173b63;
        }

        .grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%, 250px), 1fr));
            gap: 25px;
        }

        .card {
            background: white;
            padding: 30px 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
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
        }

        .card p {
            color: #555;
            line-height: 1.6;
            margin-bottom: 20px;
            flex-grow: 1;
        }

        .button {
            display: inline-block;
            padding: 12px 25px;
            background: #1769aa;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }

        .button:hover {
            filter: brightness(0.88);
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

        /* NEW: AI recommendation button */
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

        .weather-button {
            background: #0284c7;
        }

        .logout-section {
            text-align: center;
            margin-top: 35px;
        }

        footer {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }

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

            .grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .card {
                padding: 25px 15px;
            }
        }

    </style>

</head>

<body>

<header>

    <div class="header-inner">

        <nav class="header-actions"
             aria-label="Account navigation">

            <a
                href="notifications.php"
                class="header-link"

                <?php if ($unread_count !== null && $unread_count > 0): ?>

                    aria-label="Notifications, <?= $unread_count ?> unread"

                <?php endif; ?>
            >

                <span aria-hidden="true">&#128276;</span>

                Notifications

                <?php if ($unread_count !== null && $unread_count > 0): ?>

                    <span class="notification-count"
                          aria-hidden="true">

                        <?= $unread_count ?>

                    </span>

                <?php endif; ?>

            </a>

            <a href="settings.php"
               class="header-link">

                <span aria-hidden="true">&#9881;&#65039;</span>

                Settings

            </a>

        </nav>

        <div class="header-brand">

            <h1>Bharat Explorer</h1>

            <p>Discover the Beauty of India</p>

        </div>

    </div>

</header>

<main class="container">

    <section class="welcome">

        <h2>
            Welcome, <?= escapeHtml($user_name) ?>!
        </h2>

        <p>
            Explore India, discover destinations
            and plan your next adventure.
        </p>

    </section>

    <div class="grid">

        <?php foreach ($cards as $card): ?>

            <div class="card">

                <div class="icon" aria-hidden="true">

                    <?= escapeHtml($card['icon']) ?>

                </div>

                <h3>
                    <?= escapeHtml($card['title']) ?>
                </h3>

                <p>
                    <?= escapeHtml($card['description']) ?>
                </p>

                <a
                    href="<?= escapeHtml($card['url']) ?>"
                    class="button <?= escapeHtml($card['style']) ?>"
                >

                    <?= escapeHtml($card['button']) ?>

                </a>

            </div>

        <?php endforeach; ?>

    </div>

    <div class="logout-section">

        <a href="logout.php"
           class="button logout-button">

            Logout

        </a>

    </div>

</main>

<footer>

    <p>
        &copy; <?= date('Y') ?>
        Bharat Explorer | Explore Incredible India
    </p>

</footer>

</body>

</html>
