<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Only logged-in users can access reviews.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/image_helper.php';

$user_id = (int) $_SESSION["user_id"];

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

function positiveInt($value)
{
    if (!is_string($value) && !is_int($value)) {
        return false;
    }

    return filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );
}

function redirectToReviews(int $destination_id): void
{
    header(
        "Location: reviews.php?destination_id=" . $destination_id,
        true,
        303
    );

    exit;
}

// Separate CSRF token for review actions.
if (
    empty($_SESSION["review_csrf"]) ||
    !is_string($_SESSION["review_csrf"])
) {
    $_SESSION["review_csrf"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";
$review_text = "";
$selected_rating = 0;

$destinations = [];
$destination = null;
$reviews = [];
$total_reviews = 0;
$average_rating = 0;
$already_reviewed = false;
$is_active = false;

$method = $_SERVER["REQUEST_METHOD"];

// Verify CSRF before processing a POST request.
if ($method === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["review_csrf"], $token)
    ) {
        http_response_code(403);

        exit(
            "Invalid security token. Refresh the Reviews page and try again."
        );
    }
}

// An explicitly supplied invalid ID must not
// silently select another destination.
$id_supplied = array_key_exists(
    "destination_id",
    $_GET
);

$destination_id = $id_supplied
    ? positiveInt($_GET["destination_id"])
    : 0;

if (
    $destination_id === false ||
    ($method === "POST" && !$destination_id)
) {
    http_response_code(400);
    exit("Invalid destination ID.");
}

$destination_id = (int) $destination_id;

try {

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Handle review submissions.
    if ($method === "POST") {

        $action = $_POST["action"] ?? "";

        if (!is_string($action)) {
            $action = "";
        }

        // =====================================
        // ADD REVIEW
        // =====================================

        if ($action === "add_review") {

            $rating = positiveInt(
                $_POST["rating"] ?? null
            );

            $raw_text = $_POST["review_text"] ?? "";

            $review_text = is_string($raw_text)
                ? trim($raw_text)
                : "";

            $selected_rating =
                $rating !== false && $rating <= 5
                    ? (int) $rating
                    : 0;

            if ($rating === false || $rating > 5) {

                $error =
                    "Please select a rating from 1 to 5.";

            } elseif ($review_text === "") {

                $error = "Please enter your review.";

            } elseif (strlen($review_text) > 2000) {

                $error =
                    "Review must not exceed 2000 bytes.";

            } else {

                /*
                 * Lock the destination row until
                 * the review is saved.
                 *
                 * An archive UPDATE on the same
                 * InnoDB row must wait.
                 */

                $conn->beginTransaction();

                $stmt = $conn->prepare(
                    "SELECT is_active
                     FROM destinations
                     WHERE id = :id
                     FOR UPDATE"
                );

                $stmt->execute([
                    ":id" => $destination_id
                ]);

                $locked_destination = $stmt->fetch(
                    PDO::FETCH_ASSOC
                );

                if (
                    !$locked_destination ||
                    (int) $locked_destination["is_active"] !== 1
                ) {

                    $conn->rollBack();

                    $error =
                        "This destination is unavailable for new reviews.";

                } else {

                    // Prevent duplicate reviews.
                    $stmt = $conn->prepare(
                        "SELECT id
                         FROM reviews
                         WHERE user_id = :user_id
                           AND destination_id = :destination_id
                         LIMIT 1"
                    );

                    $stmt->execute([
                        ":user_id" => $user_id,
                        ":destination_id" => $destination_id
                    ]);

                    if ($stmt->fetchColumn() !== false) {

                        $conn->rollBack();

                        $error =
                            "You have already reviewed this destination.";

                    } else {

                        $stmt = $conn->prepare(
                            "INSERT INTO reviews
                                (
                                    user_id,
                                    destination_id,
                                    rating,
                                    review_text
                                )
                             VALUES
                                (
                                    :user_id,
                                    :destination_id,
                                    :rating,
                                    :review_text
                                )"
                        );

                        $stmt->execute([
                            ":user_id" => $user_id,
                            ":destination_id" => $destination_id,
                            ":rating" => $rating,
                            ":review_text" => $review_text
                        ]);

                        $conn->commit();

                        $_SESSION["review_message"] =
                            "Review submitted successfully!";

                        redirectToReviews(
                            $destination_id
                        );
                    }
                }
            }

        // =====================================
        // DELETE REVIEW
        // =====================================

        } elseif ($action === "delete_review") {

            $review_id = positiveInt(
                $_POST["review_id"] ?? null
            );

            if ($review_id === false) {

                $error = "Invalid review ID.";

            } else {

                /*
                 * Users may delete only their
                 * own reviews.
                 *
                 * Deletion is also allowed when
                 * a destination is archived.
                 */

                $stmt = $conn->prepare(
                    "DELETE FROM reviews
                     WHERE id = :id
                       AND user_id = :user_id
                       AND destination_id = :destination_id"
                );

                $stmt->execute([
                    ":id" => $review_id,
                    ":user_id" => $user_id,
                    ":destination_id" => $destination_id
                ]);

                $_SESSION["review_message"] =
                    $stmt->rowCount() > 0

                    ? "Review deleted successfully!"

                    : "Review not found or you do not have permission to delete it.";

                redirectToReviews(
                    $destination_id
                );
            }

        } else {

            http_response_code(400);

            $error = "Invalid review action.";
        }
    }

    // =====================================
    // FETCH ACTIVE DESTINATIONS
    // =====================================

    $stmt = $conn->query(
        "SELECT id, name, state
         FROM destinations
         WHERE is_active = 1
         ORDER BY name ASC"
    );

    $destinations = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

    // Select the first active destination only
    // when no destination ID was supplied.
    if (!$id_supplied && !empty($destinations)) {

        $destination_id =
            (int) $destinations[0]["id"];
    }

    // =====================================
    // LOAD SELECTED DESTINATION
    // =====================================

    if ($destination_id > 0) {

        $stmt = $conn->prepare(
            "SELECT
                id,
                name,
                state,
                image,
                is_active
             FROM destinations
             WHERE id = :id"
        );

        $stmt->execute([
            ":id" => $destination_id
        ]);

        $destination = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        if ($destination) {

            $is_active =
                (int) $destination["is_active"] === 1;
        }
    }

    // Read the flash message after a redirect.
    if (isset($_SESSION["review_message"])) {

        $message =
            (string) $_SESSION["review_message"];

        unset($_SESSION["review_message"]);
    }

    // =====================================
    // FETCH REVIEWS AND CALCULATE RATINGS
    // =====================================

    if ($destination && $is_active) {

        // Public traveller reviews for
        // an active destination.
        $stmt = $conn->prepare(
            "SELECT
                id,
                user_id,
                rating,
                review_text,
                created_at
             FROM reviews
             WHERE destination_id = :destination_id
             ORDER BY created_at DESC, id DESC"
        );

        $stmt->execute([
            ":destination_id" => $destination_id
        ]);

        $reviews = $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );

        $total_reviews = count($reviews);

        $total_rating = 0;

        foreach ($reviews as $review) {

            $total_rating +=
                (int) $review["rating"];

            if (
                (int) $review["user_id"] === $user_id
            ) {
                $already_reviewed = true;
            }
        }

        $average_rating = $total_reviews > 0
            ? $total_rating / $total_reviews
            : 0;

    } elseif ($destination) {

        // Archived destination:
        // show only the user's own reviews.
        $stmt = $conn->prepare(
            "SELECT
                id,
                user_id,
                rating,
                review_text,
                created_at
             FROM reviews
             WHERE destination_id = :destination_id
               AND user_id = :user_id
             ORDER BY created_at DESC, id DESC"
        );

        $stmt->execute([
            ":destination_id" => $destination_id,
            ":user_id" => $user_id
        ]);

        $reviews = $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );
    }

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log(
        "Destination reviews: " . $e->getMessage()
    );

    http_response_code(500);

    exit(
        "Unable to load destination reviews. Please try again later."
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

    <title>
        Ratings &amp; Reviews - Bharat Explorer
    </title>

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
            padding: 35px 20px;
        }

        header h1 {
            margin: 0;
            font-size: 34px;
        }

        .container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 20px;
        }

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 25px;
        }

        .button {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 13px 22px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
        }

        .button:hover {
            background: #12558b;
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h2, h3 {
            color: #173b63;
        }

        label {
            display: block;
            font-weight: bold;
            color: #173b63;
            margin-bottom: 10px;
        }

        select, textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid #ccd6e0;
            border-radius: 6px;
            font-size: 16px;
            margin-bottom: 18px;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
            font-family: inherit;
        }

        .destination-card {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 25px;
        }

        /* Destination image styling */

        .destination-card img {
            display: block;
            width: 280px;
            max-width: 100%;
            height: 190px;
            object-fit: cover;
            border-radius: 10px;
            background: #e7eff7;
        }

        /* Prevent placeholder text from being cropped */

        .destination-card img.placeholder-image {
            object-fit: contain;
        }

        .average {
            font-size: 38px;
            color: #173b63;
            font-weight: bold;
        }

        .stars {
            color: #f4b400;
            font-size: 27px;
            letter-spacing: 3px;
        }

        fieldset {
            border: 0;
            padding: 0;
            margin: 0 0 20px;
        }

        legend {
            font-weight: bold;
            color: #173b63;
            margin-bottom: 10px;
        }

        .star-input {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }

        .star-input input {
            position: absolute;
            opacity: 0;
        }

        .star-input label {
            font-size: 42px;
            color: #ccc;
            cursor: pointer;
            margin: 0 5px 0 0;
        }

        .star-input input:checked ~ label,
        .star-input label:hover,
        .star-input label:hover ~ label {
            color: #f4b400;
        }

        .star-input input:focus-visible + label {
            outline: 2px solid #1769aa;
            outline-offset: 2px;
        }

        .review-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .review-date {
            color: #777;
            font-size: 14px;
        }

        .review-text {
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .delete-button {
            background: #dc3545;
            color: white;
            padding: 9px 17px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .delete-button:hover {
            background: #b52a37;
        }

        .success, .error, .notice {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .success {
            background: #d1fae5;
            color: #047857;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
        }

        .notice {
            background: #fff3cd;
            color: #856404;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #666;
        }

        footer {
            background: #173b63;
            color: white;
            padding: 20px;
            text-align: center;
        }

        @media (max-width: 600px) {

            header h1 {
                font-size: 27px;
            }

            .container {
                margin: 20px auto;
                padding: 12px;
            }

            .panel {
                padding: 18px;
            }
        }

    </style>

</head>

<body>

<header>

    <h1>
        ⭐ Destination Ratings &amp; Reviews
    </h1>

    <p>
        Share your travel experiences across Incredible India
    </p>

</header>

<main class="container">

    <!-- Navigation -->

    <nav
        class="navigation"
        aria-label="Reviews navigation"
    >

        <a href="dashboard.php" class="button">
            Back to Dashboard
        </a>

        <a href="destinations.php" class="button">
            Explore Destinations
        </a>

    </nav>

    <!-- Success message -->

    <?php if ($message !== ""): ?>

        <div class="success" role="status">

            <?= escapeHtml($message) ?>

        </div>

    <?php endif; ?>

    <!-- Error message -->

    <?php if ($error !== ""): ?>

        <div class="error" role="alert">

            <?= escapeHtml($error) ?>

        </div>

    <?php endif; ?>

    <!-- Active destination selector -->

    <section class="panel">

        <h2>Select Destination</h2>

        <?php if (empty($destinations)): ?>

            <p>
                No active destinations are currently available.
            </p>

        <?php else: ?>

            <form method="GET" action="reviews.php">

                <label for="destination_id">

                    Choose Tourist Destination

                </label>

                <select
                    name="destination_id"
                    id="destination_id"
                    required
                >

                    <?php if (!$destination || !$is_active): ?>

                        <option value="" selected disabled>

                            Select an active destination

                        </option>

                    <?php endif; ?>

                    <?php foreach ($destinations as $item): ?>

                        <option
                            value="<?= (int) $item["id"] ?>"
                            <?= (int) $item["id"] === $destination_id
                                ? "selected"
                                : "" ?>
                        >

                            <?= escapeHtml($item["name"]) ?>

                            -

                            <?= escapeHtml($item["state"]) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <button type="submit" class="button">

                    View Reviews

                </button>

            </form>

        <?php endif; ?>

    </section>

    <!-- Destination unavailable -->

    <?php if (!$destination): ?>

        <section class="panel">

            <h2>Destination Unavailable</h2>

            <p>
                Please select an available destination
                to view reviews.
            </p>

        </section>

    <?php elseif (!$is_active): ?>

        <section class="panel">

            <h2>Destination Unavailable</h2>

            <p>
                This destination is archived and is not
                accepting new reviews. Existing reviews
                have not been deleted.
            </p>

            <?php if (!empty($reviews)): ?>

                <p>
                    You can still manage your own review below.
                </p>

            <?php endif; ?>

        </section>

    <?php else: ?>

        <!-- Active destination rating summary -->

        <section class="panel destination-card">

            <?php

            // =====================================
            // REUSABLE DESTINATION IMAGE FALLBACK
            // =====================================

            $imageUrl = getDestinationImage(
                $destination["image"] ?? null
            );

            $isPlaceholder = (
                $imageUrl ===
                'assets/destination-placeholder.svg'
            );

            $imageAlt = $isPlaceholder

                ? 'Destination photo unavailable: ' .
                    $destination["name"]

                : $destination["name"];

            ?>

            <img
                src="<?= escapeHtml($imageUrl) ?>"
                alt="<?= escapeHtml($imageAlt) ?>"
                class="<?= $isPlaceholder
                    ? 'placeholder-image'
                    : 'destination-image' ?>"
                loading="lazy"
            >

            <div>

                <h2>

                    <?= escapeHtml($destination["name"]) ?>

                </h2>

                <p>

                    📍 <?= escapeHtml($destination["state"]) ?>

                </p>

                <div class="average">

                    <?= number_format($average_rating, 1) ?> / 5

                </div>

                <div class="stars">

                    <?php

                    $rounded = max(
                        0,
                        min(
                            5,
                            (int) round($average_rating)
                        )
                    );

                    echo str_repeat("★", $rounded);

                    echo str_repeat("☆", 5 - $rounded);

                    ?>

                </div>

                <p>

                    Total Reviews: <?= $total_reviews ?>

                </p>

            </div>

        </section>

        <!-- Add review -->

        <section class="panel">

            <h2>✍️ Write a Review</h2>

            <?php if ($already_reviewed): ?>

                <div class="notice">

                    You have already reviewed this destination.
                    You can delete your existing review before
                    submitting a new one.

                </div>

            <?php else: ?>

                <form
                    method="POST"
                    action="reviews.php?destination_id=<?= $destination_id ?>"
                >

                    <input
                        type="hidden"
                        name="action"
                        value="add_review"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escapeHtml(
                            $_SESSION["review_csrf"]
                        ) ?>"
                    >

                    <!-- Star rating -->

                    <fieldset>

                        <legend>
                            Select Your Rating
                        </legend>

                        <div class="star-input">

                            <?php for ($i = 5; $i >= 1; $i--): ?>

                                <input
                                    type="radio"
                                    name="rating"
                                    id="star<?= $i ?>"
                                    value="<?= $i ?>"
                                    <?= $selected_rating === $i
                                        ? "checked"
                                        : "" ?>
                                    required
                                >

                                <label
                                    for="star<?= $i ?>"
                                    title="<?= $i ?> stars"
                                    aria-label="<?= $i ?> stars"
                                >★</label>

                            <?php endfor; ?>

                        </div>

                    </fieldset>

                    <!-- Review text -->

                    <label for="review_text">

                        Your Travel Experience

                    </label>

                    <textarea
                        name="review_text"
                        id="review_text"
                        placeholder="Share your experience about this destination..."
                        maxlength="2000"
                        required
                    ><?= escapeHtml($review_text) ?></textarea>

                    <p>

                        Maximum review size: 2000 bytes.

                    </p>

                    <button type="submit" class="button">

                        Submit Review

                    </button>

                </form>

            <?php endif; ?>

        </section>

    <?php endif; ?>

    <!-- Traveller reviews -->

    <?php if (
        $destination &&
        ($is_active || !empty($reviews))
    ): ?>

        <section class="panel">

            <h2>

                <?= $is_active

                    ? "💬 Traveller Reviews"

                    : "Your Review" ?>

            </h2>

            <?php if ($is_active): ?>

                <p>

                    Total Reviews: <?= $total_reviews ?>

                </p>

            <?php endif; ?>

            <?php if (empty($reviews)): ?>

                <div class="empty">

                    <h3>No reviews available yet</h3>

                    <p>
                        Be the first traveller to review
                        this destination.
                    </p>

                </div>

            <?php else: ?>

                <?php foreach ($reviews as $review): ?>

                    <article class="review-card">

                        <div class="review-header">

                            <strong>

                                👤

                                <?= (int) $review["user_id"] === $user_id

                                    ? "Your Review"

                                    : "Traveller" ?>

                            </strong>

                            <span class="review-date">

                                <?php

                                $timestamp = strtotime(
                                    (string) $review["created_at"]
                                );

                                echo $timestamp !== false

                                    ? escapeHtml(
                                        date(
                                            "d-m-Y",
                                            $timestamp
                                        )
                                    )

                                    : "";

                                ?>

                            </span>

                        </div>

                        <!-- Display review stars -->

                        <div class="stars">

                            <?php

                            $display_rating = max(
                                0,
                                min(
                                    5,
                                    (int) $review["rating"]
                                )
                            );

                            echo str_repeat(
                                "★",
                                $display_rating
                            );

                            echo str_repeat(
                                "☆",
                                5 - $display_rating
                            );

                            ?>

                        </div>

                        <!-- Review content -->

                        <p class="review-text"><?= nl2br(
                            escapeHtml(
                                $review["review_text"]
                            )
                        ) ?></p>

                        <!-- Delete only own review -->

                        <?php if (
                            (int) $review["user_id"] === $user_id
                        ): ?>

                            <form
                                method="POST"
                                action="reviews.php?destination_id=<?= $destination_id ?>"
                                onsubmit="return confirm('Delete this review?');"
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete_review"
                                >

                                <input
                                    type="hidden"
                                    name="review_id"
                                    value="<?= (int) $review["id"] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= escapeHtml(
                                        $_SESSION["review_csrf"]
                                    ) ?>"
                                >

                                <button
                                    type="submit"
                                    class="delete-button"
                                >

                                    Delete Review

                                </button>

                            </form>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

<footer>

    &copy; <?= date("Y") ?>

    Bharat Explorer | Explore Incredible India

</footer>

</body>
</html>