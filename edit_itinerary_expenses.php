<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Only logged-in users can edit saved itineraries.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/php/db_connection.php';

// Escape text before displaying it in HTML.
function escapeHtml($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Stop a request with an appropriate HTTP status.
function stopRequest(string $message, int $status): void
{
    http_response_code($status);
    exit(escapeHtml($message));
}

// Validate an individual expense amount.
function validateAmount($value): ?string
{
    if (!is_string($value)) {
        throw new InvalidArgumentException(
            'Invalid expense amount.'
        );
    }

    $value = trim($value);

    // Blank means "Not entered", not zero.
    if ($value === '') {
        return null;
    }

    // Allow non-negative amounts with up to two decimal places.
    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value)) {
        throw new InvalidArgumentException(
            'Enter a non-negative amount with no more than two decimal places.'
        );
    }

    $parts = explode('.', $value, 2);

    $whole = (int)$parts[0];

    $fraction = (int)str_pad(
        $parts[1] ?? '',
        2,
        '0'
    );

    // Convert rupees to integer paise.
    $paise = ($whole * 100) + $fraction;

    // Maximum individual expense: Rs. 1 crore.
    if ($paise > 1000000000) {
        throw new InvalidArgumentException(
            'Expense amount cannot exceed Rs. 1 crore.'
        );
    }

    // Return a normalized decimal value for MySQL.
    return intdiv($paise, 100) . '.' . str_pad(
        (string)($paise % 100),
        2,
        '0',
        STR_PAD_LEFT
    );
}

// Format a database amount for display.
function formatMoney($amount): string
{
    return "\u{20B9}" . number_format((float)$amount, 2);
}

$userId = (int)$_SESSION['user_id'];

$itineraryId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($itineraryId === false || $itineraryId === null) {
    stopRequest('Invalid itinerary ID.', 400);
}

$fields = [
    'hotel_estimate'       => 'Hotel / Accommodation',
    'food_estimate'        => 'Food',
    'transport_estimate'   => 'Transport',
    'sightseeing_estimate' => 'Sightseeing / Activities',
    'other_estimate'       => 'Other Expenses'
];

$method = $_SERVER['REQUEST_METHOD'] ?? '';

if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    stopRequest('Method not allowed.', 405);
}

// Validate CSRF protection before processing a save request.
if ($method === 'POST') {

    $token = $_POST['csrf_token'] ?? null;

    $expectedToken =
        $_SESSION['edit_itinerary_csrf'] ?? null;

    if (
        !is_string($token) ||
        !is_string($expectedToken) ||
        $expectedToken === '' ||
        !hash_equals($expectedToken, $token)
    ) {
        stopRequest(
            'Invalid request. Please reopen the edit page and try again.',
            403
        );
    }
}

$error = '';
$itinerary = null;
$days = [];

try {

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    if ($method === 'POST') {
        $conn->beginTransaction();
    }

    /*
     * Check ownership on both GET and POST.
     * Never trust the itinerary ID in the browser URL alone.
     */
    $sql = '
        SELECT
            s.id,
            s.total_budget,
            d.name AS destination_name
        FROM saved_itineraries s
        LEFT JOIN destinations d
            ON d.id = s.destination_id
        WHERE s.id = ?
          AND s.user_id = ?
    ';

    if ($method === 'POST') {
        $sql .= ' FOR UPDATE';
    }

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $itineraryId,
        $userId
    ]);

    $itinerary = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$itinerary) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        stopRequest(
            'Itinerary not found.',
            404
        );
    }

    // Load only the days belonging to the verified itinerary.
    $sql = '
        SELECT *
        FROM saved_itinerary_days
        WHERE itinerary_id = ?
        ORDER BY day_number ASC
    ';

    if ($method === 'POST') {
        $sql .= ' FOR UPDATE';
    }

    $stmt = $conn->prepare($sql);

    $stmt->execute([$itineraryId]);

    $days = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$days) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        stopRequest(
            'No saved days found for this itinerary.',
            404
        );
    }

    // Process the submitted expense form.
    if ($method === 'POST') {

        $submitted = $_POST['expenses'] ?? null;

        $validated = [];

        try {

            // The submitted days must match the saved days.
            if (
                !is_array($submitted) ||
                count($submitted) !== count($days)
            ) {
                throw new InvalidArgumentException(
                    'The submitted days do not match the saved itinerary.'
                );
            }

            foreach ($days as $day) {

                $dayId = (int)$day['id'];

                $values = $submitted[$dayId] ?? null;

                if (
                    !is_array($values) ||
                    count($values) !== count($fields)
                ) {
                    throw new InvalidArgumentException(
                        'Expense information is incomplete.'
                    );
                }

                foreach ($fields as $field => $label) {

                    if (!array_key_exists($field, $values)) {
                        throw new InvalidArgumentException(
                            'An expense field is missing.'
                        );
                    }

                    $validated[$dayId][$field] =
                        validateAmount($values[$field]);
                }
            }

        } catch (InvalidArgumentException $e) {

            $error = $e->getMessage();
        }

        if ($error === '') {

            /*
             * Restrict every update to both the day ID and
             * the itinerary whose ownership was verified.
             */
            $update = $conn->prepare('
                UPDATE saved_itinerary_days
                SET
                    hotel_estimate = ?,
                    food_estimate = ?,
                    transport_estimate = ?,
                    sightseeing_estimate = ?,
                    other_estimate = ?
                WHERE id = ?
                  AND itinerary_id = ?
            ');

            foreach ($validated as $dayId => $amounts) {

                $update->execute([
                    $amounts['hotel_estimate'],
                    $amounts['food_estimate'],
                    $amounts['transport_estimate'],
                    $amounts['sightseeing_estimate'],
                    $amounts['other_estimate'],
                    $dayId,
                    $itineraryId
                ]);
            }

            $conn->commit();

            // Invalidate the token after a successful save.
            unset($_SESSION['edit_itinerary_csrf']);

            header(
                'Location: saved_itineraries.php?id=' . $itineraryId,
                true,
                303
            );

            exit;

        } else {

            // No database changes are kept if validation fails.
            $conn->rollBack();

            // Preserve submitted values so the user can correct them.
            foreach ($days as &$day) {

                $dayId = (int)$day['id'];

                $values = is_array($submitted)
                    ? ($submitted[$dayId] ?? [])
                    : [];

                foreach ($fields as $field => $label) {

                    if (
                        is_array($values) &&
                        isset($values[$field]) &&
                        is_string($values[$field])
                    ) {
                        $day[$field] = $values[$field];
                    }
                }
            }

            unset($day);
        }
    }

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log($e->getMessage());

    stopRequest(
        'Unable to load or update expenses. Please check the PHP error log.',
        500
    );
}

// Create a CSRF token for the edit form.
if (empty($_SESSION['edit_itinerary_csrf'])) {

    $_SESSION['edit_itinerary_csrf'] =
        bin2hex(random_bytes(32));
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

    <title>Edit Saved Expenses - Bharat Explorer</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #263238;
        }

        header {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 30px 20px;
        }

        header h1 {
            margin: 0 0 10px;
        }

        header p {
            margin-bottom: 0;
        }

        .container {
            max-width: 1000px;
            margin: 25px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            padding: 24px;
            margin-bottom: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h2 {
            color: #173b63;
        }

        .expenses {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 7px;
        }

        input {
            width: 100%;
            padding: 11px;
            border: 1px solid #bbc9d8;
            border-radius: 6px;
            font-size: 16px;
        }

        input:focus {
            outline: 2px solid #1769aa;
            outline-offset: 2px;
        }

        .button {
            display: inline-block;
            background: #1769aa;
            color: white;
            border: 0;
            border-radius: 7px;
            padding: 12px 18px;
            text-decoration: none;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            margin: 0 8px 12px 0;
        }

        .button:hover {
            background: #12558b;
        }

        .green {
            background: #198754;
        }

        .green:hover {
            background: #146c43;
        }

        .error {
            color: #a61b29;
            background: #fce8e8;
            padding: 15px;
            border-radius: 7px;
        }

        .note {
            line-height: 1.5;
            color: #52606d;
        }

    </style>

</head>

<body>

<header>

    <h1>Edit Saved Expenses</h1>

    <p>Bharat Explorer</p>

</header>

<main class="container">

    <section class="card">

        <h2>
            <?= escapeHtml(
                $itinerary['destination_name']
                ?? 'Destination unavailable'
            ) ?>
        </h2>

        <p>
            Itinerary ID:
            <?= (int)$itinerary['id'] ?>
        </p>

        <p>
            Original Planned Budget:

            <strong>
                <?= formatMoney(
                    $itinerary['total_budget']
                ) ?>
            </strong>
        </p>

        <p class="note">
            Update your estimated expenses below.
            Leave an amount blank if you have not estimated it.
            Your original travel budget will not change.
        </p>

        <p class="note">
            Each individual expense must be between
            &#8377;0 and &#8377;1,00,00,000,
            with a maximum of two decimal places.
        </p>

    </section>

    <?php if ($error !== ''): ?>

        <p class="error" role="alert">

            <?= escapeHtml($error) ?>

        </p>

    <?php endif; ?>

    <form
        method="POST"
        action="edit_itinerary_expenses.php?id=<?= (int)$itineraryId ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapeHtml(
                $_SESSION['edit_itinerary_csrf']
            ) ?>"
        >

        <?php foreach ($days as $day): ?>

            <section class="card">

                <h2>
                    Day <?= (int)$day['day_number'] ?>
                </h2>

                <div class="expenses">

                    <?php foreach ($fields as $field => $label): ?>

                        <?php

                        $dayId = (int)$day['id'];

                        $inputId = $field . '_' . $dayId;

                        ?>

                        <div>

                            <label
                                for="<?= escapeHtml($inputId) ?>"
                            >
                                <?= escapeHtml($label) ?> (&#8377;)
                            </label>

                            <input
                                id="<?= escapeHtml($inputId) ?>"
                                type="number"
                                min="0"
                                max="10000000"
                                step="0.01"
                                name="expenses[<?= $dayId ?>][<?= escapeHtml($field) ?>]"
                                value="<?= escapeHtml($day[$field]) ?>"
                                placeholder="Not entered"
                            >

                        </div>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php endforeach; ?>

        <button
            type="submit"
            class="button green"
        >
            Save Updated Expenses
        </button>

        <a
            href="saved_itineraries.php?id=<?= (int)$itineraryId ?>"
            class="button"
        >
            Cancel
        </a>

    </form>

</main>

</body>

</html>