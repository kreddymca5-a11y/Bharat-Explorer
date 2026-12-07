<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Only logged-in users can book.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/php/db_connection.php";

date_default_timezone_set("Asia/Kolkata");

$user_id = (int) $_SESSION["user_id"];
$method = $_SERVER["REQUEST_METHOD"];

if ($method !== "GET" && $method !== "POST") {
    header("Allow: GET, POST");
    http_response_code(405);
    exit("Method not allowed.");
}

$message = "";
$success = false;
$selected_destination = "";
$travel_date = "";
$today = date("Y-m-d");
$maximum_date = "9999-12-31";

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

function validTravelDate(string $value): bool
{
    if (
        !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value) ||
        $value < "1000-01-01" ||
        $value > "9999-12-31"
    ) {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat("!Y-m-d", $value);

    return $date !== false && $date->format("Y-m-d") === $value;
}

function bookingTablesUseInnoDB(PDO $conn): bool
{
    $stmt = $conn->query(
        "SELECT TABLE_NAME, ENGINE
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME IN (
               'destinations',
               'bookings',
               'notifications'
           )"
    );

    $tables = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach (["destinations", "bookings", "notifications"] as $table) {
        if (
            !isset($tables[$table]) ||
            strcasecmp((string) $tables[$table], "InnoDB") !== 0
        ) {
            return false;
        }
    }

    return true;
}

function redirectBookingMessage(string $message, string $page): void
{
    $_SESSION["booking_message"] = $message;
    header("Location: " . $page, true, 303);
    exit;
}

// Generate CSRF token.
if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"])
) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Generate or validate the signed booking-request token.
if ($method === "POST") {
    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        http_response_code(403);
        exit("Invalid request. Refresh the booking page and try again.");
    }

    $request_token = $_POST["request_token"] ?? "";
    $request_signature = $_POST["request_signature"] ?? "";

    if (
        !is_string($request_token) ||
        !preg_match('/\A[a-f0-9]{64}\z/', $request_token) ||
        !is_string($request_signature) ||
        !hash_equals(
            hash_hmac("sha256", $request_token, $_SESSION["csrf_token"]),
            $request_signature
        )
    ) {
        http_response_code(400);
        exit("Invalid booking request. Please open the booking page again.");
    }
} else {
    $request_token = bin2hex(random_bytes(32));
    $request_signature = hash_hmac(
        "sha256",
        $request_token,
        $_SESSION["csrf_token"]
    );
}

// Display a message after redirect.
if (
    isset($_SESSION["booking_message"]) &&
    is_string($_SESSION["booking_message"])
) {
    $message = $_SESSION["booking_message"];
    $success = true;
}

unset($_SESSION["booking_message"]);

// Load ONLY active destinations for the booking form.
try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $conn->query(
        "SELECT id, name, state
         FROM destinations
         WHERE is_active = 1
         ORDER BY name ASC"
    );

    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Load booking destinations: " . $e->getMessage());
    http_response_code(500);
    exit("Unable to load destinations. Please try again later.");
}

$destination_lookup = [];

foreach ($destinations as $destination) {
    $destination_lookup[(int) $destination["id"]] = $destination;
}

// Validate Book Now links, including manually entered URLs.
if ($method === "GET" && array_key_exists("destination_id", $_GET)) {
    $input = $_GET["destination_id"];

    $requested_id = is_string($input)
        ? filter_var(
            $input,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        )
        : false;

    if (
        $requested_id === false ||
        !isset($destination_lookup[$requested_id])
    ) {
        http_response_code(404);
        $success = false;
        $message = "This destination is unavailable for new bookings.";
    } else {
        $selected_destination = (string) $requested_id;
    }
}

// Process booking.
if ($method === "POST") {
    $success = false;
    $message = "";

    $destination_input = $_POST["destination_id"] ?? "";
    $date_input = $_POST["travel_date"] ?? "";

    if (!is_string($destination_input) || !is_string($date_input)) {
        http_response_code(400);
        exit("Invalid booking data.");
    }

    $selected_destination = $destination_input;
    $travel_date = $date_input;

    $destination_id = filter_var(
        $destination_input,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if ($destination_id === false) {
        http_response_code(400);
        $message = "Please select a valid destination.";

    } elseif (
        !validTravelDate($travel_date) ||
        $travel_date < $today
    ) {
        http_response_code(400);
        $message = "Please select today or a future travel date.";

    } else {
        try {
            if (!bookingTablesUseInnoDB($conn)) {
                throw new RuntimeException(
                    "destinations, bookings and notifications must use InnoDB."
                );
            }

            $conn->beginTransaction();

            /*
             * Lock the destination row and check its CURRENT status.
             * Do not rely only on the dropdown or an earlier SELECT.
             */
            $check = $conn->prepare(
                "SELECT id, name, is_active
                 FROM destinations
                 WHERE id = :destination_id
                 FOR UPDATE"
            );

            $check->execute([
                ":destination_id" => $destination_id
            ]);

            $locked_destination = $check->fetch(PDO::FETCH_ASSOC);

            if (
                !$locked_destination ||
                (int) $locked_destination["is_active"] !== 1
            ) {
                $conn->rollBack();

                http_response_code(409);
                $message =
                    "This destination is no longer available for new bookings. " .
                    "Please choose another destination.";

                $selected_destination = "";

                // Remove a destination archived after the dropdown was loaded.
                $destinations = array_values(array_filter(
                    $destinations,
                    static fn($d) => (int) $d["id"] !== $destination_id
                ));

            } else {
                // Save booking. Existing unique indexes prevent duplicates.
                $stmt = $conn->prepare(
                    "INSERT INTO bookings
                        (user_id, destination_id, travel_date, request_token)
                     VALUES
                        (:user_id, :destination_id, :travel_date, :request_token)"
                );

                $stmt->execute([
                    ":user_id" => $user_id,
                    ":destination_id" => $destination_id,
                    ":travel_date" => $travel_date,
                    ":request_token" => $request_token
                ]);

                // Use the destination name read under the lock.
                $notification_title = "Booking Confirmed";

                $notification_message =
                    "Your booking for " .
                    $locked_destination["name"] .
                    " on " .
                    $travel_date .
                    " has been saved successfully.";

                $stmt = $conn->prepare(
                    "INSERT INTO notifications (user_id, title, message)
                     VALUES (:user_id, :title, :message)"
                );

                $stmt->execute([
                    ":user_id" => $user_id,
                    ":title" => $notification_title,
                    ":message" => $notification_message
                ]);

                // Save both records together and release the row lock.
                $conn->commit();

                redirectBookingMessage(
                    "Booking successful! A notification has been created.",
                    "booking.php"
                );
            }

        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            // MySQL error 1062: duplicate unique key.
            if (
                $e instanceof PDOException &&
                (int) ($e->errorInfo[1] ?? 0) === 1062
            ) {
                try {
                    // Same form submitted again.
                    $check = $conn->prepare(
                        "SELECT id
                         FROM bookings
                         WHERE request_token = :request_token
                           AND user_id = :user_id
                         LIMIT 1"
                    );

                    $check->execute([
                        ":request_token" => $request_token,
                        ":user_id" => $user_id
                    ]);

                    if ($check->fetchColumn() !== false) {
                        redirectBookingMessage(
                            "This booking request was already saved. " .
                            "No duplicate booking was created.",
                            "my_bookings.php"
                        );
                    }

                    // Same user, destination and travel date.
                    $check = $conn->prepare(
                        "SELECT id
                         FROM bookings
                         WHERE user_id = :user_id
                           AND destination_id = :destination_id
                           AND travel_date = :travel_date
                         LIMIT 1"
                    );

                    $check->execute([
                        ":user_id" => $user_id,
                        ":destination_id" => $destination_id,
                        ":travel_date" => $travel_date
                    ]);

                    if ($check->fetchColumn() !== false) {
                        redirectBookingMessage(
                            "You already have a booking for this destination " .
                            "on this date. Please check My Bookings.",
                            "my_bookings.php"
                        );
                    }

                } catch (PDOException $check_error) {
                    error_log(
                        "Duplicate booking check: " .
                        $check_error->getMessage()
                    );
                }
            }

            error_log("Booking error: " . $e->getMessage());
            http_response_code(500);

            $message =
                "Booking failed. Please check My Bookings before trying again.";
        }
    }
}

$has_destinations = count($destinations) > 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Book Destination - Bharat Explorer</title>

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
            padding: 25px;
            text-align: center;
        }

        .container {
            max-width: 450px;
            margin: 60px auto;
            padding: 35px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h2 {
            color: #173b63;
            text-align: center;
        }

        label {
            display: block;
            margin-top: 20px;
            font-weight: bold;
        }

        select,
        input {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font: inherit;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 25px;
            background: #1769aa;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font: inherit;
            font-weight: bold;
        }

        button:hover {
            background: #12558b;
        }

        .message {
            text-align: center;
            color: #b00020;
            padding: 12px;
            background: #fce8e8;
            border-radius: 6px;
        }

        .success {
            color: #146c43;
            background: #e8f5e9;
        }

        .back {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #1769aa;
        }

        @media (max-width: 500px) {
            .container {
                margin: 25px 15px;
                padding: 25px;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Bharat Explorer</h1>
    <p>Plan Your Next Adventure</p>
</header>

<main class="container">

    <h2>Book a Tourist Destination</h2>

    <?php if ($message !== ""): ?>
        <p class="message <?= $success ? 'success' : '' ?>"
           role="<?= $success ? 'status' : 'alert' ?>">
            <?= escapeHtml($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($has_destinations): ?>

        <form method="POST" action="booking.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escapeHtml($_SESSION['csrf_token']) ?>">

            <input type="hidden"
                   name="request_token"
                   value="<?= escapeHtml($request_token) ?>">

            <input type="hidden"
                   name="request_signature"
                   value="<?= escapeHtml($request_signature) ?>">

            <label for="destination_id">Select Destination</label>

            <select name="destination_id"
                    id="destination_id"
                    required>

                <option value="">-- Choose Destination --</option>

                <?php foreach ($destinations as $destination): ?>
                    <option
                        value="<?= (int) $destination['id'] ?>"
                        <?= $selected_destination ===
                            (string) $destination['id']
                            ? 'selected' : '' ?>>
                        <?= escapeHtml(
                            $destination['name'] .
                            " - " .
                            $destination['state']
                        ) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label for="travel_date">Travel Date</label>

            <input type="date"
                   id="travel_date"
                   name="travel_date"
                   min="<?= escapeHtml($today) ?>"
                   max="<?= escapeHtml($maximum_date) ?>"
                   value="<?= escapeHtml($travel_date) ?>"
                   required>

            <button type="submit">Confirm Booking</button>

        </form>

    <?php else: ?>

        <p>No destinations are currently available for new bookings.</p>

    <?php endif; ?>

    <a href="my_bookings.php" class="back">View My Bookings</a>
    <a href="notifications.php" class="back">View Notifications</a>
    <a href="dashboard.php" class="back">Back to Dashboard</a>

</main>

</body>
</html>