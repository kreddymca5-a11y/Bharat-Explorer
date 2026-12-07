<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Check user login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/php/db_connection.php';

// Allow only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my_trips.php");
    exit;
}

// Verify CSRF token
if (
    empty($_SESSION["csrf_token"]) ||
    !isset($_POST["csrf_token"]) ||
    !is_string($_POST["csrf_token"]) ||
    !hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"]
    )
) {
    http_response_code(403);
    exit("Invalid request.");
}

// Get user ID and trip ID
$user_id = (int) $_SESSION["user_id"];

$trip_id = filter_input(
    INPUT_POST,
    "trip_id",
    FILTER_VALIDATE_INT
);

// Validate trip ID
if (!$trip_id || $trip_id < 1) {
    $_SESSION["trip_message"] = "Invalid trip ID.";
    header("Location: my_trips.php");
    exit;
}

try {

    // Cancel only the logged-in user's planned trip
    $sql = "UPDATE trip_plans
            SET status = 'cancelled'
            WHERE id = :trip_id
            AND user_id = :user_id
            AND status = 'planned'";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':trip_id' => $trip_id,
        ':user_id' => $user_id
    ]);

    if ($stmt->rowCount() > 0) {

        $_SESSION["trip_message"] =
            "Trip cancelled successfully.";

    } else {

        $_SESSION["trip_message"] =
            "Unable to cancel this trip.";

    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    $_SESSION["trip_message"] =
        "Something went wrong. Please try again.";
}

// Redirect to My Trips page
header("Location: my_trips.php");
exit;