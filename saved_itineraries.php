<?php

declare(strict_types=1);

require_once __DIR__ . '/php/session_security.php';
startBharatSession();

/* =========================================
   USER AUTHENTICATION
========================================= */

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/php/db_connection.php';

$userId = (int)$_SESSION['user_id'];

if ($userId < 1) {
    header('Location: login.php');
    exit;
}


/* =========================================
   HELPER FUNCTIONS
========================================= */

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function amountToPaise($amount): int
{
    $parts = explode('.', (string)$amount, 2);

    return ((int)$parts[0] * 100)
        + (int)str_pad($parts[1] ?? '', 2, '0');
}

function money(int $paise): string
{
    return '₹' . number_format($paise / 100, 2);
}

function travellerLabel($value): string
{
    if ($value === null || (int)$value < 1) {
        return 'Not recorded';
    }

    $count = (int)$value;

    return $count . ($count === 1
        ? ' Traveller'
        : ' Travellers');
}


/* =========================================
   DEFAULT VALUES
========================================= */

$selectedId = null;
$selected = null;
$days = [];
$itineraries = [];


/* =========================================
   VALIDATE ITINERARY ID
========================================= */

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


/* =========================================
   LOAD SAVED ITINERARIES
========================================= */

try {

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    if ($selectedId !== null) {

        /* Load selected itinerary with ownership check */

        $stmt = $conn->prepare(

            'SELECT
                s.id,
                s.travel_days,
                s.number_of_travellers,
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

        $selected = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$selected) {

            http_response_code(404);

            exit('Itinerary not found.');
        }


        /* Load daily records */

        $stmt = $conn->prepare(

            'SELECT sid.*
             FROM saved_itinerary_days sid
             INNER JOIN saved_itineraries s
                ON s.id = sid.itinerary_id
             WHERE sid.itinerary_id = ?
               AND s.user_id = ?
             ORDER BY sid.day_number ASC'
        );

        $stmt->execute([
            $selectedId,
            $userId
        ]);

        $days = $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );

    } else {

        /* Load only the current user's itineraries */

        $stmt = $conn->prepare(

            'SELECT
                s.id,
                s.travel_days,
                s.number_of_travellers,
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

        $itineraries = $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit('Unable to load saved itineraries.');
}


/* =========================================
   EXPENSE CATEGORIES
========================================= */

$expenseFields = [

    'hotel_estimate' =>
        'Hotel / Accommodation',

    'food_estimate' =>
        'Food',

    'transport_estimate' =>
        'Transport',

    'sightseeing_estimate' =>
        'Sightseeing / Activities',

    'other_estimate' =>
        'Other Expenses'
];


/* =========================================
   BUDGET SUMMARY
========================================= */

$totalEstimate = 0;

$enteredCount = 0;

$budget = 0;

$balance = 0;

$utilization = null;

$categoryTotals = [];

$categoryCounts = [];

foreach ($expenseFields as $field => $label) {

    $categoryTotals[$field] = 0;

    $categoryCounts[$field] = 0;
}


/* Calculate all saved expenses */

if ($selected) {

    $budget = amountToPaise(
        $selected['total_budget']
    );

    foreach ($days as $day) {

        foreach ($expenseFields as $field => $label) {

            if ($day[$field] !== null) {

                $amount = amountToPaise(
                    $day[$field]
                );

                $totalEstimate += $amount;

                $categoryTotals[$field] += $amount;

                $categoryCounts[$field]++;

                $enteredCount++;
            }
        }
    }

    $balance = $budget - $totalEstimate;

    if ($budget > 0 && $enteredCount > 0) {

        $utilization = round(

            ($totalEstimate / $budget) * 100,

            2
        );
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

<title>
    Saved Itineraries - Bharat Explorer
</title>

<style>

/* =========================================
   GENERAL DESIGN
========================================= */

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
    max-width: 1200px;
    margin: 30px auto;
    padding: 0 20px;
}

h2,
h3 {
    color: #173b63;
}

p {
    line-height: 1.6;
}


/* =========================================
   NAVIGATION AND BUTTONS
========================================= */

.navigation,
.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.navigation {
    margin-bottom: 25px;
}

.actions {
    margin-top: 20px;
}

.button {
    display: inline-block;
    background: #1769aa;
    color: white;
    padding: 12px 18px;
    border-radius: 7px;
    text-decoration: none;
    font-weight: bold;
    font-size: 15px;
    border: none;
    cursor: pointer;
}

.button:hover {
    background: #12558b;
}

.delete-button {
    background: #b02a37;
}

.delete-button:hover {
    background: #8f202b;
}

.green-button {
    background: #198754;
}

.green-button:hover {
    background: #146c43;
}

.gray-button {
    background: #6c757d;
}


/* =========================================
   CARDS
========================================= */

.card {
    background: white;
    padding: 25px;
    margin-bottom: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

.itinerary-grid {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 320px), 1fr));
    gap: 20px;
}

.itinerary-grid .card {
    margin-bottom: 0;
}

.summary-grid {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 190px), 1fr));
    gap: 15px;
    margin: 20px 0;
}

.summary-card {
    background: #f3f7fc;
    padding: 20px;
    border-radius: 9px;
    text-align: center;
}

.summary-card h3 {
    font-size: 16px;
    margin-top: 0;
}

.summary-card strong {
    color: #1769aa;
    font-size: 23px;
    overflow-wrap: anywhere;
}

.summary-card .green-text {
    color: #198754;
}

.summary-card .red-text {
    color: #b02a37;
}

.traveller-label {
    display: inline-block;
    background: #e7f1ff;
    color: #084298;
    padding: 8px 12px;
    border-radius: 6px;
    font-weight: bold;
}


/* =========================================
   DAILY ITINERARY
========================================= */

.day-card {
    padding: 0;
    overflow: hidden;
}

.day-header {
    background: #173b63;
    color: white;
    padding: 18px 25px;
    font-size: 21px;
    font-weight: bold;
}

.day-content {
    padding: 25px;
}

.activity {
    background: #f3f7fc;
    padding: 16px;
    margin-bottom: 12px;
    border-left: 5px solid #1769aa;
    border-radius: 6px;
}

.activity p {
    margin: 7px 0 0;
}

.morning {
    border-left-color: #f0ad00;
}

.afternoon {
    border-left-color: #1769aa;
}

.evening {
    border-left-color: #6f42c1;
}


/* =========================================
   EXPENSE TABLE
========================================= */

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
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #173b63;
    color: white;
}

.total-row {
    background: #eef4fa;
    font-weight: bold;
}


/* =========================================
   BUDGET PROGRESS
========================================= */

.progress-track {
    width: 100%;
    height: 18px;
    background: #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    margin: 15px 0;
}

.progress-fill {
    height: 100%;
    background: #198754;
    border-radius: 10px;
}

.progress-fill.danger {
    background: #dc3545;
}


/* =========================================
   NOTICES
========================================= */

.warning {
    color: #842029;
    background: #f8d7da;
    padding: 15px;
    border-radius: 7px;
    line-height: 1.6;
}

.note {
    background: #fff3cd;
    color: #664d03;
    padding: 14px;
    border-radius: 7px;
    line-height: 1.6;
}

.info {
    background: #e7f1ff;
    color: #084298;
    padding: 14px;
    border-radius: 7px;
    line-height: 1.6;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
}


/* =========================================
   FOOTER
========================================= */

footer {
    background: #173b63;
    color: white;
    text-align: center;
    padding: 20px;
    margin-top: 30px;
}


/* =========================================
   MOBILE RESPONSIVE DESIGN
========================================= */

@media (max-width: 600px) {

    .container {
        margin: 15px auto;
        padding: 0 12px;
    }

    .card,
    .day-content {
        padding: 18px;
    }

    .day-card {
        padding: 0;
    }

    .button {
        width: 100%;
        text-align: center;
    }

    header h1 {
        font-size: 25px;
    }

    .summary-card strong {
        font-size: 21px;
    }
}


/* =========================================
   PRINT DESIGN
========================================= */

@media print {

    .navigation,
    .actions,
    .no-print,
    footer {
        display: none !important;
    }

    body {
        background: white;
    }

    .container {
        max-width: 100%;
        margin: 0;
        padding: 0;
    }

    .card {
        box-shadow: none;
        border: 1px solid #ddd;
    }

    .day-card {
        break-inside: avoid;
    }

    header,
    .day-header,
    th {
        background: white;
        color: black;
    }
}

</style>

</head>

<body>


<!-- =========================================
     HEADER
========================================= -->

<header>

    <h1>
        📋 Saved Travel Itineraries
    </h1>

    <p>
        View and manage your personalized travel plans
    </p>

</header>


<main class="container">


<!-- =========================================
     NAVIGATION
========================================= -->

<nav class="navigation">

    <a href="dashboard.php" class="button">

        Dashboard

    </a>

    <a href="itinerary.php" class="button">

        Generate Intelligent Itinerary

    </a>

    <?php if ($selected): ?>

        <a
            href="saved_itineraries.php"
            class="button"
        >

            All Saved Itineraries

        </a>

    <?php endif; ?>

</nav>


<?php if (!$selected): ?>


<!-- =========================================
     SAVED ITINERARIES LIST
========================================= -->

<section class="card">

    <h2>
        Your Saved Itineraries
    </h2>

    <p>

        Total Saved Travel Plans:

        <strong>
            <?= count($itineraries) ?>
        </strong>

    </p>

</section>


<?php if (!$itineraries): ?>

    <section class="card empty-state">

        <h2>
            No Saved Itineraries
        </h2>

        <p>

            You have not saved any travel
            itineraries yet.

        </p>

        <a
            href="itinerary.php"
            class="button green-button"
        >

            Create Your First Itinerary

        </a>

    </section>

<?php endif; ?>


<div class="itinerary-grid">

    <?php foreach ($itineraries as $item): ?>

        <section class="card">

            <h2>

                📍 <?= escapeHtml(

                    $item['destination_name']
                    ?? 'Destination unavailable'

                ) ?>

            </h2>


            <p>

                <strong>Itinerary ID:</strong>

                <?= (int)$item['id'] ?>

            </p>


            <p>

                <strong>State:</strong>

                <?= escapeHtml(

                    $item['state'] ?? 'Unavailable'

                ) ?>

            </p>


            <p>

                <strong>Duration:</strong>

                <?= (int)$item['travel_days'] ?>

                <?= (int)$item['travel_days'] === 1
                    ? 'Day'
                    : 'Days' ?>

            </p>


            <p>

                <strong>Travellers:</strong>

                <span class="traveller-label">

                    <?= escapeHtml(

                        travellerLabel(
                            $item['number_of_travellers']
                        )

                    ) ?>

                </span>

            </p>


            <p>

                <strong>Planned Budget:</strong>

                <?= money(

                    amountToPaise(
                        $item['total_budget']
                    )

                ) ?>

            </p>


            <p>

                <strong>Saved:</strong>

                <?= escapeHtml(
                    $item['created_at']
                ) ?>

            </p>


            <a

                href="saved_itineraries.php?id=<?=

                    (int)$item['id']

                ?>"

                class="button"

            >

                View Itinerary

            </a>

        </section>

    <?php endforeach; ?>

</div>


<?php else: ?>


<!-- =========================================
     SELECTED ITINERARY DETAILS
========================================= -->

<section class="card">

    <h2>

        📍 <?= escapeHtml(

            $selected['destination_name']
            ?? 'Destination unavailable'

        ) ?>

    </h2>


    <p>

        <strong>Itinerary ID:</strong>

        <?= (int)$selected['id'] ?>

    </p>


    <p>

        <strong>State:</strong>

        <?= escapeHtml(

            $selected['state'] ?? 'Unavailable'

        ) ?>

    </p>


    <p>

        <strong>Saved On:</strong>

        <?= escapeHtml(
            $selected['created_at']
        ) ?>

    </p>


    <!-- TRIP SUMMARY -->

    <div class="summary-grid">

        <div class="summary-card">

            <h3>📅 Travel Duration</h3>

            <strong>

                <?= (int)$selected['travel_days'] ?>

                <?= (int)$selected['travel_days'] === 1
                    ? 'Day'
                    : 'Days' ?>

            </strong>

        </div>


        <div class="summary-card">

            <h3>👥 Travellers</h3>

            <strong>

                <?= escapeHtml(

                    travellerLabel(
                        $selected['number_of_travellers']
                    )

                ) ?>

            </strong>

        </div>


        <div class="summary-card">

            <h3>💰 Total Budget</h3>

            <strong>

                <?= money($budget) ?>

            </strong>

        </div>


        <div class="summary-card">

            <h3>📊 Estimated Expenses</h3>

            <strong>

                <?= $enteredCount === 0

                    ? 'Not entered'

                    : money($totalEstimate) ?>

            </strong>

        </div>


        <div class="summary-card">

            <h3>

                <?= $balance < 0

                    ? 'Amount Over Budget'

                    : 'Unallocated Budget' ?>

            </h3>

            <strong class="<?=

                $balance < 0

                    ? 'red-text'

                    : 'green-text'

            ?>">

                <?= money(abs($balance)) ?>

            </strong>

        </div>


        <div class="summary-card">

            <h3>📈 Budget Utilization</h3>

            <strong class="<?=

                $balance < 0

                    ? 'red-text'

                    : 'green-text'

            ?>">

                <?= $utilization === null

                    ? 'Not available'

                    : number_format(
                        $utilization,
                        2
                    ) . '%' ?>

            </strong>

        </div>

    </div>


    <?php if (
        $selected['number_of_travellers'] === null
    ): ?>

        <p class="info">

            This itinerary was saved before
            traveller count tracking was introduced.

            The number of travellers was not recorded.

        </p>

    <?php endif; ?>


    <!-- ACTION BUTTONS -->

    <div class="actions">

        <a

            href="edit_itinerary_expenses.php?id=<?=

                (int)$selected['id']

            ?>"

            class="button"

        >

            ✏️ Edit Saved Expenses

        </a>


        <button

            type="button"

            class="button green-button"

            onclick="window.print()"

        >

            🖨️ Print Itinerary

        </button>


        <a

            href="delete_itinerary.php?id=<?=

                (int)$selected['id']

            ?>"

            class="button delete-button"

        >

            Delete Itinerary

        </a>

    </div>

</section>


<!-- =========================================
     DAILY ACTIVITIES
========================================= -->

<h2>
    🗓️ Saved Daily Travel Plan
</h2>


<?php if (
    count($days) !== (int)$selected['travel_days']
): ?>

    <p class="warning">

        Some daily itinerary records may be missing.
        Review the saved travel plan before using it.

    </p>

<?php endif; ?>


<?php foreach ($days as $day): ?>

    <section class="card day-card">

        <div class="day-header">

            Day <?= (int)$day['day_number'] ?>

            <?= $day['is_flexible']

                ? '— Includes Flexible Suggestions'

                : '' ?>

        </div>


        <div class="day-content">


            <?php if ($day['is_flexible']): ?>

                <p class="note">

                    This day includes flexible or
                    unpriced activities.

                    Confirm availability and costs
                    before travelling.

                </p>

            <?php endif; ?>


            <!-- MORNING -->

            <div class="activity morning">

                <strong>🌅 Morning</strong>

                <p>

                    <?= escapeHtml(
                        $day['morning']
                    ) ?>

                </p>

            </div>


            <!-- AFTERNOON -->

            <div class="activity afternoon">

                <strong>☀️ Afternoon</strong>

                <p>

                    <?= escapeHtml(
                        $day['afternoon']
                    ) ?>

                </p>

            </div>


            <!-- EVENING -->

            <div class="activity evening">

                <strong>🌇 Evening</strong>

                <p>

                    <?= escapeHtml(
                        $day['evening']
                    ) ?>

                </p>

            </div>


            <!-- DAILY EXPENSES -->

            <h3>
                💰 Saved Estimated Expenses
            </h3>

            <?php

            $dailyTotal = 0;

            $dailyCount = 0;

            ?>


            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>
                                Expense Category
                            </th>

                            <th>
                                Saved Estimate
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach (

                            $expenseFields
                            as $field => $label

                        ): ?>

                            <?php

                            $value = $day[$field];

                            if ($value !== null) {

                                $dailyTotal +=
                                    amountToPaise($value);

                                $dailyCount++;
                            }

                            ?>

                            <tr>

                                <td>

                                    <?= escapeHtml(
                                        $label
                                    ) ?>

                                </td>


                                <td>

                                    <?= $value === null

                                        ? 'Not entered'

                                        : money(
                                            amountToPaise(
                                                $value
                                            )
                                        ) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <tr class="total-row">

                            <td>
                                Daily Total
                            </td>

                            <td>

                                <?= $dailyCount === 0

                                    ? 'Not entered'

                                    : money($dailyTotal) ?>

                            </td>

                        </tr>


                        <?php if (

                            $dailyCount > 0 &&

                            (int)$selected[
                                'number_of_travellers'
                            ] > 0

                        ): ?>

                            <tr>

                                <td>

                                    Approximate Amount
                                    Per Person

                                </td>

                                <td>

                                    <?= money(

                                        intdiv(

                                            $dailyTotal,

                                            (int)$selected[
                                                'number_of_travellers'
                                            ]
                                        )

                                    ) ?>

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </section>

<?php endforeach; ?>


<!-- =========================================
     CATEGORY EXPENSE BREAKDOWN
========================================= -->

<section class="card">

    <h2>
        📊 Saved Expense Breakdown
    </h2>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>Expense Category</th>

                    <th>Total Saved Estimate</th>

                </tr>

            </thead>


            <tbody>

                <?php foreach (

                    $expenseFields as $field => $label

                ): ?>

                    <tr>

                        <td>

                            <?= escapeHtml($label) ?>

                        </td>


                        <td>

                            <?= $categoryCounts[$field] === 0

                                ? 'Not entered'

                                : money(
                                    $categoryTotals[$field]
                                ) ?>

                        </td>

                    </tr>

                <?php endforeach; ?>


                <tr class="total-row">

                    <td>
                        Total Estimated Expenses
                    </td>

                    <td>

                        <?= $enteredCount === 0

                            ? 'Not entered'

                            : money($totalEstimate) ?>

                    </td>

                </tr>

            </tbody>

        </table>

    </div>

</section>


<!-- =========================================
     FINAL BUDGET SUMMARY
========================================= -->

<section class="card">

    <h2>
        💳 Estimated Trip Budget Summary
    </h2>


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


    <p>

        Budget Utilization:

        <strong>

            <?= $utilization === null

                ? 'Not available'

                : number_format(
                    $utilization,
                    2
                ) . '%' ?>

        </strong>

    </p>


    <div

        class="progress-track"

        role="progressbar"

        aria-label="Budget utilization"

        aria-valuemin="0"

        aria-valuemax="100"

        aria-valuenow="<?=

            max(
                0,
                min(100, $utilization ?? 0)
            )

        ?>"

    >

        <div

            class="progress-fill <?=

                $balance < 0

                    ? 'danger'

                    : ''

            ?>"

            style="width: <?=

                max(
                    0,
                    min(100, $utilization ?? 0)
                )

            ?>%;"

        ></div>

    </div>


    <?php if ($balance < 0): ?>

        <p class="warning">

            ⚠️ Your estimated expenses exceed
            your planned travel budget.

            You can adjust them using the
            Edit Saved Expenses option.

        </p>

    <?php elseif ($enteredCount > 0): ?>

        <p class="info">

            Your entered estimates are within
            the planned budget.

            Confirm that all expected expenses
            have been included.

        </p>

    <?php else: ?>

        <p class="note">

            No expense estimates have been entered.

            The full budget remains unallocated.

        </p>

    <?php endif; ?>


    <p class="note">

        These are saved planning estimates,
        not actual expenses or verified prices.

        Blank estimates are excluded from totals.

        Per-person amounts are approximate.

        Unallocated budget is not guaranteed savings.

    </p>


    <div class="actions">

        <a

            href="edit_itinerary_expenses.php?id=<?=

                (int)$selected['id']

            ?>"

            class="button"

        >

            Edit Expenses

        </a>


        <a

            href="saved_itineraries.php"

            class="button gray-button"

        >

            Back to Saved Itineraries

        </a>

    </div>

</section>


<?php endif; ?>

</main>


<footer>

    &copy; <?= date('Y') ?>

    Bharat Explorer | Explore Incredible India

</footer>

</body>

</html>