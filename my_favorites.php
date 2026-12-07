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

// Generate a CSRF token if one does not already exist.
if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"])
) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Get success or error message.
$message = $_SESSION["favorite_message"] ?? "";

unset($_SESSION["favorite_message"]);

// Fetch all of this user's favourites,
// including archived destinations.
try {

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $sql = "SELECT
                d.id,
                d.name,
                d.state,
                d.description,
                d.image,
                d.is_active,
                f.created_at
            FROM favorites f
            INNER JOIN destinations d
                ON f.destination_id = d.id
            WHERE f.user_id = ?
            ORDER BY f.created_at DESC";

    $stmt = $conn->prepare($sql);

    $stmt->execute([$user_id]);

    $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log("My favourites: " . $e->getMessage());

    http_response_code(500);

    exit("Unable to load favourites.");
}

// Escape HTML output.
function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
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

    <title>My Favourites - Bharat Explorer</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
        }

        header {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 30px;
        }

        header h1 {
            margin-bottom: 10px;
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 20px;
        }

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 30px;
        }

        .back-btn {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 6px;
        }

        .back-btn:hover {
            background: #12558b;
        }

        h2 {
            text-align: center;
            color: #173b63;
        }

        .count {
            text-align: center;
            color: #555;
            margin-bottom: 25px;
        }

        .grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(260px, 100%), 1fr));
            gap: 25px;
        }

        .card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .card img {
            display: block;
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #e7eff7;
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

        .unavailable {
            color: #555;
            line-height: 1.5;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
        }

        .actions form {
            margin: 0;
        }

        .book-btn,
        .remove-btn {
            display: inline-block;
            padding: 12px 16px;
            border: none;
            border-radius: 6px;
            color: white;
            font-family: inherit;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .book-btn {
            background: #1769aa;
        }

        .book-btn:hover {
            background: #12558b;
        }

        .remove-btn {
            background: #dc3545;
        }

        .remove-btn:hover {
            background: #b52a37;
        }

        .message {
            background: #e8f1ff;
            color: #173b63;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            text-align: center;
        }

        .empty {
            background: white;
            text-align: center;
            padding: 50px 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .empty h3 {
            color: #173b63;
        }

        .heart {
            font-size: 55px;
            color: #dc3545;
        }

    </style>

</head>

<body>

<header>

    <h1>&#9825; My Favourites</h1>

    <p>Your saved tourist destinations</p>

</header>

<main class="container">

    <nav
        class="navigation"
        aria-label="Page navigation"
    >

        <a href="dashboard.php" class="back-btn">
            Back to Dashboard
        </a>

        <a href="destinations.php" class="back-btn">
            Explore Destinations
        </a>

    </nav>

    <?php if (is_string($message) && $message !== ""): ?>

        <div class="message" role="status">

            <?= escapeHtml($message) ?>

        </div>

    <?php endif; ?>

    <h2>My Saved Destinations</h2>

    <p class="count">

        Total Favourites: <?= count($favorites) ?>

    </p>

    <?php if (empty($favorites)): ?>

        <div class="empty">

            <div class="heart" aria-hidden="true">
                &#9825;
            </div>

            <h3>No favourite destinations yet</h3>

            <p>
                Explore India and save your favourite places.
            </p>

            <a href="destinations.php" class="back-btn">
                Explore Now
            </a>

        </div>

    <?php else: ?>

        <div class="grid">

            <?php foreach ($favorites as $favorite): ?>

                <?php

                $destination_id = (int) $favorite["id"];

                $is_active =
                    (int) $favorite["is_active"] === 1;

                $name = trim(
                    (string) ($favorite["name"] ?? "")
                );

                $state = trim(
                    (string) ($favorite["state"] ?? "")
                );

                $description = trim(
                    (string) ($favorite["description"] ?? "")
                );

                // Provide a readable name for an
                // incomplete old record.
                $display_name = $name !== ""
                    ? $name
                    : "Destination #" . $destination_id;

                // Resolve the destination image safely.
                // Missing or invalid images use the placeholder.
                $imageUrl = getDestinationImage(
                    $favorite["image"] ?? null
                );

                // Provide accessible alternative text.
                $imageAlt = (
                    $imageUrl === 'assets/destination-placeholder.svg'
                )
                    ? 'Destination photo unavailable: ' . $display_name
                    : $display_name;

                ?>

                <article class="card">

                    <!-- Destination image with fallback -->

                    <img
                        src="<?= escapeHtml($imageUrl) ?>"
                        alt="<?= escapeHtml($imageAlt) ?>"
                        loading="lazy"
                    >

                    <div class="content">

                        <h3>
                            <?= escapeHtml($display_name) ?>
                        </h3>

                        <?php if ($state !== ""): ?>

                            <p class="state">

                                <?= escapeHtml($state) ?>

                            </p>

                        <?php endif; ?>

                        <?php if ($description !== ""): ?>

                            <p>

                                <?= escapeHtml($description) ?>

                            </p>

                        <?php endif; ?>

                        <!-- Archived destination notice -->

                        <?php if (!$is_active): ?>

                            <p class="unavailable">

                                <strong>
                                    Currently unavailable.
                                </strong>

                                This destination is archived and cannot
                                be booked. You can keep it in your
                                favourites or remove it.

                            </p>

                        <?php endif; ?>

                        <div class="actions">

                            <?php if ($is_active): ?>

                                <a
                                    href="booking.php?destination_id=<?= $destination_id ?>"
                                    class="book-btn"
                                >
                                    Book Now
                                </a>

                            <?php endif; ?>

                            <!-- Remove favourite securely -->

                            <form
                                action="remove_favorite.php"
                                method="POST"
                                onsubmit="return confirm('Remove this destination from your favourites?');"
                            >

                                <input
                                    type="hidden"
                                    name="destination_id"
                                    value="<?= $destination_id ?>"
                                >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= escapeHtml(
                                        $_SESSION["csrf_token"]
                                    ) ?>"
                                >

                                <button
                                    type="submit"
                                    class="remove-btn"
                                >
                                    Remove
                                </button>

                            </form>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>