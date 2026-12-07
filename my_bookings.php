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

// Generate CSRF token.
if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"])
) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Escape values before displaying them in HTML.
function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

// Display booking or cancellation message after a redirect.
$booking_message = (
    isset($_SESSION["booking_message"]) &&
    is_string($_SESSION["booking_message"])
)
    ? $_SESSION["booking_message"]
    : "";

unset($_SESSION["booking_message"]);

// Fetch only the logged-in user's bookings.
// Do NOT filter by d.is_active here.
// Existing bookings must remain visible when a destination is archived.
try {
    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $stmt = $conn->prepare(
        "SELECT
            b.id,
            b.travel_date,
            b.created_at,
            d.name,
            d.state,
            d.image,
            d.is_active AS destination_is_active
         FROM bookings b
         INNER JOIN destinations d
            ON b.destination_id = d.id
         WHERE b.user_id = :user_id
         ORDER BY b.created_at DESC, b.id DESC"
    );

    $stmt->execute([
        ":user_id" => $user_id
    ]);

    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Load my bookings: " . $e->getMessage());

    http_response_code(500);

    exit(
        "Unable to load your bookings. Please try again later."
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

    <title>My Bookings - Bharat Explorer</title>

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
            padding: 25px;
            text-align: center;
        }

        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        h2 {
            color: #173b63;
            text-align: center;
        }

        .grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%, 280px), 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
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
            margin-top: 0;
        }

        .back {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 6px;
        }

        .back:hover {
            background: #12558b;
        }

        .empty {
            text-align: center;
            margin-top: 50px;
        }

        .cancel-btn {
            background: #c62828;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            margin-top: 10px;
        }

        .cancel-btn:hover {
            background: #a91e1e;
        }

        .notice {
            text-align: center;
            color: #173b63;
            font-weight: bold;
            margin: 20px 0;
        }

        .archive-notice {
            background: #fff3cd;
            color: #664d03;
            border: 1px solid #ffe69c;
            border-radius: 6px;
            padding: 12px;
            line-height: 1.5;
            margin: 15px 0;
        }

        @media (max-width: 600px) {

            .container {
                margin: 20px auto;
                padding: 15px;
            }

        }

    </style>

</head>

<body>

<header>

    <h1>Bharat Explorer</h1>

    <p>My Travel Bookings</p>

</header>

<main class="container">

    <a href="dashboard.php" class="back">
        Back to Dashboard
    </a>

    <h2>My Bookings</h2>

    <?php if ($booking_message !== ""): ?>

        <p class="notice" role="status">
            <?= escapeHtml($booking_message) ?>
        </p>

    <?php endif; ?>

    <?php if (empty($bookings)): ?>

        <div class="empty">

            <p>You have not made any bookings yet.</p>

            <a href="booking.php" class="back">
                Book a Destination
            </a>

        </div>

    <?php else: ?>

        <div class="grid">

            <?php foreach ($bookings as $booking): ?>

                <?php

                $destination_is_active =
                    (int) $booking["destination_is_active"] === 1;

                // Resolve the destination image safely.
                // Missing or invalid images use the placeholder.
                $imageUrl = getDestinationImage(
                    $booking["image"] ?? null
                );

                $imageAlt = (
                    $imageUrl === 'assets/destination-placeholder.svg'
                )
                    ? 'Destination photo unavailable: ' . $booking["name"]
                    : $booking["name"];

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
                            <?= escapeHtml($booking["name"]) ?>
                        </h3>

                        <!-- Archived destination notice -->

                        <?php if (!$destination_is_active): ?>

                            <div class="archive-notice">

                                <strong>
                                    Destination unavailable:
                                </strong>

                                This destination is currently archived.
                                Your existing booking has been retained.

                            </div>

                        <?php endif; ?>

                        <p>

                            <strong>State:</strong>

                            <?= escapeHtml($booking["state"]) ?>

                        </p>

                        <p>

                            <strong>Travel Date:</strong>

                            <?= escapeHtml($booking["travel_date"]) ?>

                        </p>

                        <p>

                            <strong>Booking ID:</strong>

                            <?= (int) $booking["id"] ?>

                        </p>

                        <p>

                            <strong>Created:</strong>

                            <?= escapeHtml($booking["created_at"]) ?>

                        </p>

                        <!-- Users can still request cancellation
                             when a destination is archived. -->

                        <form
                            method="POST"
                            action="cancel_booking.php"
                            onsubmit="return confirm('Are you sure you want to cancel this booking?');"
                        >

                            <input
                                type="hidden"
                                name="booking_id"
                                value="<?= (int) $booking["id"] ?>"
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
                                class="cancel-btn"
                            >
                                Cancel Booking
                            </button>

                        </form>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>