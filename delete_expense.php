<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Check user login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Allow only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: trip_expenses.php");
    exit;
}

require_once __DIR__ . '/php/db_connection.php';

$user_id = (int) $_SESSION["user_id"];

// Redirect to the Expense Tracker
function redirectExpense($trip_id, $message)
{
    $_SESSION["expense_message"] = $message;

    $url = "trip_expenses.php";

    if ((int) $trip_id > 0) {
        $url .= "?trip_id=" . (int) $trip_id;
    }

    header("Location: " . $url);
    exit;
}

// Validate CSRF token
if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"]) ||
    !isset($_POST["csrf_token"]) ||
    !is_string($_POST["csrf_token"]) ||
    !hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"]
    )
) {
    http_response_code(403);
    exit("Invalid security token.");
}

// Validate expense ID
$expense_id = filter_input(
    INPUT_POST,
    'expense_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

// Validate trip ID
$trip_id = filter_input(
    INPUT_POST,
    'trip_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($trip_id === false || $trip_id === null) {
    redirectExpense(0, "Invalid trip selected.");
}

if ($expense_id === false || $expense_id === null) {
    redirectExpense($trip_id, "Invalid expense selected.");
}

try {

    // Delete only if:
    // - The expense belongs to the selected trip.
    // - The trip belongs to the logged-in user.
    // - The trip is not cancelled.
    //
    // The status check is part of the DELETE statement itself.

    $sql = "DELETE e
            FROM trip_expenses e
            INNER JOIN trip_plans t
                ON e.trip_id = t.id
            WHERE e.id = :expense_id
              AND e.trip_id = :trip_id
              AND t.user_id = :user_id
              AND t.status <> 'cancelled'";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':expense_id' => $expense_id,
        ':trip_id' => $trip_id,
        ':user_id' => $user_id
    ]);

    if ($stmt->rowCount() > 0) {
        redirectExpense(
            $trip_id,
            "Expense deleted successfully!"
        );
    }

    // No expense was deleted. Check whether this user's
    // trip is cancelled so we can show a useful message.

    $stmt = $conn->prepare(
        "SELECT status
         FROM trip_plans
         WHERE id = :trip_id
           AND user_id = :user_id"
    );

    $stmt->execute([
        ':trip_id' => $trip_id,
        ':user_id' => $user_id
    ]);

    $trip = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($trip && $trip['status'] === 'cancelled') {
        redirectExpense(
            $trip_id,
            "Cannot delete expenses from a cancelled trip."
        );
    }

    redirectExpense(
        $trip_id,
        "Expense not found or access denied."
    );

} catch (PDOException $e) {

    error_log($e->getMessage());

    redirectExpense(
        $trip_id,
        "Unable to delete expense. Please try again."
    );
}