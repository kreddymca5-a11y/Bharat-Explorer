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
    header("Location: my_favorites.php");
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

// Get logged-in user ID
$user_id = (int) $_SESSION["user_id"];

// Validate destination ID
$destination_id = filter_input(
    INPUT_POST,
    "destination_id",
    FILTER_VALIDATE_INT
);

if (!$destination_id || $destination_id < 1) {
    header("Location: my_favorites.php");
    exit;
}

try {

    // Remove favourite belonging to this user
    $sql = "DELETE FROM favorites
            WHERE user_id = ?
            AND destination_id = ?";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $user_id,
        $destination_id
    ]);

    if ($stmt->rowCount() > 0) {
        $_SESSION["favorite_message"] =
            "Destination removed from favourites.";
    } else {
        $_SESSION["favorite_message"] =
            "Destination is not in your favourites.";
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    $_SESSION["favorite_message"] =
        "Unable to remove destination.";

}

// Redirect to favourites page
header("Location: my_favorites.php");
exit;
?>