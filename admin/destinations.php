<?php
require_once __DIR__ . '/../php/session_security.php';
startBharatSession();

// Allow only logged-in administrators.
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

// Database connection and reusable image helper.
require_once __DIR__ . '/../php/db_connection.php';
require_once __DIR__ . '/../php/image_helper.php';

// Escape HTML output safely.
function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

// Display missing text values clearly.
function displayText($value): string
{
    $value = trim((string) ($value ?? ""));

    return $value !== ""
        ? $value
        : "Not set";
}

// Format destination costs.
function displayCost($value): string
{
    if ($value === null || $value === "") {
        return "Not set";
    }

    if (
        !is_numeric($value) ||
        !is_finite((float) $value) ||
        (float) $value < 0
    ) {
        return "Invalid cost";
    }

    return "₹" . number_format(
        (float) $value,
        2
    );
}

// Supported AI recommendation categories.
$allowedCategories = [
    "Beach",
    "Historical",
    "Nature",
    "Religious",
    "Hill Station",
    "Adventure",
    "Wildlife"
];

// CSRF token for destination Archive/Restore requests.
if (
    empty($_SESSION["destination_status_csrf"]) ||
    !is_string($_SESSION["destination_status_csrf"])
) {
    $_SESSION["destination_status_csrf"] =
        bin2hex(random_bytes(32));
}

$destinations = [];
$message = "";
$error = "";

// Read the message set by update_destination_status.php.
$flash = $_SESSION["destination_status_message"] ?? "";

unset($_SESSION["destination_status_message"]);

if (is_string($flash)) {
    $message = $flash;
}

try {

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Admins can see active and archived records.
    $stmt = $conn->query(
        "SELECT
            id,
            name,
            state,
            description,
            image,
            category,
            estimated_cost,
            daily_cost_per_person,
            best_season,
            is_active
         FROM destinations
         ORDER BY id ASC"
    );

    $destinations = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {

    error_log(
        "Admin destinations error: " .
        $e->getMessage()
    );

    http_response_code(500);

    $error =
        "Unable to load destinations. Please try again later.";
}

// Retain compatibility with the existing Edit handler.
if (
    $error === "" &&
    $message === "" &&
    isset($_GET["updated"])
) {
    $message =
        "Destination updated successfully!";
}

if ($error === "" && isset($_GET["error"])) {

    $errors = [
        "invalid" =>
            "Invalid destination ID.",

        "notfound" =>
            "Destination not found.",

        "booked" =>
            "Cannot delete a destination with existing bookings.",

        "database" =>
            "A database error occurred."
    ];

    $error_code = $_GET["error"];

    $error = is_string($error_code)
        ? ($errors[$error_code] ?? "An error occurred.")
        : "Invalid request.";

    $message = "";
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
        Manage Destinations - Bharat Explorer
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #173b63;
        }

        header {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 25px;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }

        h2 {
            text-align: center;
        }

        /* ======================================
           NAVIGATION BUTTONS
           ====================================== */

        .top-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
        }

        .back,
        .add,
        .edit,
        .status-btn {
            display: inline-block;
            padding: 10px 18px;
            border: 0;
            border-radius: 6px;
            font: inherit;
            font-size: 14px;
            text-decoration: none;
            cursor: pointer;
        }

        .back,
        .edit {
            background: #1769aa;
            color: white;
        }

        .back:hover,
        .edit:hover {
            background: #12558b;
        }

        .add {
            background: #198754;
            color: white;
            font-weight: bold;
        }

        .add:hover {
            background: #146c43;
        }

        /* ======================================
           DESTINATION CARDS
           ====================================== */

        .grid {
            display: grid;

            grid-template-columns:
                repeat(
                    auto-fit,
                    minmax(min(260px, 100%), 1fr)
                );

            gap: 25px;
            margin-top: 30px;
        }

        .card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,.1);

            display: flex;
            flex-direction: column;
        }

        /* ======================================
           DESTINATION IMAGE SYSTEM
           ====================================== */

        .card img {
            display: block;
            width: 100%;
            height: 190px;
            object-fit: cover;
            background: #e7eff7;
        }

        .card img.placeholder-image {
            object-fit: contain;
        }

        .image-notice {
            background: #fff4df;
            color: #854d0e;
            padding: 9px 12px;
            font-size: 12px;
            text-align: center;
            border-bottom: 1px solid #f1d9ad;
        }

        /* ======================================
           DESTINATION INFORMATION
           ====================================== */

        .content {
            padding: 20px;

            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .content h3 {
            margin-top: 8px;
            overflow-wrap: anywhere;
        }

        .state {
            color: #1769aa;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .destination-id {
            color: #666;
            font-size: 13px;
        }

        .description {
            color: #333;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            line-height: 1.5;
        }

        .status {
            font-size: 14px;
        }

        .active-status {
            color: #176b35;
            font-weight: bold;
        }

        .archived-status {
            color: #854d0e;
            font-weight: bold;
        }

        /* ======================================
           RECOMMENDATION DETAILS
           ====================================== */

        .recommendation-details {
            background: #f2f6fb;
            padding: 14px;
            margin-top: 10px;
            margin-bottom: 15px;
            border-radius: 8px;
            border: 1px solid #dce5ef;
        }

        .recommendation-details h4 {
            margin: 0 0 12px;
            color: #173b63;
            font-size: 15px;
        }

        .detail-row {
            margin-bottom: 12px;
            font-size: 14px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .detail-row:last-child {
            margin-bottom: 0;
        }

        .detail-label {
            display: block;
            font-size: 12px;
            font-weight: bold;
            color: #526174;
        }

        .detail-value {
            display: block;
            margin-top: 3px;
            color: #173b63;
        }

        .cost-value {
            font-size: 17px;
            font-weight: bold;
            color: #1769aa;
        }

        /* ======================================
           RECOMMENDATION ELIGIBILITY
           ====================================== */

        .eligibility {
            margin-top: 12px;
            padding: 10px;
            border-radius: 6px;
            font-size: 13px;
            line-height: 1.5;
        }

        .eligible {
            background: #e8f5e9;
            color: #176b35;
            border: 1px solid #c6e6cb;
        }

        .not-eligible {
            background: #fff4df;
            color: #854d0e;
            border: 1px solid #f1d9ad;
        }

        .eligibility strong {
            display: block;
            margin-bottom: 4px;
        }

        .information {
            background: #edf4fc;
            border-left: 4px solid #1769aa;
            padding: 16px;
            border-radius: 6px;
            font-size: 14px;
            line-height: 1.6;
            margin-top: 20px;
        }

        /* ======================================
           DESTINATION ACTION BUTTONS
           ====================================== */

        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-top: auto;
            padding-top: 15px;
        }

        .actions form {
            margin: 0;
        }

        .archive {
            background: #854d0e;
            color: white;
        }

        .restore {
            background: #176b35;
            color: white;
        }

        .status-btn:hover {
            filter: brightness(.9);
        }

        .message,
        .error,
        .empty {
            text-align: center;
        }

        .message {
            color: #176b35;
            font-weight: bold;
        }

        .error {
            color: #c62828;
            font-weight: bold;
        }

        .empty {
            color: #555;
        }

        /* ======================================
           MOBILE RESPONSIVE DESIGN
           ====================================== */

        @media (max-width: 600px) {

            .container {
                margin: 20px auto;
                padding: 15px;
            }

            .top-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .top-actions a {
                text-align: center;
            }

            .content {
                padding: 18px;
            }

        }

    </style>

</head>

<body>

<header>

    <h1>Bharat Explorer Admin Panel</h1>

    <p>Manage Tourist Destinations</p>

</header>

<main class="container">

    <!-- Navigation buttons -->

    <div class="top-actions">

        <a href="dashboard.php" class="back">

            Back to Admin Dashboard

        </a>

        <a href="add_destination.php" class="add">

            + Add Destination

        </a>

    </div>

    <h2>All Tourist Destinations</h2>

    <?php if ($message !== ""): ?>

        <p class="message" role="status">

            <?= escapeHtml($message) ?>

        </p>

    <?php endif; ?>

    <?php if ($error !== ""): ?>

        <p class="error" role="alert">

            <?= escapeHtml($error) ?>

        </p>

    <?php endif; ?>

    <div class="information">

        <strong>Travel Recommendation Management</strong>

        <p>

            Estimated cost per person is used by the
            existing Smart Recommendations module.

        </p>

        <p>

            Daily cost per person is used by the
            AI Travel Recommendations module to calculate
            estimated trip expenses based on the number
            of days and travellers.

        </p>

        <p>

            Active destinations with a supported category
            and positive daily cost are eligible for
            recommendation matching. Actual inclusion
            depends on the traveller's budget and interests.

        </p>

        <p>

            All costs are approximate estimates,
            not live travel prices.

        </p>

    </div>

    <?php if (empty($destinations)): ?>

        <?php if ($error === ""): ?>

            <p class="empty">

                No destinations found.

            </p>

        <?php endif; ?>

    <?php else: ?>

        <div class="grid">

            <?php foreach ($destinations as $destination): ?>

                <?php

                $id = (int) $destination["id"];

                $is_active =
                    (int) $destination["is_active"] === 1;

                $name = trim(
                    (string) ($destination["name"] ?? "")
                );

                $category = (string) (
                    $destination["category"] ?? ""
                );

                $estimated_cost =
                    $destination["estimated_cost"] ?? null;

                $daily_cost =
                    $destination["daily_cost_per_person"] ?? null;

                $best_season =
                    $destination["best_season"] ?? null;

                $display_name = $name !== ""
                    ? $name
                    : "Destination #" . $id;

                // ==================================
                // RESOLVE DESTINATION IMAGE SAFELY
                // ==================================

                $resolved_image = getDestinationImage(
                    $destination["image"] ?? null
                );

                $is_placeholder = (
                    $resolved_image ===
                    'assets/destination-placeholder.svg'
                );

                // This page is inside the admin folder.
                // Move one directory up to access images.

                $image_url = '../' . $resolved_image;

                $image_alt = $is_placeholder

                    ? "Destination photo unavailable: " .
                        $display_name

                    : $display_name;

                // ==================================
                // CHECK RECOMMENDATION ELIGIBILITY
                // ==================================

                // Check supported category.
                $valid_category = in_array(
                    $category,
                    $allowedCategories,
                    true
                );

                // Check daily cost.
                $valid_daily_cost =
                    $daily_cost !== null &&
                    is_numeric($daily_cost) &&
                    is_finite((float) $daily_cost) &&
                    (float) $daily_cost > 0;

                // Determine recommendation data eligibility.
                $eligible =
                    $is_active &&
                    $valid_category &&
                    $valid_daily_cost;

                $eligibility_reasons = [];

                if (!$is_active) {

                    $eligibility_reasons[] =
                        "Destination is archived.";
                }

                if (!$valid_category) {

                    $eligibility_reasons[] =
                        "Supported category is not set.";
                }

                if (!$valid_daily_cost) {

                    $eligibility_reasons[] =
                        "Valid daily cost is not set.";
                }

                ?>

                <article class="card">

                    <!-- Destination image with fallback -->

                    <img
                        src="<?= escapeHtml($image_url) ?>"

                        alt="<?= escapeHtml($image_alt) ?>"

                        class="<?= $is_placeholder
                            ? "placeholder-image"
                            : "destination-image" ?>"

                        data-destination-name="<?= escapeHtml(
                            $display_name
                        ) ?>"

                        loading="lazy"
                    >

                    <!-- Inform administrators of missing images -->

                    <div
                        class="image-notice"
                        <?= $is_placeholder ? "" : "hidden" ?>
                    >

                        Photo unavailable. Use Edit to add a photo.

                    </div>

                    <div class="content">

                        <p class="destination-id">

                            ID: <?= $id ?>

                        </p>

                        <h3>

                            <?= escapeHtml($display_name) ?>

                        </h3>

                        <p class="state">

                            <?= escapeHtml(
                                displayText(
                                    $destination["state"]
                                )
                            ) ?>

                        </p>

                        <p class="status">

                            <strong>Status:</strong>

                            <span class="<?= $is_active
                                ? "active-status"
                                : "archived-status" ?>">

                                <?= $is_active
                                    ? "Active"
                                    : "Archived" ?>

                            </span>

                        </p>

                        <p class="description"><?= escapeHtml(
                            $destination["description"]
                        ) ?></p>

                        <!-- Recommendation details -->

                        <section class="recommendation-details">

                            <h4>Recommendation Details</h4>

                            <div class="detail-row">

                                <span class="detail-label">

                                    Category

                                </span>

                                <span class="detail-value">

                                    <?= escapeHtml(
                                        displayText($category)
                                    ) ?>

                                </span>

                            </div>

                            <div class="detail-row">

                                <span class="detail-label">

                                    Estimated Cost Per Person

                                </span>

                                <span class="detail-value cost-value">

                                    <?= escapeHtml(
                                        displayCost(
                                            $estimated_cost
                                        )
                                    ) ?>

                                </span>

                            </div>

                            <div class="detail-row">

                                <span class="detail-label">

                                    Daily Cost Per Person

                                </span>

                                <span class="detail-value cost-value">

                                    <?= escapeHtml(
                                        displayCost($daily_cost)
                                    ) ?>

                                </span>

                            </div>

                            <div class="detail-row">

                                <span class="detail-label">

                                    Best Season to Visit

                                </span>

                                <span class="detail-value">

                                    <?= escapeHtml(
                                        displayText(
                                            $best_season
                                        )
                                    ) ?>

                                </span>

                            </div>

                            <?php if ($eligible): ?>

                                <div class="eligibility eligible">

                                    <strong>

                                        Recommendation Ready

                                    </strong>

                                    Eligible for AI recommendation
                                    matching, subject to the
                                    traveller's preferences and budget.

                                </div>

                            <?php else: ?>

                                <div class="eligibility not-eligible">

                                    <strong>

                                        Not Recommendation Ready

                                    </strong>

                                    <?= escapeHtml(
                                        implode(
                                            " ",
                                            $eligibility_reasons
                                        )
                                    ) ?>

                                </div>

                            <?php endif; ?>

                        </section>

                        <!-- Existing destination actions -->

                        <div class="actions">

                            <a
                                class="edit"
                                href="edit_destination.php?id=<?= $id ?>"
                            >

                                Edit

                            </a>

                            <form
                                action="update_destination_status.php"
                                method="POST"
                                onsubmit="return confirm('Change this destination status?');"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= escapeHtml(
                                        $_SESSION["destination_status_csrf"]
                                    ) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="destination_id"
                                    value="<?= $id ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="<?= $is_active
                                        ? "archive"
                                        : "restore" ?>"
                                >

                                <button
                                    type="submit"
                                    class="status-btn <?= $is_active
                                        ? "archive"
                                        : "restore" ?>"
                                >

                                    <?= $is_active
                                        ? "Archive"
                                        : "Restore" ?>

                                </button>

                            </form>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<script>

"use strict";

// ==========================================
// BROWSER-LEVEL DESTINATION IMAGE FALLBACK
// ==========================================

const placeholderImage =
    "../assets/destination-placeholder.svg";

function applyImageFallback(image) {

    // Prevent an infinite fallback loop.
    if (
        image.getAttribute("src") === placeholderImage
    ) {
        return;
    }

    const destinationName =
        image.dataset.destinationName || "Destination";

    image.classList.remove("destination-image");

    image.classList.add("placeholder-image");

    image.alt =
        "Destination photo unavailable: " +
        destinationName;

    const card = image.closest(".card");

    if (card) {

        const notice =
            card.querySelector(".image-notice");

        if (notice) {

            notice.hidden = false;
        }
    }

    image.src = placeholderImage;
}

// Handle damaged or unavailable image files.

document.querySelectorAll(".card img").forEach(image => {

    image.addEventListener("error", () => {

        applyImageFallback(image);

    });

    // Handle images that failed before the listener
    // was attached.

    if (
        image.complete &&
        image.naturalWidth === 0
    ) {

        applyImageFallback(image);
    }

});

</script>

</body>

</html>