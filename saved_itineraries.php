<?php
session_start();

// Redirect users who are not logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/php/db_connection.php';

// Safely display text in HTML.
function escapeHtml($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Convert a MySQL DECIMAL(10,2) amount into whole paise.
function amountToPaise($amount): int
{
    $parts = explode('.', (string)$amount, 2);

    return ((int)$parts[0] * 100)
        + (int)str_pad($parts[1] ?? '', 2, '0');
}

// Format paise as rupees.
function money(int $paise): string
{
    return '₹' . number_format($paise / 100, 2);
}

$userId = (int)$_SESSION['user_id'];

$selectedId = null;
$selected = null;
$days = [];
$itineraries = [];

// Validate the requested itinerary ID.
if (isset($_GET['id'])) {
    $selectedId = filter_var(
        $_GET['id'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($selectedId === false) {
        http_response_code(400);
        exit('Invalid itinerary ID.');
    }
}

try {
    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    if ($selectedId !== null) {

        // Load the itinerary only if it belongs to this user.
        $stmt = $conn->prepare(
            'SELECT
                s.id,
                s.travel_days,
                s.total_budget,
                s.created_at,
                d.name AS destination_name,
                d.state
             FROM saved_itineraries s
             LEFT JOIN destinations d
                ON d.id = s.destination_id
             WHERE s.id = :id
               AND s.user_id = :user_id'
        );

        $stmt->execute([
            'id' => $selectedId,
            'user_id' => $userId
        ]);

        $selected = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$selected) {
            http_response_code(404);
            exit('Itinerary not found.');
        }

        // Load daily records after confirming ownership.
        $stmt = $conn->prepare(
            'SELECT *
             FROM saved_itinerary_days
             WHERE itinerary_id = ?
             ORDER BY day_number ASC'
        );

        $stmt->execute([$selectedId]);

        $days = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } else {

        // Load only the logged-in user's saved itineraries.
        $stmt = $conn->prepare(
            'SELECT
                s.id,
                s.travel_days,
                s.total_budget,
                s.created_at,
                d.name AS destination_name,
                d.state
             FROM saved_itineraries s
             LEFT JOIN destinations d
                ON d.id = s.destination_id
             WHERE s.user_id = ?
             ORDER BY s.created_at DESC, s.id DESC'
        );

        $stmt->execute([$userId]);

        $itineraries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);
    exit('Unable to load saved itineraries.');
}

// Expense categories stored in saved_itinerary_days.
$expenseFields = [
    'hotel_estimate' => 'Hotel / Accommodation',
    'food_estimate' => 'Food',
    'transport_estimate' => 'Transport',
    'sightseeing_estimate' => 'Sightseeing / Activities',
    'other_estimate' => 'Other Expenses'
];

$totalEstimate = 0;
$enteredCount = 0;

// Calculate the total of all entered daily estimates.
if ($selected) {
    foreach ($days as $day) {
        foreach ($expenseFields as $field => $label) {
            if ($day[$field] !== null) {
                $totalEstimate += amountToPaise($day[$field]);
                $enteredCount++;
            }
        }
    }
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

    <title>Saved Itineraries - Bharat Explorer</title>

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

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
        }

        .button {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 12px 18px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
        }

        .button:hover {
            background: #12558b;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }

        .delete-button {
            background: #b02a37;
        }

        .delete-button:hover {
            background: #8f202b;
        }

        .card {
            background: white;
            padding: 25px;
            margin-bottom: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h2,
        h3 {
            color: #173b63;
        }

        .activity {
            background: #f3f7fc;
            padding: 14px;
            margin-bottom: 10px;
            border-left: 4px solid #1769aa;
            border-radius: 6px;
        }

        .activity p {
            margin: 7px 0 0;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #173b63;
            color: white;
        }

        .warning {
            color: #b02a37;
            font-weight: bold;
        }

        .note {
            background: #fff3cd;
            padding: 14px;
            border-radius: 7px;
            line-height: 1.5;
        }
    </style>
</head>

<body>

<header>
    <h1>Saved Itineraries</h1>
    <p>Bharat Explorer</p>
</header>

<main class="container">

    <!-- NAVIGATION BUTTONS -->

    <nav class="navigation">

        <a href="dashboard.php" class="button">
            Dashboard
        </a>

        <a href="itinerary.php" class="button">
            Generate Itinerary
        </a>

        <?php if ($selected): ?>

            <a href="saved_itineraries.php" class="button">
                All Saved Itineraries
            </a>

        <?php endif; ?>

    </nav>

    <?php if (!$selected): ?>

        <!-- SAVED ITINERARIES LIST -->

        <h2>Your Saved Itineraries</h2>

        <?php if (!$itineraries): ?>

            <section class="card">
                <p>You have not saved any itineraries yet.</p>
            </section>

        <?php endif; ?>

        <?php foreach ($itineraries as $item): ?>

            <section class="card">

                <h2>
                    <?= escapeHtml(
                        $item['destination_name']
                        ?? 'Destination unavailable'
                    ) ?>
                </h2>

                <p>
                    State:
                    <?= escapeHtml(
                        $item['state'] ?? 'Unavailable'
                    ) ?>
                </p>

                <p>
                    Duration:
                    <?= (int)$item['travel_days'] ?> days
                </p>

                <p>
                    Planned Budget:
                    <strong>
                        <?= money(
                            amountToPaise($item['total_budget'])
                        ) ?>
                    </strong>
                </p>

                <p>
                    Saved:
                    <?= escapeHtml($item['created_at']) ?>
                </p>

                <a
                    href="saved_itineraries.php?id=<?= (int)$item['id'] ?>"
                    class="button"
                >
                    View Itinerary
                </a>

            </section>

        <?php endforeach; ?>

    <?php else: ?>

        <!-- SELECTED ITINERARY DETAILS -->

        <section class="card">

            <h2>
                <?= escapeHtml(
                    $selected['destination_name']
                    ?? 'Destination unavailable'
                ) ?>
            </h2>

            <p>
                Itinerary ID:
                <?= (int)$selected['id'] ?>
            </p>

            <p>
                Duration:
                <?= (int)$selected['travel_days'] ?> days
            </p>

            <p>
                Total Budget:
                <strong>
                    <?= money(
                        amountToPaise($selected['total_budget'])
                    ) ?>
                </strong>
            </p>

            <!-- EDIT AND DELETE BUTTONS -->

            <div class="actions">

                <a
                    href="edit_itinerary_expenses.php?id=<?= (int)$selected['id'] ?>"
                    class="button"
                >
                    Edit Saved Expenses
                </a>

                <a
                    href="delete_itinerary.php?id=<?= (int)$selected['id'] ?>"
                    class="button delete-button"
                >
                    Delete Itinerary
                </a>

            </div>

        </section>

        <!-- DAILY ACTIVITIES AND EXPENSES -->

        <?php foreach ($days as $day): ?>

            <section class="card">

                <h2>
                    Day <?= (int)$day['day_number'] ?>

                    <?= $day['is_flexible']
                        ? '— Flexible Day'
                        : '' ?>
                </h2>

                <div class="activity">
                    <strong>Morning</strong>

                    <p>
                        <?= escapeHtml($day['morning']) ?>
                    </p>
                </div>

                <div class="activity">
                    <strong>Afternoon</strong>

                    <p>
                        <?= escapeHtml($day['afternoon']) ?>
                    </p>
                </div>

                <div class="activity">
                    <strong>Evening</strong>

                    <p>
                        <?= escapeHtml($day['evening']) ?>
                    </p>
                </div>

                <h3>Saved Estimated Expenses</h3>

                <?php
                $dailyTotal = 0;
                $dailyCount = 0;
                ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Expense Category</th>
                                <th>Estimate</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($expenseFields as $field => $label): ?>

                                <?php
                                $value = $day[$field];

                                if ($value !== null) {
                                    $dailyTotal += amountToPaise($value);
                                    $dailyCount++;
                                }
                                ?>

                                <tr>

                                    <td>
                                        <?= escapeHtml($label) ?>
                                    </td>

                                    <td>
                                        <?= $value === null
                                            ? 'Not entered'
                                            : money(amountToPaise($value)) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            <tr>

                                <td>
                                    <strong>Daily Total</strong>
                                </td>

                                <td>
                                    <strong>
                                        <?= $dailyCount === 0
                                            ? 'Not entered'
                                            : money($dailyTotal) ?>
                                    </strong>
                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </section>

        <?php endforeach; ?>

        <!-- ESTIMATED TRIP EXPENSE SUMMARY -->

        <?php
        $budget = amountToPaise($selected['total_budget']);
        $balance = $budget - $totalEstimate;
        ?>

        <section class="card">

            <h2>Estimated Trip Expenses</h2>

            <p>
                Total Planned Budget:
                <strong>
                    <?= money($budget) ?>
                </strong>
            </p>

            <p>
                Total Entered Estimates:
                <strong>
                    <?= $enteredCount === 0
                        ? 'Not entered'
                        : money($totalEstimate) ?>
                </strong>
            </p>

            <p>
                <?= $balance < 0
                    ? 'Amount Over Budget:'
                    : 'Budget Not Yet Allocated:' ?>

                <strong>
                    <?= money(abs($balance)) ?>
                </strong>
            </p>

            <?php if ($balance < 0): ?>

                <p class="warning">
                    Your estimated expenses exceed your planned budget.
                </p>

            <?php endif; ?>

            <p class="note">
                These are saved estimates, not actual expenses or
                verified prices. Blank estimates are excluded
                from the totals.
            </p>

        </section>

    <?php endif; ?>

</main>

</body>
</html>