<?php
require_once __DIR__ . '/../php/session_security.php';
startBharatSession();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: destinations.php", true, 303);
    exit;
}

$session_token = $_SESSION["destination_status_csrf"] ?? "";
$submitted_token = $_POST["csrf_token"] ?? "";

if (
    !is_string($session_token) ||
    $session_token === "" ||
    !is_string($submitted_token) ||
    !hash_equals($session_token, $submitted_token)
) {
    http_response_code(403);
    exit("Invalid request. Refresh Manage Destinations and try again.");
}

function redirectStatus(string $message): void
{
    $_SESSION["destination_status_message"] = $message;
    header("Location: destinations.php", true, 303);
    exit;
}

$id_input = $_POST["destination_id"] ?? "";
$action = $_POST["action"] ?? "";

$destination_id = is_string($id_input)
    ? filter_var(
        $id_input,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    )
    : false;

if (
    $destination_id === false ||
    !is_string($action) ||
    !in_array($action, ["archive", "restore"], true)
) {
    redirectStatus("Invalid destination or action.");
}

require_once __DIR__ . '/../php/db_connection.php';

try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($action === "archive") {
        $stmt = $conn->prepare(
            "UPDATE destinations
             SET is_active = 0
             WHERE id = :id AND is_active = 1"
        );

        $stmt->execute([":id" => $destination_id]);

        $message = $stmt->rowCount() === 1
            ? "Destination archived successfully."
            : "Destination was not found or is already archived.";

    } else {
        // Do not reactivate an incomplete record such as ID 13.
        $stmt = $conn->prepare(
            "UPDATE destinations
             SET is_active = 1
             WHERE id = :id
               AND is_active = 0
               AND TRIM(COALESCE(name, '')) <> ''
               AND TRIM(COALESCE(state, '')) <> ''
               AND TRIM(COALESCE(description, '')) <> ''
               AND TRIM(COALESCE(image, '')) <> ''"
        );

        $stmt->execute([":id" => $destination_id]);

        $message = $stmt->rowCount() === 1
            ? "Destination restored successfully."
            : "Unable to restore. Check that the destination exists, is archived, and has a name, state, description and image.";
    }

    redirectStatus($message);

} catch (PDOException $e) {
    error_log("Destination status update: " . $e->getMessage());
    redirectStatus("Unable to update destination status. Please try again.");
}