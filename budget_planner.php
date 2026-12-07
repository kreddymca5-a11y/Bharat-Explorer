<?php

declare(strict_types=1);

require_once __DIR__ . '/php/session_security.php';
startBharatSession();

/* =========================================
   BHARAT EXPLORER - SMART BUDGET PLANNER
========================================= */

// Check user authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/budget_engine.php';

/* =========================================
   HELPER FUNCTIONS
========================================= */

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function formatMoney(int $paise): string
{
    return '₹' . number_format($paise / 100, 2);
}

/* =========================================
   CSRF PROTECTION
========================================= */

if (empty($_SESSION['budget_csrf'])) {
    $_SESSION['budget_csrf'] = bin2hex(
        random_bytes(32)
    );
}

/* =========================================
   DEFAULT VALUES
========================================= */

$destinationId = 0;
$days = 3;
$travellers = 1;
$budgetInput = '10000';

$result = null;
$selectedDestination = '';
$error = '';

/* =========================================
   LOAD DESTINATIONS
========================================= */

try {

    $stmt = $conn->query(
        'SELECT id, name, state
         FROM destinations
         ORDER BY name ASC'
    );

    $destinations = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {

    error_log('Budget planner: destination query failed.');

    http_response_code(500);

    exit('Unable to load destinations.');
}

/* =========================================
   PROCESS BUDGET FORM
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // Validate CSRF token
        if (
            !isset($_POST['csrf_token']) ||
            !is_string($_POST['csrf_token']) ||
            !hash_equals(
                $_SESSION['budget_csrf'],
                $_POST['csrf_token']
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid request. Please refresh the page.'
            );
        }

        // Validate destination
        $destinationId = filter_var(
            $_POST['destination_id'] ?? '',
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1
                ]
            ]
        );

        if ($destinationId === false) {

            $destinationId = 0;

            throw new InvalidArgumentException(
                'Please select a valid destination.'
            );
        }

        // Validate travel duration
        $days = filter_var(
            $_POST['days'] ?? '',
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 15
                ]
            ]
        );

        if ($days === false) {

            $days = 3;

            throw new InvalidArgumentException(
                'Travel duration must be between 1 and 15 days.'
            );
        }

        // Validate travellers
        $travellers = filter_var(
            $_POST['travellers'] ?? '',
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 100
                ]
            ]
        );

        if ($travellers === false) {

            $travellers = 1;

            throw new InvalidArgumentException(
                'Travellers must be between 1 and 100.'
            );
        }

        // Validate total budget
        $budgetInput = $_POST['budget'] ?? '';

        if (
            !is_string($budgetInput) ||
            !preg_match(
                '/^\d{1,8}(?:\.\d{1,2})?$/D',
                $budgetInput
            )
        ) {

            $budgetInput = '10000';

            throw new InvalidArgumentException(
                'Enter a valid budget amount.'
            );
        }

        // Convert rupees to paise accurately
        $parts = explode('.', $budgetInput, 2);

        $rupees = (int) $parts[0];

        $decimalPaise = (int) str_pad(
            $parts[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        $budgetPaise = ($rupees * 100) + $decimalPaise;

        if (
            $budgetPaise < 50000 ||
            $budgetPaise > 1000000000
        ) {
            throw new InvalidArgumentException(
                'Budget must be between ₹500 and ₹1,00,00,000.'
            );
        }

        /* =====================================
           VERIFY SELECTED DESTINATION
        ===================================== */

        $stmt = $conn->prepare(
            'SELECT id, name, state
             FROM destinations
             WHERE id = :id
             LIMIT 1'
        );

        $stmt->execute([
            ':id' => $destinationId
        ]);

        $destination = $stmt->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$destination) {

            throw new InvalidArgumentException(
                'Selected destination does not exist.'
            );
        }

        $selectedDestination =
            $destination['name'] .
            ', ' .
            $destination['state'];

        /* =====================================
           REUSE EXISTING SMART BUDGET ENGINE
        ===================================== */

        $allocation = allocateSmartBudget(
            $budgetPaise
        );

        $dailyDistributions = [];

        foreach ($allocation as $category => $amount) {

            $dailyDistributions[$category] =
                distributeBudgetPaise(
                    $amount,
                    $days
                );
        }

        /* =====================================
           GENERATE DAILY BUDGET BREAKDOWN
        ===================================== */

        $dailyBudget = [];

        $totalAllocated = 0;

        for ($day = 1; $day <= $days; $day++) {

            $hotel =
                $dailyDistributions['hotel'][$day];

            $food =
                $dailyDistributions['food'][$day];

            $transport =
                $dailyDistributions['transport'][$day];

            $sightseeing =
                $dailyDistributions['sightseeing'][$day];

            $other =
                $dailyDistributions['other'][$day];

            $dailyTotal =
                $hotel +
                $food +
                $transport +
                $sightseeing +
                $other;

            $totalAllocated += $dailyTotal;

            $dailyBudget[] = [

                'day' => $day,

                'hotel' => $hotel,

                'food' => $food,

                'transport' => $transport,

                'sightseeing' => $sightseeing,

                'other' => $other,

                'total' => $dailyTotal,

                'per_person' => intdiv(
                    $dailyTotal,
                    $travellers
                )
            ];
        }

        $result = [

            'budget' => $budgetPaise,

            'allocation' => $allocation,

            'daily_budget' => $dailyBudget,

            'total_allocated' => $totalAllocated,

            'remaining' =>
                $budgetPaise - $totalAllocated,

            'average_daily' => intdiv(
                $budgetPaise,
                $days
            ),

            'per_person' => intdiv(
                $budgetPaise,
                $travellers
            )
        ];

    } catch (InvalidArgumentException $e) {

        $error = $e->getMessage();

    } catch (PDOException $e) {

        error_log('Budget planner: database query failed.');

        $error =
            'Unable to calculate your budget. Please try again.';
    }
}

$categories = [

    'hotel' => [
        'label' => 'Accommodation',
        'icon' => '🏨',
        'color' => '#2563eb'
    ],

    'food' => [
        'label' => 'Food',
        'icon' => '🍽️',
        'color' => '#16a34a'
    ],

    'transport' => [
        'label' => 'Transport',
        'icon' => '🚗',
        'color' => '#f59e0b'
    ],

    'sightseeing' => [
        'label' => 'Sightseeing',
        'icon' => '🏞️',
        'color' => '#9333ea'
    ],

    'other' => [
        'label' => 'Other Expenses',
        'icon' => '💼',
        'color' => '#64748b'
    ]
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Smart Budget Planner - Bharat Explorer</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #263548;
        }

        header {
            background: linear-gradient(
                135deg,
                #173b63,
                #1769aa
            );
            color: white;
            padding: 35px 20px;
            text-align: center;
        }

        header h1 {
            margin: 0 0 12px;
            font-size: 32px;
        }

        header p {
            margin: 0;
            line-height: 1.6;
        }

        .container {
            width: 94%;
            max-width: 1200px;
            margin: 25px auto;
        }

        .navigation {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .nav-button {
            display: inline-block;
            padding: 12px 18px;
            border-radius: 7px;
            background: #173b63;
            color: white;
            text-decoration: none;
        }

        .nav-button:hover {
            background: #1769aa;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px
                rgba(0, 0, 0, 0.08);
        }

        h2 {
            color: #173b63;
            margin-top: 0;
        }

        .form-grid {
            display: grid;
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 9px;
        }

        input,
        select {
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 16px;
            background: white;
        }

        input:focus,
        select:focus {
            outline: 2px solid #1769aa;
            outline-offset: 2px;
        }

        .help-text {
            color: #64748b;
            font-size: 13px;
            margin-top: 7px;
            line-height: 1.5;
        }

        .calculate-button {
            width: 100%;
            margin-top: 25px;
            padding: 15px;
            border: none;
            border-radius: 8px;
            background: #1769aa;
            color: white;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
        }

        .calculate-button:hover {
            background: #173b63;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .information {
            background: #eff6ff;
            border-left: 4px solid #1769aa;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .summary-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(190px, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            text-align: center;
            box-shadow: 0 4px 15px
                rgba(0, 0, 0, 0.08);
            border-top: 4px solid #1769aa;
        }

        .summary-card h3 {
            font-size: 15px;
            color: #64748b;
            margin: 0 0 12px;
        }

        .summary-card strong {
            color: #173b63;
            font-size: 25px;
            overflow-wrap: anywhere;
        }

        .category-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
        }

        .category-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
        }

        .category-icon {
            font-size: 30px;
        }

        .category-card h3 {
            font-size: 15px;
            margin: 12px 0;
        }

        .category-amount {
            font-size: 21px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .progress-track {
            height: 12px;
            background: #e2e8f0;
            border-radius: 20px;
            overflow: hidden;
            margin-top: 15px;
        }

        .progress-fill {
            height: 100%;
            border-radius: 20px;
        }

        .percentage {
            font-size: 14px;
            color: #64748b;
            margin-top: 10px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }

        th,
        td {
            padding: 14px 12px;
            border-bottom: 1px solid #e2e8f0;
            text-align: right;
            white-space: nowrap;
        }

        th:first-child,
        td:first-child {
            text-align: left;
        }

        th {
            background: #173b63;
            color: white;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        tfoot {
            background: #eaf2fa;
            font-weight: bold;
        }

        .daily-total {
            color: #1769aa;
            font-weight: bold;
        }

        .success-message {
            background: #dcfce7;
            color: #166534;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            line-height: 1.6;
        }

        .tips {
            padding-left: 22px;
            line-height: 2;
        }

        .print-button {
            background: #173b63;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 15px;
        }

        footer {
            background: #173b63;
            color: white;
            padding: 20px;
            text-align: center;
            margin-top: 35px;
        }

        @media (max-width: 650px) {

            .form-grid {
                grid-template-columns: 1fr;
            }

            header h1 {
                font-size: 25px;
            }

            .card {
                padding: 18px;
            }

            .summary-card strong {
                font-size: 22px;
            }
        }

        @media print {

            body {
                background: white;
            }

            .navigation,
            .planner-form,
            .print-button,
            footer {
                display: none;
            }

            .container {
                width: 100%;
            }

            .card,
            .summary-card {
                box-shadow: none;
                border: 1px solid #ddd;
            }

            table {
                min-width: 0;
                font-size: 10px;
            }

            th,
            td {
                padding: 6px;
                white-space: normal;
            }

            .table-wrapper {
                overflow: visible;
            }
        }

    </style>

</head>

<body>

<header>

    <h1>💰 Smart Budget Planner</h1>

    <p>
        Plan your travel expenses and manage your
        budget intelligently with Bharat Explorer.
    </p>

</header>

<main class="container">

    <nav class="navigation"
         aria-label="Budget planner navigation">

        <a href="dashboard.php"
           class="nav-button">

            ← Back to Dashboard

        </a>

        <a href="itinerary.php"
           class="nav-button">

            🗓️ Intelligent Itinerary Generator

        </a>

    </nav>

    <?php if ($error !== ''): ?>

        <div class="error" role="alert">

            <?= escapeHtml($error) ?>

        </div>

    <?php endif; ?>

    <!-- =====================================
         BUDGET PLANNING FORM
    ====================================== -->

    <section class="card planner-form">

        <h2>Plan Your Travel Budget</h2>

        <div class="information">

            Enter your destination, travel duration,
            number of travellers and total group budget.

            The planner automatically distributes your
            budget across major travel expense categories.

        </div>

        <form method="POST"
              action="budget_planner.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escapeHtml(
                       $_SESSION['budget_csrf']
                   ) ?>">

            <div class="form-grid">

                <div class="form-group">

                    <label for="destination_id">

                        📍 Select Destination

                    </label>

                    <select name="destination_id"
                            id="destination_id"
                            required>

                        <option value="">

                            Choose a destination

                        </option>

                        <?php foreach (
                            $destinations as $destination
                        ): ?>

                            <option
                                value="<?= (int)
                                    $destination['id'] ?>"
                                <?= $destinationId ===
                                    (int) $destination['id']
                                    ? 'selected' : '' ?>>

                                <?= escapeHtml(
                                    $destination['name']
                                ) ?>

                                -

                                <?= escapeHtml(
                                    $destination['state']
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="days">

                        📅 Number of Days

                    </label>

                    <input type="number"
                           id="days"
                           name="days"
                           min="1"
                           max="15"
                           value="<?= (int) $days ?>"
                           required>

                    <div class="help-text">

                        Minimum 1 day, maximum 15 days.

                    </div>

                </div>

                <div class="form-group">

                    <label for="travellers">

                        👥 Number of Travellers

                    </label>

                    <input type="number"
                           id="travellers"
                           name="travellers"
                           min="1"
                           max="100"
                           value="<?= (int) $travellers ?>"
                           required>

                </div>

                <div class="form-group">

                    <label for="budget">

                        💵 Total Group Budget (₹)

                    </label>

                    <input type="number"
                           id="budget"
                           name="budget"
                           min="500"
                           max="10000000"
                           step="0.01"
                           value="<?= escapeHtml(
                               $budgetInput
                           ) ?>"
                           required>

                    <div class="help-text">

                        Enter the combined budget for
                        all travellers.

                    </div>

                </div>

            </div>

            <button type="submit"
                    class="calculate-button">

                💰 Calculate Smart Budget

            </button>

        </form>

    </section>

    <?php if ($result !== null): ?>

        <!-- =================================
             BUDGET SUMMARY
        ================================== -->

        <section class="card">

            <h2>📍 <?= escapeHtml(
                $selectedDestination
            ) ?></h2>

            <p>

                <?= $days ?> travel day(s) |

                <?= $travellers ?> traveller(s)

            </p>

            <div class="information">

                These amounts are suggested spending
                limits, not verified destination prices.

                Actual expenses may vary depending on
                hotels, transport, activities and season.

            </div>

        </section>

        <section class="summary-grid">

            <div class="summary-card">

                <h3>Total Budget</h3>

                <strong>

                    <?= formatMoney(
                        $result['budget']
                    ) ?>

                </strong>

            </div>

            <div class="summary-card">

                <h3>Average Daily Budget</h3>

                <strong>

                    <?= formatMoney(
                        $result['average_daily']
                    ) ?>

                </strong>

            </div>

            <div class="summary-card">

                <h3>Budget Per Traveller</h3>

                <strong>

                    <?= formatMoney(
                        $result['per_person']
                    ) ?>

                </strong>

            </div>

            <div class="summary-card">

                <h3>Unallocated Budget</h3>

                <strong>

                    <?= formatMoney(
                        $result['remaining']
                    ) ?>

                </strong>

            </div>

        </section>

        <!-- =================================
             CATEGORY ALLOCATION
        ================================== -->

        <section class="card">

            <h2>📊 Budget Category Allocation</h2>

            <div class="category-grid">

                <?php foreach (
                    $categories as $key => $category
                ): ?>

                    <?php

                    $amount =
                        $result['allocation'][$key];

                    $percentage = round(
                        ($amount / $result['budget']) * 100,
                        2
                    );

                    ?>

                    <div class="category-card">

                        <div class="category-icon">

                            <?= escapeHtml(
                                $category['icon']
                            ) ?>

                        </div>

                        <h3>

                            <?= escapeHtml(
                                $category['label']
                            ) ?>

                        </h3>

                        <div class="category-amount"
                             style="color: <?= escapeHtml(
                                 $category['color']
                             ) ?>;">

                            <?= formatMoney($amount) ?>

                        </div>

                        <div class="progress-track"
                             role="progressbar"
                             aria-label="<?= escapeHtml(
                                 $category['label']
                             ) ?>"
                             aria-valuemin="0"
                             aria-valuemax="100"
                             aria-valuenow="<?= $percentage ?>">

                            <div class="progress-fill"
                                 style="
                                    width: <?= $percentage ?>%;
                                    background: <?= escapeHtml(
                                        $category['color']
                                    ) ?>;
                                 ">

                            </div>

                        </div>

                        <div class="percentage">

                            <?= $percentage ?>% of budget

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- =================================
             DAILY BUDGET TABLE
        ================================== -->

        <section class="card">

            <h2>📅 Daily Budget Breakdown</h2>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>Day</th>

                            <th>Hotel</th>

                            <th>Food</th>

                            <th>Transport</th>

                            <th>Sightseeing</th>

                            <th>Other</th>

                            <th>Daily Total</th>

                            <th>Per Person</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach (
                            $result['daily_budget'] as $daily
                        ): ?>

                            <tr>

                                <td>

                                    Day <?= $daily['day'] ?>

                                </td>

                                <td>

                                    <?= formatMoney(
                                        $daily['hotel']
                                    ) ?>

                                </td>

                                <td>

                                    <?= formatMoney(
                                        $daily['food']
                                    ) ?>

                                </td>

                                <td>

                                    <?= formatMoney(
                                        $daily['transport']
                                    ) ?>

                                </td>

                                <td>

                                    <?= formatMoney(
                                        $daily['sightseeing']
                                    ) ?>

                                </td>

                                <td>

                                    <?= formatMoney(
                                        $daily['other']
                                    ) ?>

                                </td>

                                <td class="daily-total">

                                    <?= formatMoney(
                                        $daily['total']
                                    ) ?>

                                </td>

                                <td>

                                    <?= formatMoney(
                                        $daily['per_person']
                                    ) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                    <tfoot>

                        <tr>

                            <td>Total</td>

                            <td>

                                <?= formatMoney(
                                    $result['allocation']['hotel']
                                ) ?>

                            </td>

                            <td>

                                <?= formatMoney(
                                    $result['allocation']['food']
                                ) ?>

                            </td>

                            <td>

                                <?= formatMoney(
                                    $result['allocation']['transport']
                                ) ?>

                            </td>

                            <td>

                                <?= formatMoney(
                                    $result['allocation']['sightseeing']
                                ) ?>

                            </td>

                            <td>

                                <?= formatMoney(
                                    $result['allocation']['other']
                                ) ?>

                            </td>

                            <td>

                                <?= formatMoney(
                                    $result['total_allocated']
                                ) ?>

                            </td>

                            <td>

                                <?= formatMoney(
                                    $result['per_person']
                                ) ?>

                            </td>

                        </tr>

                    </tfoot>

                </table>

            </div>

            <p class="help-text">

                Daily allocations preserve the complete
                group budget. Average and per-person
                amounts are rounded down to whole paise.

            </p>

            <div class="success-message">

                ✓ Your budget has been successfully
                allocated across all travel days.

                This does not guarantee that the actual
                trip expenses will remain within budget.

            </div>

        </section>

        <!-- =================================
             SMART BUDGET TIPS
        ================================== -->

        <section class="card">

            <h2>💡 Smart Budget Tips</h2>

            <ul class="tips">

                <li>
                    Compare hotel prices before booking.
                </li>

                <li>
                    Use public transport when practical.
                </li>

                <li>
                    Explore free and low-cost attractions.
                </li>

                <li>
                    Avoid unnecessary travel expenses.
                </li>

                <li>
                    Keep an emergency reserve before
                    committing your full budget.
                </li>

                <li>
                    Use the Intelligent Itinerary Generator
                    for activity-specific expense estimates.
                </li>

            </ul>

            <button type="button"
                    id="print-budget"
                    class="print-button">

                🖨️ Print Budget Plan

            </button>

        </section>

    <?php endif; ?>

</main>

<footer>

    &copy; <?= date('Y') ?> Bharat Explorer.
    All Rights Reserved.

</footer>

<script>

    const printButton =
        document.getElementById('print-budget');

    if (printButton) {

        printButton.addEventListener(
            'click',
            function () {

                window.print();

            }
        );
    }

</script>

</body>

</html>
