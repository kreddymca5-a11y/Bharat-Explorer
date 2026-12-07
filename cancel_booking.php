<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Only logged-in users can cancel bookings.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Cancellation must use POST.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my_bookings.php");
    exit;
}

require_once __DIR__ . "/php/db_connection.php";

$user_id = (int) $_SESSION["user_id"];

// Validate CSRF token.
$session_token = $_SESSION["csrf_token"] ?? "";
$submitted_token = $_POST["csrf_token"] ?? "";

if (
    !is_string($session_token) ||
    $session_token === "" ||
    !is_string($submitted_token) ||
    !hash_equals($session_token, $submitted_token)
) {
    http_response_code(403);
    exit("Invalid request. Please return to My Bookings and try again.");
}

// Validate booking ID.
$booking_input = $_POST["booking_id"] ?? null;

$booking_id = is_string($booking_input)
    ? filter_var(
        $booking_input,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    )
    : false;

if ($booking_id === false) {
    http_response_code(400);
    exit("Invalid booking ID.");
}

try {

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Both tables must support transactions.
    $stmt = $conn->query(
        "SELECT TABLE_NAME, ENGINE
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME IN ('bookings', 'notifications')"
    );

    $tables = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    if (
        !isset($tables["bookings"], $tables["notifications"]) ||
        strcasecmp($tables["bookings"], "InnoDB") !== 0 ||
        strcasecmp($tables["notifications"], "InnoDB") !== 0
    ) {
        throw new RuntimeException(
            "bookings and notifications must both use InnoDB."
        );
    }

    // Start transaction.
    $conn->beginTransaction();

    // Find and lock only this user's booking.
    $stmt = $conn->prepare(
        "SELECT b.id, b.travel_date, d.name AS destination_name
         FROM bookings b
         INNER JOIN destinations d
             ON d.id = b.destination_id
         WHERE b.id = :booking_id
           AND b.user_id = :user_id
         FOR UPDATE"
    );

    $stmt->execute([
        ":booking_id" => $booking_id,
        ":user_id" => $user_id
    ]);

    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {

        $conn->rollBack();

        $_SESSION["booking_message"] =
            "Booking not found or already cancelled.";

        header("Location: my_bookings.php", true, 303);
        exit;
    }

    // Delete only the logged-in user's booking.
    $stmt = $conn->prepare(
        "DELETE FROM bookings
         WHERE id = :booking_id
           AND user_id = :user_id"
    );

    $stmt->execute([
        ":booking_id" => $booking_id,
        ":user_id" => $user_id
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException(
            "Expected exactly one booking to be deleted."
        );
    }

    // Prepare cancellation notification.
    $notification_title = "Booking Cancelled";

    $notification_message =
        "Your Bharat Explorer booking #" .
        $booking_id .
        " for " .
        $booking["destination_name"];

    if (!empty($booking["travel_date"])) {
        $notification_message .=
            " on " . $booking["travel_date"];
    }

    $notification_message .= " has been cancelled.";

    // Create one unread notification.
    $stmt = $conn->prepare(
        "INSERT INTO notifications
            (user_id, title, message, is_read)
         VALUES
            (:user_id, :title, :message, 0)"
    );

    $stmt->execute([
        ":user_id" => $user_id,
        ":title" => $notification_title,
        ":message" => $notification_message
    ]);

    // Save cancellation and notification together.
    $conn->commit();

    $_SESSION["booking_message"] =
        "Booking cancelled successfully.";

    header("Location: my_bookings.php", true, 303);
    exit;

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log(
        "Booking cancellation error: " .
        $e->getMessage()
    );

    http_response_code(500);

    exit(
        "Unable to cancel the booking. " .
        "Please check My Bookings before trying again."
    );
}