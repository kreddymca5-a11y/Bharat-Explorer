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


/* =========================================
   ALLOW ONLY POST REQUESTS
========================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Location: itinerary.php');
    exit;
}

require_once __DIR__ . '/php/db_connection.php';

$userId = (int)$_SESSION['user_id'];

if ($userId < 1) {

    header('Location: login.php');
    exit;
}


/* =========================================
   ERROR HANDLING
========================================= */

function fail(
    string $message,
    int $status = 400
): void {

    http_response_code($status);

    echo htmlspecialchars(
        $message,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

    echo '<p><a href="itinerary.php">
          Back to Itinerary Generator
          </a></p>';

    exit;
}


/* =========================================
   CONVERT RUPEES TO PAISE
========================================= */

function toPaise($value): ?int
{
    if (!is_string($value)) {

        throw new InvalidArgumentException(
            'Invalid expense amount.'
        );
    }

    $value = trim($value);

    if ($value === '') {

        return null;
    }

    if (
        !preg_match(
            '/^\d{1,8}(?:\.\d{1,2})?$/D',
            $value
        )
    ) {

        throw new InvalidArgumentException(
            'Enter non-negative expenses with up to two decimal places.'
        );
    }

    $parts = explode('.', $value, 2);

    $paise = ((int)$parts[0] * 100)

        + (int)str_pad(
            $parts[1] ?? '',
            2,
            '0'
        );

    if ($paise > 1000000000) {

        throw new InvalidArgumentException(
            'An expense exceeds the allowed limit.'
        );
    }

    return $paise;
}


/* =========================================
   CONVERT PAISE TO DECIMAL
========================================= */

function toDecimal(?int $paise): ?string
{
    if ($paise === null) {

        return null;
    }

    return intdiv($paise, 100)

        . '.'

        . str_pad(
            (string)($paise % 100),
            2,
            '0',
            STR_PAD_LEFT
        );
}


/* =========================================
   ESCAPE HTML
========================================= */

function escapeHtml($value): string
{
    return htmlspecialchars(

        (string)($value ?? ''),

        ENT_QUOTES | ENT_SUBSTITUTE,

        'UTF-8'
    );
}


/* =========================================
   VALIDATE SECURITY TOKEN
========================================= */

$token = $_POST['csrf_token'] ?? null;

$expectedToken =
    $_SESSION['itinerary_csrf'] ?? null;

if (

    !is_string($token) ||

    !is_string($expectedToken) ||

    !hash_equals($expectedToken, $token)

) {

    fail(
        'Invalid request. Please generate a fresh itinerary.',
        403
    );
}


/* =========================================
   GET GENERATED ITINERARY FROM SESSION
========================================= */

$plan =
    $_SESSION['generated_itinerary'] ?? null;

if (

    !is_array($plan) ||

    !isset(

        $plan['destination_id'],

        $plan['days'],

        $plan['travellers'],

        $plan['budget_paise'],

        $plan['itinerary']
    )

) {

    fail(
        'No valid itinerary found. Please generate it again.'
    );
}


/* =========================================
   VALIDATE DESTINATION
========================================= */

if (

    !is_int($plan['destination_id']) ||

    $plan['destination_id'] < 1

) {

    fail('Invalid destination.');
}


/* =========================================
   VALIDATE TRAVEL DAYS
========================================= */

if (

    !is_int($plan['days']) ||

    $plan['days'] < 1 ||

    $plan['days'] > 15

) {

    fail('Invalid travel duration.');
}


/* =========================================
   VALIDATE NUMBER OF TRAVELLERS
========================================= */

if (

    !is_int($plan['travellers']) ||

    $plan['travellers'] < 1 ||

    $plan['travellers'] > 100

) {

    fail(
        'Number of travellers must be between 1 and 100.'
    );
}


/* =========================================
   VALIDATE TOTAL BUDGET
========================================= */

if (

    !is_int($plan['budget_paise']) ||

    $plan['budget_paise'] < 50000 ||

    $plan['budget_paise'] > 1000000000

) {

    fail('Invalid travel budget.');
}


/* =========================================
   VALIDATE ITINERARY DAYS
========================================= */

if (

    !is_array($plan['itinerary']) ||

    count($plan['itinerary']) !== $plan['days']

) {

    fail('Invalid itinerary day information.');
}


/* =========================================
   GET SUBMITTED EXPENSES
========================================= */

$expenses = $_POST['expenses'] ?? null;

if (

    !is_array($expenses) ||

    count($expenses) !== $plan['days']

) {

    fail('Daily expense information is incomplete.');
}

$fields = [

    'hotel',

    'food',

    'transport',

    'sightseeing',

    'other'
];

$validated = [];

$usedDays = [];

$totalPaise = 0;


/* =========================================
   VALIDATE DAILY EXPENSES AND ACTIVITIES
========================================= */

try {

    foreach ($plan['itinerary'] as $day) {

        if (

            !is_array($day) ||

            !isset(

                $day['day'],

                $day['morning'],

                $day['afternoon'],

                $day['evening'],

                $day['flexible']
            )

        ) {

            throw new InvalidArgumentException(
                'Invalid itinerary day.'
            );
        }

        $number = $day['day'];


        /* Validate day number */

        if (

            !is_int($number) ||

            $number < 1 ||

            $number > $plan['days'] ||

            isset($usedDays[$number])

        ) {

            throw new InvalidArgumentException(
                'Invalid or duplicate itinerary day.'
            );
        }

        $usedDays[$number] = true;


        /* Validate activity descriptions */

        foreach (
            ['morning', 'afternoon', 'evening']
            as $period
        ) {

            if (

                !is_string($day[$period]) ||

                trim($day[$period]) === ''

            ) {

                throw new InvalidArgumentException(
                    'Invalid activity for Day ' . $number
                );
            }
        }


        /* Validate flexible activity flag */

        if (!is_bool($day['flexible'])) {

            throw new InvalidArgumentException(
                'Invalid flexible activity information.'
            );
        }


        /* Get expenses for current day */

        $submitted = $expenses[$number] ?? null;

        if (

            !is_array($submitted) ||

            count($submitted) !== 5

        ) {

            throw new InvalidArgumentException(
                'Invalid expenses for Day ' . $number
            );
        }

        $amounts = [];


        /* Validate all expense categories */

        foreach ($fields as $field) {

            if (
                !array_key_exists(
                    $field,
                    $submitted
                )
            ) {

                throw new InvalidArgumentException(
                    'An expense field is missing.'
                );
            }

            $paise = toPaise(
                $submitted[$field]
            );

            $totalPaise += $paise ?? 0;

            $amounts[$field] =
                toDecimal($paise);
        }


        /* Store validated information */

        $validated[] = [

            'day' => $day,

            'amounts' => $amounts
        ];
    }

} catch (InvalidArgumentException $e) {

    fail($e->getMessage());
}


/* =========================================
   SAVE ITINERARY TO MYSQL
========================================= */

try {

    $conn->setAttribute(

        PDO::ATTR_ERRMODE,

        PDO::ERRMODE_EXCEPTION
    );

    $conn->beginTransaction();


    /* =====================================
       VERIFY ACTIVE DESTINATION
    ===================================== */

    $check = $conn->prepare(

        'SELECT id, name, state
         FROM destinations
         WHERE id = ?
           AND is_active = 1
         LIMIT 1
         FOR UPDATE'
    );

    $check->execute([

        $plan['destination_id']
    ]);

    $destination = $check->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$destination) {

        $conn->rollBack();

        fail(
            'The selected destination is no longer available.'
        );
    }


    /* =====================================
       INSERT MAIN ITINERARY
    ===================================== */

    $stmt = $conn->prepare(

        'INSERT INTO saved_itineraries
         (
             user_id,
             destination_id,
             travel_days,
             number_of_travellers,
             total_budget
         )
         VALUES (?, ?, ?, ?, ?)'
    );

    $stmt->execute([

        $userId,

        $plan['destination_id'],

        $plan['days'],

        $plan['travellers'],

        toDecimal($plan['budget_paise'])
    ]);

    $itineraryId =
        (int)$conn->lastInsertId();


    /* =====================================
       INSERT DAILY ITINERARY DETAILS
    ===================================== */

    $dayStmt = $conn->prepare(

        'INSERT INTO saved_itinerary_days
         (
             itinerary_id,
             day_number,
             morning,
             afternoon,
             evening,
             is_flexible,
             hotel_estimate,
             food_estimate,
             transport_estimate,
             sightseeing_estimate,
             other_estimate
         )
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );


    foreach ($validated as $entry) {

        $day = $entry['day'];

        $a = $entry['amounts'];

        $dayStmt->execute([

            $itineraryId,

            $day['day'],

            $day['morning'],

            $day['afternoon'],

            $day['evening'],

            $day['flexible'] ? 1 : 0,

            $a['hotel'],

            $a['food'],

            $a['transport'],

            $a['sightseeing'],

            $a['other']
        ]);
    }


    /* Save all database changes */

    $conn->commit();

} catch (Throwable $e) {

    if ($conn->inTransaction()) {

        $conn->rollBack();
    }

    error_log($e->getMessage());

    fail(
        'Unable to save the itinerary. Please try again.',
        500
    );
}


/* =========================================
   REMOVE USED SESSION DATA
========================================= */

unset(

    $_SESSION['generated_itinerary'],

    $_SESSION['itinerary_csrf']
);


/* =========================================
   CALCULATE FINAL BUDGET SUMMARY
========================================= */

$balance =

    $plan['budget_paise'] - $totalPaise;

$utilization = round(

    ($totalPaise / $plan['budget_paise']) * 100,

    2
);

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1"
>

<title>
    Itinerary Saved - Bharat Explorer
</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f2f5f9;
    color: #333;
}

header {
    background: #173b63;
    color: white;
    text-align: center;
    padding: 30px 20px;
}

header h1 {
    margin: 0 0 12px;
}

header p {
    margin-bottom: 0;
}

main {
    max-width: 850px;
    margin: 35px auto;
    padding: 20px;
}

.panel {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    margin-bottom: 25px;
}

h2,
h3 {
    color: #173b63;
}

.success {
    background: #d1e7dd;
    color: #0f5132;
    padding: 18px;
    border-radius: 8px;
    margin-bottom: 25px;
    line-height: 1.6;
}

.summary-grid {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 200px), 1fr));
    gap: 15px;
    margin: 25px 0;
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

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 25px;
}

.button {
    display: inline-block;
    background: #1769aa;
    color: white;
    padding: 13px 20px;
    border-radius: 7px;
    text-decoration: none;
    font-weight: bold;
    font-size: 15px;
}

.button:hover {
    background: #12558b;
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

.notice {
    background: #fff3cd;
    color: #664d03;
    padding: 15px;
    border-radius: 7px;
    line-height: 1.6;
    margin-top: 20px;
}

.warning {
    background: #f8d7da;
    color: #842029;
    padding: 15px;
    border-radius: 7px;
    line-height: 1.6;
    margin-top: 20px;
}

footer {
    background: #173b63;
    color: white;
    text-align: center;
    padding: 20px;
}

@media (max-width: 600px) {

    main {
        padding: 12px;
        margin: 15px auto;
    }

    .panel {
        padding: 20px;
    }

    .button {
        width: 100%;
        text-align: center;
    }

    header h1 {
        font-size: 25px;
    }
}

</style>

</head>

<body>

<header>

    <h1>
        🎉 Itinerary Saved Successfully!
    </h1>

    <p>
        Your personalized travel plan is ready.
    </p>

</header>

<main>

<section class="panel">

    <div class="success">

        Your intelligent itinerary and daily
        expense estimates have been successfully
        saved to your Bharat Explorer account.

    </div>


    <h2>
        📋 Saved Itinerary Summary
    </h2>

    <p>

        <strong>Itinerary ID:</strong>

        <?= $itineraryId ?>

    </p>


    <p>

        <strong>Destination:</strong>

        <?= escapeHtml($destination['name']) ?>

        -

        <?= escapeHtml($destination['state']) ?>

    </p>


    <div class="summary-grid">


        <!-- TRAVEL DAYS -->

        <div class="summary-card">

            <h3>📅 Travel Duration</h3>

            <strong>

                <?= $plan['days'] ?>

                <?= $plan['days'] === 1
                    ? 'Day'
                    : 'Days' ?>

            </strong>

        </div>


        <!-- TRAVELLERS -->

        <div class="summary-card">

            <h3>👥 Travellers</h3>

            <strong>

                <?= $plan['travellers'] ?>

            </strong>

        </div>


        <!-- TOTAL BUDGET -->

        <div class="summary-card">

            <h3>💰 Total Budget</h3>

            <strong>

                ₹<?= number_format(
                    $plan['budget_paise'] / 100,
                    2
                ) ?>

            </strong>

        </div>


        <!-- ENTERED ESTIMATES -->

        <div class="summary-card">

            <h3>📊 Total Estimated Expenses</h3>

            <strong>

                ₹<?= number_format(
                    $totalPaise / 100,
                    2
                ) ?>

            </strong>

        </div>


        <!-- REMAINING BUDGET -->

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

                ₹<?= number_format(
                    abs($balance) / 100,
                    2
                ) ?>

            </strong>

        </div>


        <!-- BUDGET UTILIZATION -->

        <div class="summary-card">

            <h3>📈 Budget Utilization</h3>

            <strong class="<?=

                $balance < 0

                    ? 'red-text'

                    : 'green-text'

            ?>">

                <?= number_format(
                    $utilization,
                    2
                ) ?>%

            </strong>

        </div>

    </div>


    <?php if ($balance < 0): ?>

        <div class="warning">

            ⚠️ Your saved expense estimates
            exceed your total travel budget.

            You can review and adjust your
            expenses from Saved Itineraries.

        </div>

    <?php endif; ?>


    <div class="notice">

        These amounts are planning estimates,
        not verified prices or actual expenses.

        Unallocated budget is not guaranteed
        savings. Additional travel costs may apply.

    </div>


    <div class="actions">

        <a

            href="saved_itineraries.php"

            class="button green-button"

        >

            📋 View Saved Itineraries

        </a>


        <a

            href="itinerary.php"

            class="button"

        >

            Generate Another Itinerary

        </a>


        <a

            href="dashboard.php"

            class="button gray-button"

        >

            Back to Dashboard

        </a>

    </div>

</section>

</main>

<footer>

    &copy; <?= date('Y') ?>

    Bharat Explorer | Explore Incredible India

</footer>

</body>

</html>