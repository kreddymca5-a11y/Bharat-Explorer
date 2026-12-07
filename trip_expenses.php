<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Check user login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/php/db_connection.php';

$user_id = (int) $_SESSION["user_id"];

// Generate a valid CSRF token when necessary
if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"])
) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Escape HTML output
function escapeHtml($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Expense categories
$categories = [
    'transport'   => 'Transportation',
    'hotel'       => 'Accommodation',
    'food'        => 'Food',
    'sightseeing' => 'Sightseeing',
    'shopping'    => 'Shopping',
    'other'       => 'Other Expenses'
];

// Notification message
$message = $_SESSION["expense_message"] ?? "";
unset($_SESSION["expense_message"]);

// Initialize variables
$trips = [];
$expenses = [];
$selected_trip = null;
$is_cancelled = false;

$total_expenses = 0.0;
$budget = 0.0;
$remaining_budget = 0.0;
$usage = 0.0;

$category_totals = array_fill_keys(array_keys($categories), 0.0);

try {
    // Fetch only trips belonging to the logged-in user
    $sql = "SELECT
                t.id,
                t.trip_name,
                t.estimated_budget,
                t.status,
                d.name AS destination_name
            FROM trip_plans t
            INNER JOIN destinations d
                ON t.destination_id = d.id
            WHERE t.user_id = :user_id
            ORDER BY t.id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':user_id' => $user_id]);

    $trips = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Select the newest trip only when no trip ID was supplied.
    $trip_id = filter_input(
        INPUT_GET,
        'trip_id',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($trip_id === null && !empty($trips)) {
        $trip_id = (int) $trips[0]['id'];
    }

    // Verify ownership before loading any expense information
    if (is_int($trip_id)) {
        foreach ($trips as $trip) {
            if ((int) $trip['id'] === $trip_id) {
                $selected_trip = $trip;
                break;
            }
        }
    }

    if ($selected_trip !== null) {
        $is_cancelled = $selected_trip['status'] === 'cancelled';
        $budget = (float) $selected_trip['estimated_budget'];

        // Fetch expenses only for an owned trip
        $sql = "SELECT
                    e.id,
                    e.category,
                    e.description,
                    e.amount,
                    e.expense_date
                FROM trip_expenses e
                INNER JOIN trip_plans t
                    ON e.trip_id = t.id
                WHERE e.trip_id = :trip_id
                  AND t.user_id = :user_id
                ORDER BY e.expense_date DESC, e.id DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':trip_id' => $trip_id,
            ':user_id' => $user_id
        ]);

        $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($expenses as $expense) {
            $amount = (float) $expense['amount'];
            $total_expenses += $amount;

            $category = $expense['category'];

            if (isset($category_totals[$category])) {
                $category_totals[$category] += $amount;
            }
        }

        $remaining_budget = $budget - $total_expenses;

        if ($budget > 0) {
            $usage = ($total_expenses / $budget) * 100;
        }
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Unable to load trip expenses.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Trip Expense Tracker - Bharat Explorer</title>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #333;
        }

        header, footer {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 25px 20px;
        }

        header h1 { margin: 0; }

        .container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 20px;
        }

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 25px;
        }

        .button {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 12px 22px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
        }

        .button:hover { background: #12558b; }

        .panel, .summary-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .panel { margin-bottom: 25px; }

        h2, h3 { color: #173b63; }

        label {
            display: block;
            margin-bottom: 8px;
            color: #173b63;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 16px;
            margin-bottom: 18px;
        }

        textarea { resize: vertical; }

        .summary-grid, .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .summary-grid { margin-bottom: 25px; }
        .summary-card { text-align: center; }
        .summary-card h3 { font-size: 17px; }
        .summary-card h2 { font-size: 28px; overflow-wrap: anywhere; }

        .blue { color: #1769aa; }
        .red { color: #dc3545; }
        .green { color: #198754; }

        .progress {
            background: #e5e7eb;
            height: 24px;
            border-radius: 20px;
            overflow: hidden;
        }

        .progress-bar {
            background: #1769aa;
            height: 100%;
            transition: width 0.4s;
        }

        .over-budget { background: #dc3545; }

        .chart-container {
            max-width: 400px;
            margin: 20px auto;
        }

        .table-wrapper { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        th, td {
            padding: 14px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th { background: #173b63; color: white; }
        tr:hover { background: #f5f8fc; }

        .delete-button {
            background: #dc3545;
            color: white;
            border: none;
            padding: 9px 15px;
            border-radius: 6px;
            cursor: pointer;
        }

        .delete-button:hover { background: #b52a37; }

        .message {
            padding: 15px;
            background: #e7f0ff;
            color: #173b63;
            border-radius: 6px;
            text-align: center;
            margin-bottom: 25px;
        }

        .warning {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 6px;
        }

        .empty { text-align: center; padding: 35px; }
        .empty-icon { font-size: 50px; }
    </style>
</head>
<body>

<header>
    <h1>💰 Trip Expense Tracker</h1>
    <p>Manage your travel expenses and stay within your budget</p>
</header>

<div class="container">

    <div class="navigation">
        <a href="dashboard.php" class="button">Back to Dashboard</a>
        <a href="my_trips.php" class="button">My Trips</a>
        <a href="trip_planner.php" class="button">+ Plan New Trip</a>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= escapeHtml($message) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($trips)): ?>

        <div class="panel empty">
            <div class="empty-icon">🧳</div>
            <h2>No Trip Plans Available</h2>
            <p>Create a trip plan before adding expenses.</p>
            <a href="trip_planner.php" class="button">Create Trip Plan</a>
        </div>

    <?php else: ?>

        <div class="panel">
            <h2>Select Your Trip</h2>

            <form method="GET" action="trip_expenses.php">
                <label for="trip_id">Choose Trip</label>

                <select name="trip_id" id="trip_id"
                        onchange="this.form.submit()" required>
                    <option value="">-- Select Trip --</option>

                    <?php foreach ($trips as $trip): ?>
                        <option
                            value="<?= (int) $trip['id'] ?>"
                            <?= (
                                $selected_trip !== null &&
                                (int) $selected_trip['id'] === (int) $trip['id']
                            ) ? 'selected' : '' ?>
                        >
                            <?= escapeHtml($trip['trip_name']) ?>
                            - <?= escapeHtml($trip['destination_name']) ?>
                            (<?= escapeHtml($trip['status']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="button">View Expenses</button>
            </form>
        </div>

        <?php if ($selected_trip !== null): ?>

            <h2><?= escapeHtml($selected_trip['trip_name']) ?></h2>

            <?php if ($is_cancelled): ?>
                <p class="warning">
                    This trip has been cancelled. Its expenses are read-only.
                    You can view existing records, but you cannot add or
                    delete expenses.
                </p>
            <?php endif; ?>

            <!-- Budget Summary -->
            <div class="summary-grid">
                <div class="summary-card">
                    <h3>💵 Estimated Budget</h3>
                    <h2 class="blue">₹<?= number_format($budget, 2) ?></h2>
                </div>

                <div class="summary-card">
                    <h3>💳 Total Expenses</h3>
                    <h2 class="red">
                        ₹<?= number_format($total_expenses, 2) ?>
                    </h2>
                </div>

                <div class="summary-card">
                    <h3>💰 Remaining Budget</h3>
                    <h2 class="<?= $remaining_budget < 0 ? 'red' : 'green' ?>">
                        ₹<?= number_format($remaining_budget, 2) ?>
                    </h2>
                </div>
            </div>

            <!-- Budget Usage -->
            <div class="panel">
                <h3>Budget Usage</h3>

                <?php if ($budget > 0): ?>
                    <p><?= number_format($usage, 2) ?>% of your budget used</p>

                    <div class="progress">
                        <div
                            class="progress-bar <?= $usage > 100 ? 'over-budget' : '' ?>"
                            style="width: <?= min(100, max(0, $usage)) ?>%"
                        ></div>
                    </div>
                <?php else: ?>
                    <p>No positive budget has been set.</p>
                <?php endif; ?>

                <?php if ($remaining_budget < 0): ?>
                    <p class="warning">
                        Your expenses have exceeded your estimated budget!
                    </p>
                <?php endif; ?>
            </div>

            <!-- Add Expense: available only for non-cancelled trips -->
            <?php if (!$is_cancelled): ?>
                <div class="panel">
                    <h2>➕ Add New Expense</h2>

                    <form action="add_expense.php" method="POST">
                        <input type="hidden" name="trip_id"
                               value="<?= (int) $selected_trip['id'] ?>">

                        <input type="hidden" name="csrf_token"
                               value="<?= escapeHtml($_SESSION['csrf_token']) ?>">

                        <div class="form-grid">
                            <div>
                                <label for="category">Expense Category</label>
                                <select name="category" id="category" required>
                                    <option value="">-- Select Category --</option>

                                    <?php foreach ($categories as $key => $label): ?>
                                        <option value="<?= escapeHtml($key) ?>">
                                            <?= escapeHtml($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label for="amount">Amount (₹)</label>
                                <input type="number" name="amount" id="amount"
                                       min="0.01" max="99999999.99" step="0.01"
                                       placeholder="Enter amount" required>
                            </div>
                        </div>

                        <label for="expense_date">Expense Date</label>
                        <input type="date" name="expense_date" id="expense_date"
                               value="<?= date('Y-m-d') ?>" required>

                        <label for="description">Description</label>
                        <textarea name="description" id="description"
                                  rows="3" maxlength="255"
                                  placeholder="Example: Bus tickets to Goa"></textarea>

                        <button type="submit" class="button">Add Expense</button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Expense Chart -->
            <div class="panel">
                <h2>📊 Expense Breakdown</h2>

                <?php if ($total_expenses > 0): ?>
                    <div class="chart-container">
                        <canvas id="expenseChart"></canvas>
                    </div>
                <?php else: ?>
                    <p>No expense data available yet.</p>
                <?php endif; ?>
            </div>

            <!-- Expense History -->
            <div class="panel">
                <h2>📋 Expense History</h2>
                <p>Total Records: <?= count($expenses) ?></p>

                <?php if (empty($expenses)): ?>

                    <div class="empty">
                        <div class="empty-icon">💳</div>
                        <h3>No Expenses Recorded</h3>

                        <?php if (!$is_cancelled): ?>
                            <p>Add your first expense to start tracking your travel budget.</p>
                        <?php endif; ?>
                    </div>

                <?php else: ?>

                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Amount</th>

                                    <?php if (!$is_cancelled): ?>
                                        <th>Action</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($expenses as $expense): ?>
                                    <tr>
                                        <td>
                                            <?= escapeHtml(
                                                date(
                                                    'd-m-Y',
                                                    strtotime($expense['expense_date'])
                                                )
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= escapeHtml(
                                                $categories[$expense['category']]
                                                ?? $expense['category']
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= escapeHtml($expense['description']) ?>
                                        </td>

                                        <td>
                                            ₹<?= number_format(
                                                (float) $expense['amount'],
                                                2
                                            ) ?>
                                        </td>

                                        <?php if (!$is_cancelled): ?>
                                            <td>
                                                <form
                                                    action="delete_expense.php"
                                                    method="POST"
                                                    onsubmit="return confirm('Delete this expense?');"
                                                >
                                                    <input
                                                        type="hidden"
                                                        name="expense_id"
                                                        value="<?= (int) $expense['id'] ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="trip_id"
                                                        value="<?= (int) $selected_trip['id'] ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= escapeHtml(
                                                            $_SESSION['csrf_token']
                                                        ) ?>"
                                                    >

                                                    <button type="submit"
                                                            class="delete-button">
                                                        Delete
                                                    </button>
                                                </form>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>
            </div>

        <?php else: ?>

            <div class="panel">
                <p>Please select a valid trip.</p>
            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

<footer>
    <p>&copy; <?= date("Y") ?> Bharat Explorer | Explore Incredible India</p>
</footer>

<script>
    const chartElement = document.getElementById('expenseChart');

    if (chartElement && typeof Chart !== 'undefined') {
        new Chart(chartElement, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_values($categories)) ?>,
                datasets: [{
                    data: <?= json_encode(array_values($category_totals)) ?>,
                    backgroundColor: [
                        '#1769aa',
                        '#198754',
                        '#ffc107',
                        '#6f42c1',
                        '#dc3545',
                        '#6c757d'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
</script>

</body>
</html>