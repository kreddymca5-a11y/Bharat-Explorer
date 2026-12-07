<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Allow only POST requests.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: destinations.php", true, 303);
    exit;
}

// Verify CSRF token.
$session_token = $_SESSION["csrf_token"] ?? "";
$submitted_token = $_POST["csrf_token"] ?? "";

if (
    !is_string($session_token) ||
    $session_token === "" ||
    !is_string($submitted_token) ||
    !hash_equals($session_token, $submitted_token)
) {
    http_response_code(403);
    exit("Invalid request. Refresh the Destinations page and try again.");
}

require_once __DIR__ . '/php/db_connection.php';

$user_id = (int) $_SESSION["user_id"];

function redirectFavorite(string $message): void
{
    $_SESSION["favorite_message"] = $message;
    header("Location: destinations.php", true, 303);
    exit;
}

// Validate destination ID.
$input = $_POST["destination_id"] ?? "";

$destination_id = is_string($input)
    ? filter_var(
        $input,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    )
    : false;

if ($destination_id === false) {
    redirectFavorite("Please select a valid destination.");
}

try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Both tables must support transactions and row locking.
    $stmt = $conn->query(
        "SELECT TABLE_NAME, ENGINE
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME IN ('destinations', 'favorites')"
    );

    $tables = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach (['destinations', 'favorites'] as $table) {
        if (
            !isset($tables[$table]) ||
            strcasecmp((string) $tables[$table], 'InnoDB') !== 0
        ) {
            throw new RuntimeException(
                'destinations and favorites must use InnoDB.'
            );
        }
    }

    $conn->beginTransaction();

    // Lock the destination and read its current status.
    $check = $conn->prepare(
        "SELECT id, is_active
         FROM destinations
         WHERE id = :destination_id
         FOR UPDATE"
    );

    $check->execute([
        ':destination_id' => $destination_id
    ]);

    $destination = $check->fetch(PDO::FETCH_ASSOC);

    if (
        !$destination ||
        (int) $destination['is_active'] !== 1
    ) {
        $conn->rollBack();

        redirectFavorite(
            "This destination is no longer available to add to favourites."
        );
    }

    // Preserve the existing duplicate-favourite protection.
    $stmt = $conn->prepare(
        "INSERT INTO favorites (user_id, destination_id)
         VALUES (:user_id, :destination_id)
         ON DUPLICATE KEY UPDATE id = id"
    );

    $stmt->execute([
        ':user_id' => $user_id,
        ':destination_id' => $destination_id
    ]);

    $conn->commit();

    redirectFavorite("Destination saved to favourites.");

} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log('Add favourite: ' . $e->getMessage());

    redirectFavorite("Unable to save destination. Please try again.");
}