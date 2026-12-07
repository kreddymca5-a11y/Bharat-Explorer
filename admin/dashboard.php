<?php
require_once __DIR__ . '/../php/session_security.php';
startBharatSession();

// Only administrators can access this page.
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../php/db_connection.php';

$admin_name = (string) ($_SESSION["admin_name"] ?? "Admin");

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


try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $total_users = (int) $conn->query(
        "SELECT COUNT(*) FROM users"
    )->fetchColumn();

    // Count all destination records and each status separately.
    $destination_stats = $conn->query(
        "SELECT
            COUNT(*) AS total,
            COUNT(CASE WHEN is_active = 1 THEN 1 END) AS active,
            COUNT(CASE WHEN is_active = 0 THEN 1 END) AS archived
         FROM destinations"
    )->fetch(PDO::FETCH_ASSOC);

    $total_destinations = (int) $destination_stats["total"];
    $active_destinations = (int) $destination_stats["active"];
    $archived_destinations = (int) $destination_stats["archived"];

    $total_bookings = (int) $conn->query(
        "SELECT COUNT(*) FROM bookings"
    )->fetchColumn();

} catch (PDOException $e) {
    error_log("Admin dashboard: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to load dashboard statistics. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Admin Dashboard - Bharat Explorer</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #333;
        }

        header {
            background: #173b63;
            color: white;
            padding: 30px;
            text-align: center;
        }

        .container {
            max-width: 1100px;
            margin: 50px auto;
            padding: 20px;
            text-align: center;
        }

        h2 {
            color: #173b63;
        }

        .subtitle {
            color: #555;
        }

        /* Dashboard navigation */
        .navigation {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 12px;
            margin: 25px 0 35px;
        }

        .button {
            display: inline-block;
            padding: 13px 24px;
            background: #1769aa;
            color: white;
            text-decoration: none;
            font-size: 16px;
            font-weight: bold;
            border-radius: 6px;
        }

        .button:hover {
            background: #12558b;
        }

        .button:focus-visible {
            outline: 3px solid #1769aa;
            outline-offset: 3px;
        }

        /* Dashboard statistics */
        .stats {
            display: grid;
            grid-template-columns: repeat(
                auto-fit,
                minmax(230px, 1fr)
            );
            gap: 25px;
        }

        .card {
            background: white;
            padding: 35px 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .card h3 {
            color: #173b63;
            font-size: 20px;
        }

        .number {
            color: #1769aa;
            font-size: 40px;
            font-weight: bold;
            margin: 15px 0;
        }

        @media (max-width: 300px) {
            .stats {
                grid-template-columns: 1fr;
            }
        }

        .admin-logout-button {
            background: #dc3545;
            color: white;
            border: none;
            cursor: pointer;
            font: inherit;
        }

        .admin-logout-button:hover {
            background: #b02a37;
        }

        .admin-logout-button:focus-visible {
            outline: 3px solid #173b63;
            outline-offset: 3px;
        }

    </style>
</head>

<body>

<header>
    <h1>Bharat Explorer Admin Panel</h1>
    <p>Website Management Dashboard</p>
</header>

<main class="container">

    <h2>
        Welcome,
        <?= htmlspecialchars(
            $admin_name,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        ) ?>!
    </h2>

    <p class="subtitle">
        Overview of Bharat Explorer website activity
    </p>

    <!-- Admin navigation -->
    <nav class="navigation" aria-label="Admin navigation">
        <a href="destinations.php" class="button">
            Manage Destinations
        </a>

        <form method="POST" action="../logout.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['logout_csrf_token'],
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>"
            >

            <button
                type="submit"
                class="button admin-logout-button"
            >
                Logout
            </button>

        </form>
    </nav>

    <!-- Dashboard statistics -->
    <div class="stats">

        <div class="card">
            <h3>Total Users</h3>
            <div class="number"><?= $total_users ?></div>
            <p>Registered Users</p>
        </div>

        <div class="card">
            <h3>Total Destinations</h3>
            <div class="number"><?= $total_destinations ?></div>
            <p>All Destination Records</p>
        </div>

        <div class="card">
            <h3>Active Destinations</h3>
            <div class="number"><?= $active_destinations ?></div>
            <p>Marked Active</p>
        </div>

        <div class="card">
            <h3>Archived Destinations</h3>
            <div class="number"><?= $archived_destinations ?></div>
            <p>Marked Archived</p>
        </div>

        <div class="card">
            <h3>Total Bookings</h3>
            <div class="number"><?= $total_bookings ?></div>
            <p>All Booking Records</p>
        </div>

    </div>

</main>

</body>
</html>