<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Check user login.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/image_helper.php';

$user_id = (int) $_SESSION["user_id"];

// Generate a valid CSRF token when necessary.
if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"])
) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Get notification message.
$message = $_SESSION["favorite_message"] ?? "";
unset($_SESSION["favorite_message"]);

// Escape HTML output.
function escapeHtml($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Read search and state filters.
$search = isset($_GET["search"]) && is_string($_GET["search"])
    ? trim($_GET["search"])
    : "";

$state = isset($_GET["state"]) && is_string($_GET["state"])
    ? trim($_GET["state"])
    : "";

// Escape special LIKE characters.
function escapeLike($value)
{
    return str_replace(
        ['!', '%', '_'],
        ['!!', '!%', '!_'],
        $value
    );
}

try {
    // Fetch states that have at least one active destination.
    $state_sql = "SELECT DISTINCT TRIM(state) AS state
                  FROM destinations
                  WHERE is_active = 1
                    AND state IS NOT NULL
                    AND TRIM(state) <> ''
                  ORDER BY state ASC";

    $state_stmt = $conn->query($state_sql);
    $states = $state_stmt->fetchAll(PDO::FETCH_COLUMN);

    // Fetch only active destinations.
    // Favourite status belongs to the logged-in user only.
    $sql = "SELECT
                d.*,
                EXISTS (
                    SELECT 1
                    FROM favorites f
                    WHERE f.destination_id = d.id
                      AND f.user_id = ?
                ) AS is_favorite
            FROM destinations d
            WHERE d.is_active = 1";

    $params = [$user_id];

    // Search by destination name or state.
    if ($search !== "") {
        $sql .= " AND (
                    d.name LIKE ? ESCAPE '!'
                    OR d.state LIKE ? ESCAPE '!'
                  )";

        $search_pattern = "%" . escapeLike($search) . "%";

        $params[] = $search_pattern;
        $params[] = $search_pattern;
    }

    // Filter by state.
    if ($state !== "") {
        $sql .= " AND TRIM(d.state) = ?";
        $params[] = $state;
    }

    $sql .= " ORDER BY d.id ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);
    exit("Unable to load destinations.");
}

$result_count = count($destinations);
$has_filters = ($search !== "" || $state !== "");
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Destinations - Bharat Explorer</title>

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
            text-align: center;
            padding: 30px;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }

        h2 {
            color: #173b63;
            text-align: center;
        }

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
        }

        .back,
        .book-btn,
        .reviews-btn,
        .my-favorites-btn,
        .clear-btn {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 6px;
            text-align: center;
        }

        .back:hover,
        .book-btn:hover,
        .search-btn:hover {
            background: #12558b;
        }

        .my-favorites-btn {
            background: #dc3545;
        }

        .my-favorites-btn:hover {
            background: #b52a37;
        }

        .search-panel {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            margin-top: 25px;
        }

        .search-form {
            display: grid;
            grid-template-columns: 2fr 1fr auto auto;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            min-width: 0;
        }

        .form-group label {
            display: block;
            color: #173b63;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            min-height: 45px;
            padding: 10px 12px;
            border: 1px solid #b9c5d1;
            border-radius: 6px;
            font: inherit;
            background: white;
        }

        .search-btn {
            min-height: 45px;
            background: #1769aa;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 12px 24px;
            font: inherit;
            font-weight: bold;
            cursor: pointer;
        }

        .clear-btn {
            min-height: 45px;
            background: #5c6770;
        }

        .clear-btn:hover {
            background: #454e56;
        }

        .result-count {
            margin-top: 25px;
            color: #526171;
        }

        .grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fill, minmax(min(260px, 100%), 1fr));
            gap: 25px;
            margin-top: 20px;
        }

        .card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        /* Destination image styling */

        .card img {
            display: block;
            width: 100%;
            height: 190px;
            object-fit: cover;
            background: #eaf2f8;
        }

        /* Keep the complete placeholder visible */

        .card img.placeholder-image {
            object-fit: contain;
        }

        .content {
            padding: 20px;
        }

        .content h3 {
            color: #173b63;
        }

        .state {
            color: #1769aa;
            font-weight: bold;
        }

        .card-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
        }

        .book-btn,
        .reviews-btn {
            font-weight: bold;
        }

        .reviews-btn {
            background: #173b63;
        }

        .reviews-btn:hover {
            background: #102c4b;
        }

        .favorite-form {
            margin-top: 12px;
        }

        .favorite-btn {
            width: 100%;
            background: white;
            color: #dc3545;
            border: 2px solid #dc3545;
            padding: 12px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .favorite-btn:hover {
            background: #dc3545;
            color: white;
        }

        .saved-btn {
            display: block;
            width: 100%;
            background: #e8f5e9;
            color: #198754;
            border: 1px solid #198754;
            padding: 12px;
            border-radius: 6px;
            text-align: center;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            margin-top: 12px;
        }

        .message {
            background: #e8f1ff;
            color: #173b63;
            border: 1px solid #b8d4f5;
            padding: 15px;
            border-radius: 6px;
            text-align: center;
            margin-bottom: 20px;
        }

        .empty-message {
            background: white;
            text-align: center;
            padding: 40px 20px;
            border-radius: 12px;
            margin-top: 20px;
        }

        .empty-message h3 {
            color: #173b63;
        }

        @media (max-width: 800px) {

            .search-form {
                grid-template-columns: 1fr 1fr;
            }

        }

        @media (max-width: 500px) {

            .container {
                margin: 15px auto;
                padding: 15px;
            }

            .search-form {
                grid-template-columns: 1fr;
            }

            .card-actions {
                flex-direction: column;
            }

        }

    </style>

</head>

<body>

<header>

    <h1>Bharat Explorer</h1>

    <p>Explore Incredible India</p>

</header>

<main class="container">

    <!-- Navigation -->

    <div class="navigation">

        <a href="dashboard.php" class="back">
            Back to Dashboard
        </a>

        <a href="my_favorites.php" class="my-favorites-btn">
            ❤️ My Favourites
        </a>

    </div>

    <!-- Notification -->

    <?php if ($message !== ""): ?>

        <div class="message" role="status">

            <?= escapeHtml($message) ?>

        </div>

    <?php endif; ?>

    <h2>Popular Tourist Destinations</h2>

    <!-- Search and State Filter -->

    <section class="search-panel" aria-label="Filter destinations">

        <form
            action="destinations.php"
            method="GET"
            class="search-form"
            role="search"
        >

            <div class="form-group">

                <label for="search">
                    Search Destination
                </label>

                <input
                    type="search"
                    id="search"
                    name="search"
                    placeholder="Enter destination or state"
                    value="<?= escapeHtml($search) ?>"
                >

            </div>

            <div class="form-group">

                <label for="state">
                    Select State
                </label>

                <select id="state" name="state">

                    <option value="">
                        All States
                    </option>

                    <?php foreach ($states as $state_name): ?>

                        <option
                            value="<?= escapeHtml($state_name) ?>"
                            <?= $state === (string) $state_name
                                ? 'selected'
                                : '' ?>
                        >

                            <?= escapeHtml($state_name) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <button type="submit" class="search-btn">
                Search
            </button>

            <a href="destinations.php" class="clear-btn">
                Clear
            </a>

        </form>

    </section>

    <!-- Result Count -->

    <p class="result-count" role="status">

        <?= $result_count ?>

        <?= $result_count === 1
            ? 'destination found'
            : 'destinations found' ?>

    </p>

    <!-- Destination Results -->

    <?php if ($result_count > 0): ?>

        <div class="grid">

            <?php foreach ($destinations as $destination): ?>

                <?php

                // Get destination photo or default placeholder.

                $imageUrl = getDestinationImage(
                    $destination['image'] ?? null
                );

                // Identify whether the placeholder is being used.

                $isPlaceholder = (
                    $imageUrl ===
                    'assets/destination-placeholder.svg'
                );

                // Prepare accessible alternative text.

                $imageAlt = $isPlaceholder
                    ? 'Destination photo unavailable for '
                        . $destination['name']
                    : $destination['name'];

                ?>

                <article class="card">

                    <!-- Destination Image with Automatic Fallback -->

                    <img
                        src="<?= escapeHtml($imageUrl) ?>"
                        alt="<?= escapeHtml($imageAlt) ?>"
                        class="<?= $isPlaceholder
                            ? 'placeholder-image'
                            : 'destination-image' ?>"
                        loading="lazy"
                    >

                    <div class="content">

                        <h3>

                            <?= escapeHtml($destination['name']) ?>

                        </h3>

                        <p class="state">

                            <?= escapeHtml($destination['state']) ?>

                        </p>

                        <p>

                            <?= escapeHtml(
                                $destination['description']
                            ) ?>

                        </p>

                        <!-- Booking, Reviews and Trip Planner -->

                        <div class="card-actions">

                            <a
                                href="booking.php?destination_id=<?= (int) $destination['id'] ?>"
                                class="book-btn"
                            >

                                Book Now

                            </a>

                            <a
                                href="reviews.php?destination_id=<?= (int) $destination['id'] ?>"
                                class="reviews-btn"
                            >

                                View Reviews

                            </a>

                            <a
                                href="trip_planner.php?destination_id=<?= (int) $destination['id'] ?>"
                                class="book-btn"
                            >

                                Plan Trip

                            </a>

                        </div>

                        <!-- Favourite Status -->

                        <?php if ((int) $destination['is_favorite'] === 1): ?>

                            <a
                                href="my_favorites.php"
                                class="saved-btn"
                            >

                                ✓ Added to Favourites

                            </a>

                        <?php else: ?>

                            <form
                                action="add_favorite.php"
                                method="POST"
                                class="favorite-form"
                            >

                                <input
                                    type="hidden"
                                    name="destination_id"
                                    value="<?= (int) $destination['id'] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= escapeHtml(
                                        $_SESSION['csrf_token']
                                    ) ?>"
                                >

                                <button
                                    type="submit"
                                    class="favorite-btn"
                                >

                                    ♡ Add to Favourites

                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-message">

            <?php if ($has_filters): ?>

                <h3>No destinations found</h3>

                <p>

                    Try a different destination name
                    or select another state.

                </p>

                <a href="destinations.php" class="back">

                    View All Destinations

                </a>

            <?php else: ?>

                <h3>No destinations available</h3>

                <p>

                    Destinations will appear here
                    once they have been added.

                </p>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>