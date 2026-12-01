<?php
session_start();

// Allow only logged-in administrators.
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../php/db_connection.php';

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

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
        "SELECT id, name, state, description, image, is_active
         FROM destinations
         ORDER BY id ASC"
    );

    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log(
        "Admin destinations error: " . $e->getMessage()
    );

    http_response_code(500);

    $error = "Unable to load destinations. Please try again later.";
}

// Retain compatibility with the existing Edit handler.
if (
    $error === "" &&
    $message === "" &&
    isset($_GET["updated"])
) {
    $message = "Destination updated successfully!";
}

if ($error === "" && isset($_GET["error"])) {

    $errors = [
        "invalid"  => "Invalid destination ID.",
        "notfound" => "Destination not found.",
        "booked"   => "Cannot delete a destination with existing bookings.",
        "database" => "A database error occurred."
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

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Destinations - Bharat Explorer</title>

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

        /* Navigation buttons */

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

        /* Add Destination button */

        .add {
            background: #198754;
            color: white;
            font-weight: bold;
        }

        .add:hover {
            background: #146c43;
        }

        /* Destination cards */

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
        }

        .card img {
            display: block;
            width: 100%;
            height: 190px;
            object-fit: cover;
        }

        .content {
            padding: 20px;
        }

        .state {
            color: #1769aa;
            font-weight: bold;
        }

        .destination-id {
            color: #666;
            font-size: 13px;
        }

        .description {
            color: #333;
            white-space: pre-wrap;
        }

        .status {
            font-size: 14px;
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
            color: #173b63;
            font-weight: bold;
        }

        .error {
            color: #c62828;
            font-weight: bold;
        }

        .empty {
            color: #555;
        }

        /* Mobile responsive navigation */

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

                $image = trim(
                    (string) ($destination["image"] ?? "")
                );

                $display_name = $name !== ""
                    ? $name
                    : "Destination #" . $id;

                ?>

                <article class="card">

                    <?php if ($image !== ""): ?>

                        <img
                            src="../images/<?= escapeHtml(rawurlencode($image)) ?>"
                            alt="<?= escapeHtml($display_name) ?>"
                            loading="lazy"
                        >

                    <?php endif; ?>

                    <div class="content">

                        <p class="destination-id">
                            ID: <?= $id ?>
                        </p>

                        <h3>
                            <?= escapeHtml($display_name) ?>
                        </h3>

                        <p class="state">
                            <?= escapeHtml($destination["state"]) ?>
                        </p>

                        <p class="status">

                            <strong>Status:</strong>

                            <?= $is_active ? "Active" : "Archived" ?>

                        <p class="description"><?= escapeHtml($destination["description"]) ?></p>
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
                                    value="<?= escapeHtml($_SESSION["destination_status_csrf"]) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="destination_id"
                                    value="<?= $id ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="<?= $is_active ? "archive" : "restore" ?>"
                                >

                                <button
                                    type="submit"
                                    class="status-btn <?= $is_active ? "archive" : "restore" ?>"
                                >
                                    <?= $is_active ? "Archive" : "Restore" ?>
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