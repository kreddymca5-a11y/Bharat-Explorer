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

// Redirect back to the expense tracker with a message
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

// Reject unexpected input types
foreach (['category', 'description', 'expense_date'] as $field) {
    if (isset($_POST[$field]) && !is_string($_POST[$field])) {
        http_response_code(400);
        exit("Invalid expense data.");
    }
}

// Receive form data
$trip_id = filter_input(
    INPUT_POST,
    'trip_id',
    FILTER_VALIDATE_INT
);

$category = trim($_POST['category'] ?? '');
$description = trim($_POST['description'] ?? '');
$amount = $_POST['amount'] ?? null;
$expense_date = trim($_POST['expense_date'] ?? '');

// Allowed expense categories
$allowed_categories = [
    'transport',
    'hotel',
    'food',
    'sightseeing',
    'shopping',
    'other'
];

// Validate trip ID
if (
    $trip_id === false ||
    $trip_id === null ||
    $trip_id <= 0
) {
    redirectExpense(
        0,
        "Invalid trip selected."
    );
}

// Validate category
if (!in_array($category, $allowed_categories, true)) {
    redirectExpense(
        $trip_id,
        "Please select a valid expense category."
    );
}

// Validate amount as a decimal string.
// Minimum: 0.01
// Maximum: 99999999.99
// Maximum decimal places: 2
//
// Accepted: 10, 10.5, 10.50, 0.01
// Rejected: 0, -10, 10.999, 1e3
if (
    !is_string($amount) ||
    !preg_match(
        '/\A(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?\z/',
        $amount
    ) ||
    !preg_match('/[1-9]/', $amount)
) {
    redirectExpense(
        $trip_id,
        "Enter an amount from 0.01 to 99999999.99 with at most 2 decimal places."
    );
}

// Validate expense date
if (
    !preg_match(
        '/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/',
        $expense_date
    )
) {
    redirectExpense(
        $trip_id,
        "Please enter a valid expense date."
    );
}

$date = DateTime::createFromFormat(
    '!Y-m-d',
    $expense_date
);

if (
    !$date ||
    $date->format('Y-m-d') !== $expense_date ||
    $expense_date < '1000-01-01'
) {
    redirectExpense(
        $trip_id,
        "Please enter a valid expense date."
    );
}

// Validate description
if (
    !mb_check_encoding($description, 'UTF-8') ||
    mb_strlen($description, 'UTF-8') > 255
) {
    redirectExpense(
        $trip_id,
        "Description must be valid text and must not exceed 255 characters."
    );
}

try {
    // Start database transaction
    $conn->beginTransaction();

    // Verify trip ownership and lock the trip row
    $sql = "SELECT id, status
            FROM trip_plans
            WHERE id = :trip_id
              AND user_id = :user_id
            FOR UPDATE";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':trip_id' => $trip_id,
        ':user_id' => $user_id
    ]);

    $trip = $stmt->fetch(PDO::FETCH_ASSOC);

    // Reject trips not owned by the logged-in user
    if (!$trip) {
        $conn->rollBack();

        redirectExpense(
            $trip_id,
            "Trip not found or access denied."
        );
    }

    // Prevent new expenses for cancelled trips
    if ($trip['status'] === 'cancelled') {
        $conn->rollBack();

        redirectExpense(
            $trip_id,
            "Cannot add expenses to a cancelled trip."
        );
    }

    // Insert expense using a prepared statement
    $sql = "INSERT INTO trip_expenses
            (
                trip_id,
                category,
                description,
                amount,
                expense_date
            )
            VALUES
            (
                :trip_id,
                :category,
                :description,
                :amount,
                :expense_date
            )";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':trip_id' => $trip_id,
        ':category' => $category,
        ':description' => $description,
        ':amount' => $amount,
        ':expense_date' => $expense_date
    ]);

    // Save transaction
    $conn->commit();

    redirectExpense(
        $trip_id,
        "Expense added successfully!"
    );

} catch (PDOException $e) {
    // Undo transaction if a database error occurs
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log($e->getMessage());

    redirectExpense(
        $trip_id,
        "Unable to add expense. Please try again."
    );
}