<?php
session_start();

/* =========================================
   USER AUTHENTICATION
========================================= */

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/php/db_connection.php';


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

function formatPaise(int $paise): string
{
    return number_format($paise / 100, 2);
}

function rupeesToPaise($value): ?int
{
    if (!is_string($value)) {
        return null;
    }

    $value = trim($value);

    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value)) {
        return null;
    }

    $parts = explode('.', $value, 2);

    $rupees = (int)$parts[0];

    $decimal = (int)str_pad(
        $parts[1] ?? '',
        2,
        '0'
    );

    return ($rupees * 100) + $decimal;
}


/* =========================================
   EXACT DAILY BUDGET ALLOCATION
========================================= */

function allocateDailyBudgets(
    int $totalPaise,
    int $days
): array {

    $base = intdiv($totalPaise, $days);

    $extra = $totalPaise % $days;

    $result = [];

    for ($i = 0; $i < $days; $i++) {

        $result[] = $base + ($i < $extra ? 1 : 0);

    }

    return $result;
}


/* =========================================
   CATEGORY BUDGET ALLOCATION
========================================= */

function allocateCategories(
    int $totalPaise,
    array $percentages
): array {

    $result = [];
    $remainders = [];

    $allocated = 0;

    foreach ($percentages as $key => $percentage) {

        $weighted = $totalPaise * $percentage;

        $result[$key] = intdiv($weighted, 100);

        $remainders[$key] = $weighted % 100;

        $allocated += $result[$key];

    }

    arsort($remainders, SORT_NUMERIC);

    $remaining = $totalPaise - $allocated;

    foreach (array_keys($remainders) as $key) {

        if ($remaining === 0) {
            break;
        }

        $result[$key]++;

        $remaining--;

    }

    return $result;
}


/* =========================================
   DESTINATION ACTIVITIES
========================================= */

$activities = [

    'Taj Mahal' => [

        [
            'Visit Taj Mahal',
            'Explore Agra Fort',
            'Enjoy Mehtab Bagh sunset'
        ],

        [
            'Visit Itmad-ud-Daulah',
            'Explore local markets',
            'Enjoy Mughlai cuisine'
        ],

        [
            'Visit Fatehpur Sikri',
            'Explore historical sites',
            'Relax at your hotel'
        ]

    ],


    'Mysore Palace' => [

        [
            'Visit Mysore Palace',
            'Explore Mysore Zoo',
            'Visit Devaraja Market'
        ],

        [
            'Visit Chamundi Hills',
            'Explore St. Philomena Church',
            'Visit Brindavan Gardens'
        ],

        [
            'Explore Jaganmohan Palace',
            'Shop for Mysore silk',
            'Enjoy Karnataka food'
        ]

    ],


    'Hampi' => [

        [
            'Visit Virupaksha Temple',
            'Explore Hampi Bazaar',
            'Watch sunset at Hemakuta Hill'
        ],

        [
            'Visit Vittala Temple',
            'See the Stone Chariot',
            'Visit Lotus Mahal'
        ],

        [
            'Explore Royal Enclosure',
            'Visit Elephant Stables',
            'Relax near Tungabhadra River'
        ]

    ],


    'Goa Beaches' => [

        [
            'Visit Calangute Beach',
            'Explore Baga Beach',
            'Enjoy beachside dining'
        ],

        [
            'Visit Fort Aguada',
            'Explore Anjuna Beach',
            'Watch sunset at Vagator Beach'
        ],

        [
            'Visit Basilica of Bom Jesus',
            'Explore Panaji',
            'Enjoy Goan cuisine'
        ],

        [
            'Explore Candolim Beach',
            'Visit Sinquerim Beach',
            'Enjoy a relaxed evening in Candolim'
        ],

        [
            'Visit Chapora Fort',
            'Explore the Assagao area',
            'Visit a local cafe or restaurant'
        ],

        [
            'Visit Colva Beach',
            'Explore Benaulim Beach',
            'Enjoy a quiet evening in South Goa'
        ]

    ],


    'Kerala Backwaters' => [

        [
            'Explore Alleppey',
            'Enjoy a houseboat cruise',
            'Watch sunset over the backwaters'
        ],

        [
            'Visit Kumarakom',
            'Explore local villages',
            'Enjoy Kerala cuisine'
        ],

        [
            'Visit local markets',
            'Explore nearby beaches',
            'Relax at your accommodation'
        ]

    ],


    'Jaipur' => [

        [
            'Visit Amber Fort',
            'Explore City Palace',
            'Visit Hawa Mahal'
        ],

        [
            'Visit Jantar Mantar',
            'Explore Albert Hall Museum',
            'Shop at Johari Bazaar'
        ],

        [
            'Visit Nahargarh Fort',
            'Explore Jaigarh Fort',
            'Enjoy Rajasthani cuisine'
        ]

    ],


    'Golden Temple' => [

        [
            'Visit Golden Temple',
            'Participate in Langar',
            'Explore Heritage Street'
        ],

        [
            'Visit Jallianwala Bagh',
            'Explore Partition Museum',
            'Visit Attari border ceremony if scheduled'
        ],

        [
            'Visit Durgiana Temple',
            'Explore local markets',
            'Enjoy Punjabi cuisine'
        ]

    ],


    'India Gate' => [

        [
            'Visit India Gate',
            'Explore National Museum',
            'Visit Connaught Place'
        ],

        [
            'Visit Red Fort',
            'Explore Chandni Chowk',
            'Visit Jama Masjid'
        ],

        [
            'Visit Qutub Minar',
            'Explore Lotus Temple',
            'Visit Lodhi Garden'
        ]

    ],


    'Ooty' => [

        [
            'Visit Botanical Garden',
            'Explore Ooty Lake',
            'Visit Rose Garden'
        ],

        [
            'Visit Doddabetta Peak',
            'Explore Tea Museum',
            'Enjoy local tea'
        ],

        [
            'Explore Coonoor',
            'Visit Sim’s Park',
            'Enjoy mountain views'
        ]

    ],


    'Charminar' => [

        [
            'Visit Charminar',
            'Explore Mecca Masjid',
            'Shop at Laad Bazaar'
        ],

        [
            'Visit Golconda Fort',
            'Explore Qutb Shahi Tombs',
            'Enjoy Hyderabadi biryani'
        ],

        [
            'Visit Salar Jung Museum',
            'Explore Chowmahalla Palace',
            'Visit Hussain Sagar Lake'
        ]

    ],


    'Mangalore' => [

        [
            'Visit Panambur Beach',
            'Explore Kadri Temple',
            'Watch sunset at Tannirbhavi Beach'
        ],

        [
            'Visit St. Aloysius Chapel',
            'Explore Pilikula Nisargadhama',
            'Enjoy coastal Karnataka cuisine'
        ],

        [
            'Visit Mangaladevi Temple',
            'Explore local markets',
            'Relax at the beach'
        ]

    ]

];


/* =========================================
   FLEXIBLE ACTIVITIES FOR ADDITIONAL DAYS
========================================= */

$flexibleActivities = [

    [
        'Choose an additional local attraction',
        'Allow time for travel and lunch',
        'Keep the evening free'
    ],

    [
        'Plan a nature or outdoor activity',
        'Explore a nearby neighbourhood',
        'Try a local speciality'
    ],

    [
        'Choose a museum or cultural experience',
        'Browse local shops',
        'Relax at your accommodation'
    ],

    [
        'Plan an optional excursion',
        'Continue the excursion or return early',
        'Enjoy a leisurely dinner'
    ],

    [
        'Take a rest morning',
        'Choose an activity based on the weather',
        'Organise photos and travel notes'
    ],

    [
        'Explore an area not yet visited',
        'Allow time for a personal interest',
        'Enjoy an unplanned evening'
    ],

    [
        'Choose a guided experience if available',
        'Visit a local craft or cultural centre',
        'Take a relaxed walk'
    ],

    [
        'Plan a photography outing',
        'Explore a public garden or open space',
        'Try a different dining area'
    ],

    [
        'Keep time for an optional attraction',
        'Review your remaining budget',
        'Enjoy a quiet evening'
    ],

    [
        'Choose a low-cost local activity',
        'Allow time for shopping or rest',
        'Prepare for the next day'
    ],

    [
        'Plan an activity recommended locally',
        'Check transport and return arrangements',
        'Keep the evening flexible'
    ],

    [
        'Spend time on a favourite travel interest',
        'Choose an indoor or outdoor alternative',
        'Relax'
    ],

    [
        'Explore at your own pace',
        'Leave time for unexpected discoveries',
        'Review your travel plans'
    ],

    [
        'Keep the morning open',
        'Complete any remaining personal plans',
        'Prepare for departure'
    ],

    [
        'Enjoy a leisurely morning',
        'Allow time for packing and transport',
        'Depart or rest as appropriate'
    ]

];


/* =========================================
   GET ACTIVITIES FOR A DAY
========================================= */

function getDayActivities(
    string $destination,
    int $index,
    array $activities,
    array $flexibleActivities
): array {

    $specific = $activities[$destination] ?? [];

    if (isset($specific[$index])) {

        return [
            'items' => $specific[$index],
            'flexible' => false
        ];

    }

    $flexIndex = $index - count($specific);

    return [
        'items' => $flexibleActivities[$flexIndex],
        'flexible' => true
    ];

}


/* =========================================
   BUDGET CATEGORIES
========================================= */

$categoryPercentages = [

    'accommodation' => 40,
    'food' => 25,
    'transport' => 20,
    'sightseeing' => 15

];

$categoryLabels = [

    'accommodation' => 'Accommodation',
    'food' => 'Food',
    'transport' => 'Transport',
    'sightseeing' => 'Sightseeing'

];


/* =========================================
   FETCH DESTINATIONS FROM MYSQL
========================================= */

try {

    $stmt = $conn->query(

        'SELECT
            id,
            name,
            state,
            description,
            best_season

         FROM destinations

         ORDER BY name ASC'

    );

    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit('Unable to load destinations.');

}


/* =========================================
   DEFAULT VALUES
========================================= */

$destinationId = 0;

$days = 3;

$budgetInput = '10000';

$selectedDestination = null;

$itinerary = [];

$categoryAllocations = [];

$totalPaise = 0;

$dailyAverage = 0;

$error = '';

$generated = false;


/* =========================================
   GENERATE ITINERARY
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $destinationId = filter_var(
        $_POST['destination_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $days = filter_var(
        $_POST['days'] ?? '',
        FILTER_VALIDATE_INT
    );

    $budgetInput = is_string($_POST['budget'] ?? null)
        ? trim($_POST['budget'])
        : '';

    $parsedPaise = rupeesToPaise($budgetInput);


    /* Validate destination */

    if (
        $destinationId === false ||
        $destinationId < 1
    ) {

        $error = 'Please select a destination.';


    /* Validate number of days */

    } elseif (
        $days === false ||
        $days < 1 ||
        $days > 15
    ) {

        $error = 'Travel duration must be between 1 and 15 days.';


    /* Validate budget */

    } elseif (
        $parsedPaise === null ||
        $parsedPaise < 50000 ||
        $parsedPaise > 1000000000
    ) {

        $error = 'Enter a budget between ₹500 and ₹1 crore, with up to two decimal places.';

    } else {


        /* Find selected destination */

        foreach ($destinations as $destination) {

            if ((int)$destination['id'] === $destinationId) {

                $selectedDestination = $destination;

                break;

            }

        }


        if ($selectedDestination === null) {

            $error = 'Destination not found.';

        } else {

            $totalPaise = $parsedPaise;


            /* Calculate daily allocations */

            $dailyAllocations = allocateDailyBudgets(
                $totalPaise,
                $days
            );


            /* Calculate category allocations */

            $categoryAllocations = allocateCategories(
                $totalPaise,
                $categoryPercentages
            );


            /* Average daily budget */

            $dailyAverage = ($totalPaise / 100) / $days;


            /* Generate each day */

            for ($i = 0; $i < $days; $i++) {

                $activity = getDayActivities(
                    $selectedDestination['name'],
                    $i,
                    $activities,
                    $flexibleActivities
                );

                $itinerary[] = [

                    'day' => $i + 1,

                    'morning' => $activity['items'][0],

                    'afternoon' => $activity['items'][1],

                    'evening' => $activity['items'][2],

                    'flexible' => $activity['flexible'],

                    'cost_paise' => $dailyAllocations[$i]

                ];

            }


            $generated = true;


            /* =========================================
               STORE GENERATED ITINERARY IN SESSION
            ========================================= */

            $_SESSION['generated_itinerary'] = [

                'destination_id' => (int)$destinationId,

                'days' => (int)$days,

                'budget_paise' => (int)$totalPaise,

                'itinerary' => $itinerary

            ];


            /* Security token for saving */

            $_SESSION['itinerary_csrf'] = bin2hex(
                random_bytes(32)
            );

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

<title>
    Smart Travel Itinerary - Bharat Explorer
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
    color: #333;
}

header {
    background: #173b63;
    color: white;
    text-align: center;
    padding: 35px 20px;
}

header h1 {
    margin: 10px 0;
}

header p {
    margin-bottom: 0;
}

.container {
    max-width: 1300px;
    margin: 35px auto;
    padding: 20px;
}

h2,
h3 {
    color: #173b63;
}


/* =========================================
   BUTTONS
========================================= */

.navigation,
.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.navigation {
    margin-bottom: 25px;
}

.button {
    display: inline-block;
    background: #1769aa;
    color: white;
    padding: 13px 22px;
    border: none;
    border-radius: 7px;
    text-decoration: none;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.button:hover {
    background: #12558b;
}

.gray-button {
    background: #6c757d;
}

.green-button {
    background: #198754;
}

.green-button:hover {
    background: #146c43;
}


/* =========================================
   PANELS AND CARDS
========================================= */

.panel,
.summary-card,
.day-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

.panel {
    padding: 30px;
    margin-bottom: 25px;
}

.form-grid,
.summary-grid {
    display: grid;
    gap: 20px;
    margin-bottom: 25px;
}

.form-grid {
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 230px), 1fr));
}

.summary-grid {
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 220px), 1fr));
}

.summary-card {
    padding: 25px;
    text-align: center;
}

.summary-card h3 {
    font-size: 17px;
}

.summary-card strong {
    color: #1769aa;
    font-size: 27px;
}


/* =========================================
   FORM FIELDS
========================================= */

label {
    display: block;
    font-weight: bold;
    color: #173b63;
    margin-bottom: 10px;
}

select,
input {
    width: 100%;
    padding: 14px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 16px;
    background: white;
}

input:focus,
select:focus {
    outline: 2px solid #1769aa;
    outline-offset: 1px;
}


/* =========================================
   ITINERARY DAY CARDS
========================================= */

.day-card {
    overflow: hidden;
    margin-bottom: 25px;
    break-inside: avoid;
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
    padding: 18px;
    margin-bottom: 15px;
    border-radius: 8px;
    border-left: 5px solid #1769aa;
    background: #f3f7fc;
}

.activity h3 {
    margin: 0 0 10px;
}

.activity p {
    margin: 0;
    line-height: 1.6;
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

.daily-cost {
    background: #e8f5e9;
    color: #146c43;
    padding: 15px;
    border-radius: 7px;
    font-weight: bold;
}

.expense-estimator {
    margin-top: 20px;
}


/* =========================================
   BUDGET TABLE
========================================= */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th,
td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #173b63;
    color: white;
}


/* =========================================
   NOTICES AND ERRORS
========================================= */

.notice {
    background: #fff3cd;
    color: #664d03;
    padding: 15px;
    border-radius: 7px;
    line-height: 1.6;
    margin-top: 20px;
}

.error {
    background: #f8d7da;
    color: #842029;
    padding: 15px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.over-budget {
    color: #b02a37;
    font-weight: bold;
}


/* =========================================
   FOOTER
========================================= */

footer {
    background: #173b63;
    color: white;
    text-align: center;
    padding: 20px;
}


/* =========================================
   PRINT DESIGN
========================================= */

@media print {

    .navigation,
    .input-panel,
    .no-print,
    footer {
        display: none !important;
    }

    body {
        background: white;
    }

    .container {
        margin: 0;
        padding: 0;
        max-width: 100%;
    }

    .panel,
    .summary-card,
    .day-card {
        box-shadow: none;
        border: 1px solid #ddd;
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
        🗓️ Smart Travel Itinerary Generator
    </h1>

    <p>
        Create your personalized day-by-day travel plan
    </p>

</header>


<main class="container">


<!-- =========================================
     NAVIGATION
========================================= -->

<nav class="navigation">

    <a
        href="dashboard.php"
        class="button"
    >
        Back to Dashboard
    </a>

    <a
        href="destinations.php"
        class="button"
    >
        Explore Destinations
    </a>

    <a
        href="recommendations.php"
        class="button"
    >
        Smart Recommendations
    </a>

</nav>


<!-- =========================================
     GENERATE ITINERARY FORM
========================================= -->

<section class="panel input-panel">

    <h2>
        🎯 Customize Your Travel Plan
    </h2>

    <p>
        Select your destination, travel duration and
        budget to generate a suggested itinerary.
    </p>


    <?php if ($error !== ''): ?>

        <div class="error" role="alert">

            <?= escapeHtml($error) ?>

        </div>

    <?php endif; ?>


    <form
        method="POST"
        action="itinerary.php"
    >

        <div class="form-grid">


            <!-- DESTINATION -->

            <div>

                <label for="destination_id">
                    Select Destination
                </label>

                <select
                    name="destination_id"
                    id="destination_id"
                    required
                >

                    <option value="">
                        Choose Destination
                    </option>


                    <?php foreach ($destinations as $destination): ?>

                        <option

                            value="<?= (int)$destination['id'] ?>"

                            <?= (int)$destinationId === (int)$destination['id']
                                ? 'selected'
                                : '' ?>

                        >

                            <?= escapeHtml($destination['name']) ?>

                            -

                            <?= escapeHtml($destination['state']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <!-- NUMBER OF DAYS -->

            <div>

                <label for="days">
                    Number of Travel Days
                </label>

                <input
                    type="number"
                    name="days"
                    id="days"
                    min="1"
                    max="15"
                    step="1"
                    value="<?= escapeHtml($days) ?>"
                    required
                >

            </div>


            <!-- TOTAL BUDGET -->

            <div>

                <label for="budget">
                    Total Travel Budget (₹)
                </label>

                <input
                    type="number"
                    name="budget"
                    id="budget"
                    min="500"
                    max="10000000"
                    step="0.01"
                    value="<?= escapeHtml($budgetInput) ?>"
                    required
                >

            </div>


        </div>


        <div class="actions">

            <button
                type="submit"
                class="button"
            >

                ✨ Generate Itinerary

            </button>


            <a
                href="itinerary.php"
                class="button gray-button"
            >

                Reset

            </a>

        </div>

    </form>

</section>



<?php if ($generated): ?>


<!-- =========================================
     TRIP SUMMARY
========================================= -->

<section class="summary-grid">


    <div class="summary-card">

        <h3>
            📍 Destination
        </h3>

        <strong>

            <?= escapeHtml($selectedDestination['name']) ?>

        </strong>

    </div>


    <div class="summary-card">

        <h3>
            📅 Travel Duration
        </h3>

        <strong>

            <?= (int)$days ?>

            <?= $days === 1 ? 'Day' : 'Days' ?>

        </strong>

    </div>


    <div class="summary-card">

        <h3>
            💰 Total Budget
        </h3>

        <strong>

            ₹<?= formatPaise($totalPaise) ?>

        </strong>

    </div>


    <div class="summary-card">

        <h3>
            💵 Average Daily Budget
        </h3>

        <strong>

            ₹<?= number_format($dailyAverage, 2) ?>

        </strong>

    </div>


</section>



<!-- =========================================
     DESTINATION INFORMATION
========================================= -->

<section class="panel">

    <h2>
        🌍 Destination Information
    </h2>


    <h3>

        <?= escapeHtml($selectedDestination['name']) ?>

        -

        <?= escapeHtml($selectedDestination['state']) ?>

    </h3>


    <p>

        <?= escapeHtml($selectedDestination['description']) ?>

    </p>


    <p>

        <strong>
            Best Season:
        </strong>

        <?= escapeHtml(
            $selectedDestination['best_season']
            ?: 'Not specified'
        ) ?>

    </p>

</section>



<!-- =========================================
     PERSONALIZED ITINERARY
========================================= -->

<h2>
    🗓️ Your Personalized Travel Itinerary
</h2>



<?php foreach ($itinerary as $day): ?>


<section class="day-card">


    <!-- DAY HEADER -->

    <div class="day-header">

        Day <?= (int)$day['day'] ?>

        <?= $day['flexible']
            ? '— Flexible Day'
            : '' ?>

    </div>



    <div class="day-content">


        <?php if ($day['flexible']): ?>

            <p>

                No destination-specific schedule is
                available for this day.

                Customize these suggestions according
                to your interests and budget.

            </p>

        <?php endif; ?>



        <!-- MORNING -->

        <div class="activity morning">

            <h3>
                🌅 Morning
            </h3>

            <p>

                <?= escapeHtml($day['morning']) ?>

            </p>

        </div>



        <!-- AFTERNOON -->

        <div class="activity afternoon">

            <h3>
                ☀️ Afternoon
            </h3>

            <p>

                <?= escapeHtml($day['afternoon']) ?>

            </p>

        </div>



        <!-- EVENING -->

        <div class="activity evening">

            <h3>
                🌇 Evening
            </h3>

            <p>

                <?= escapeHtml($day['evening']) ?>

            </p>

        </div>



        <!-- PLANNED DAILY BUDGET -->

        <div class="daily-cost">

            Planned Daily Budget:

            ₹<?= formatPaise($day['cost_paise']) ?>

        </div>



        <!-- =========================================
             DAILY EXPENSE ESTIMATOR
        ========================================= -->

        <div class="expense-estimator">


            <h3>

                Estimated Expenses —

                Day <?= (int)$day['day'] ?>

            </h3>


            <p>

                Enter what you expect to spend on this day.

                Expenses can be different for every day.

            </p>



            <?php

            $expenseFields = [

                'hotel' => 'Hotel / Accommodation',

                'food' => 'Food',

                'transport' => 'Transport',

                'sightseeing' => 'Sightseeing / Activities',

                'other' => 'Other Expenses'

            ];

            ?>



            <div class="form-grid">


                <?php foreach ($expenseFields as $key => $label): ?>


                    <div>


                        <label

                            for="expense-<?= (int)$day['day'] ?>-<?= escapeHtml($key) ?>"

                        >

                            <?= escapeHtml($label) ?> (₹)

                        </label>



                        <input

                            type="number"

                            class="estimated-expense"

                            id="expense-<?= (int)$day['day'] ?>-<?= escapeHtml($key) ?>"

                            name="expenses[<?= (int)$day['day'] ?>][<?= escapeHtml($key) ?>]"

                            form="save-itinerary-form"

                            data-day="<?= (int)$day['day'] ?>"

                            min="0"

                            max="10000000"

                            step="0.01"

                            placeholder="0.00"

                        >


                    </div>


                <?php endforeach; ?>


            </div>



            <!-- DAILY ESTIMATED TOTAL -->

            <div class="daily-cost">


                Estimated Daily Expenses:


                <span

                    id="day-estimate-<?= (int)$day['day'] ?>"

                >

                    Not entered

                </span>


            </div>


        </div>



    </div>


</section>


<?php endforeach; ?>



<!-- =========================================
     TOTAL ESTIMATED TRIP EXPENSES
========================================= -->

<section

    class="panel"

    id="expense-summary"

    data-budget="<?= (int)$totalPaise ?>"

    data-days="<?= (int)$days ?>"

>


    <h2>

        💰 Estimated Trip Expenses

    </h2>



    <p>

        Total Travel Budget:

        <strong>

            ₹<?= formatPaise($totalPaise) ?>

        </strong>

    </p>



    <p>

        Total Entered Estimates:

        <strong id="estimated-total">

            ₹0.00

        </strong>

    </p>



    <p>


        <span id="balance-label">

            Budget Not Yet Allocated:

        </span>



        <strong id="estimated-balance">

            ₹<?= formatPaise($totalPaise) ?>

        </strong>


    </p>



    <p
        id="estimate-status"
        role="status"
    >

        Enter your estimated expenses.

    </p>



    <div class="notice">


        These are user-entered estimates, not verified
        prices or actual expenses.

        Blank fields are excluded from the calculation.

        Click Save Itinerary to store your plan and
        entered estimates in your account.


    </div>


</section>



<!-- =========================================
     TRAVEL BUDGET BREAKDOWN
========================================= -->

<section class="panel">


    <h2>

        💰 Travel Budget Breakdown

    </h2>



    <p>

        This is a suggested allocation of your budget,
        separate from the expense estimates entered above.

    </p>



    <div class="table-wrapper">


        <table>


            <thead>

                <tr>

                    <th>
                        Expense Category
                    </th>

                    <th>
                        Average Per Day
                    </th>

                    <th>
                        Total Allocation
                    </th>

                </tr>

            </thead>



            <tbody>


                <?php foreach ($categoryPercentages as $key => $percentage): ?>


                    <tr>


                        <td>


                            <?= escapeHtml($categoryLabels[$key]) ?>


                            (<?= (int)$percentage ?>%)


                        </td>



                        <td>


                            ₹<?= number_format(

                                $categoryAllocations[$key]
                                / 100
                                / $days,

                                2

                            ) ?>


                        </td>



                        <td>


                            ₹<?= formatPaise(

                                $categoryAllocations[$key]

                            ) ?>


                        </td>


                    </tr>


                <?php endforeach; ?>



                <tr>


                    <td>

                        <strong>
                            Total Budget
                        </strong>

                    </td>



                    <td>

                        <strong>

                            ₹<?= number_format(
                                $dailyAverage,
                                2
                            ) ?>

                        </strong>

                    </td>



                    <td>

                        <strong>

                            ₹<?= formatPaise($totalPaise) ?>

                        </strong>

                    </td>


                </tr>



            </tbody>


        </table>


    </div>



    <div class="notice">


        <strong>
            Budget Note:
        </strong>


        Daily allocations and category totals are
        calculated in whole paise.

        Each set adds up exactly to your total budget.

        Displayed averages are rounded.


    </div>



    <div class="notice">


        <strong>
            Travel Note:
        </strong>


        This is a suggested itinerary, not a verified quotation.

        The budget percentages are planning allocations,
        not actual prices.

        Check opening hours, travel times, costs and
        availability before travelling.


    </div>


</section>



<!-- =========================================
     SAVE ITINERARY BUTTON
========================================= -->

<section class="panel no-print">


    <h2>

        📄 Your Travel Plan Is Ready

    </h2>



    <p>

        Save your itinerary and estimated daily expenses
        to your Bharat Explorer account.

    </p>



    <form

        id="save-itinerary-form"

        method="POST"

        action="save_itinerary.php"

    >



        <!-- SECURITY TOKEN -->

        <input

            type="hidden"

            name="csrf_token"

            value="<?= escapeHtml($_SESSION['itinerary_csrf']) ?>"

        >



        <div class="actions">



            <!-- SAVE -->

            <button

                type="submit"

                class="button green-button"

            >

                💾 Save Itinerary

            </button>



            <!-- PRINT -->

            <button

                type="button"

                onclick="window.print()"

                class="button"

            >

                🖨️ Print Itinerary

            </button>



            <!-- TRIP PLANNER -->

            <a

                href="trip_planner.php"

                class="button"

            >

                Plan Your Trip

            </a>



        </div>



    </form>



</section>



<?php endif; ?>



</main>



<!-- =========================================
     FOOTER
========================================= -->

<footer>


    &copy; <?= date('Y') ?>


    Bharat Explorer | Explore Incredible India


</footer>



<!-- =========================================
     JAVASCRIPT EXPENSE CALCULATOR
========================================= -->

<script>

(function () {


    /* Find expense summary */

    const summary = document.getElementById(
        'expense-summary'
    );


    if (!summary) {
        return;
    }



    /* Get all expense inputs */

    const inputs = [

        ...document.querySelectorAll(
            '.estimated-expense'
        )

    ];



    /* Get trip information */

    const days = Number(
        summary.dataset.days
    );


    const budget = Number(
        summary.dataset.budget
    );



    /* Helper function */

    function getElement(id) {

        return document.getElementById(id);

    }



    /* Format Indian currency */

    function formatMoney(paise) {


        return '₹' + (paise / 100).toLocaleString(

            'en-IN',

            {

                minimumFractionDigits: 2,

                maximumFractionDigits: 2

            }

        );


    }



    /* =========================================
       CALCULATE EXPENSES
    ========================================= */

    function calculateExpenses() {


        let total = 0;

        let count = 0;

        let invalid = false;



        const dailyTotals = Array(
            days + 1
        ).fill(0);



        const dailyCounts = Array(
            days + 1
        ).fill(0);



        const dailyInvalid = Array(
            days + 1
        ).fill(false);



        /* Process each input */

        inputs.forEach(function (input) {



            const day = Number(
                input.dataset.day
            );



            const value = input.value.trim();



            input.setCustomValidity('');



            /* Ignore blank fields */

            if (
                !value &&
                !input.validity.badInput
            ) {

                return;

            }



            /* Validate decimal amount */

            const match = /^(\d{1,8})(?:\.(\d{1,2}))?$/.exec(
                value
            );



            let paise = NaN;



            if (match) {



                const rupees = Number(
                    match[1]
                );



                const decimal = Number(

                    (match[2] || '').padEnd(
                        2,
                        '0'
                    )

                );



                paise = rupees * 100 + decimal;



            }



            /* Invalid amount */

            if (

                !Number.isSafeInteger(paise) ||

                paise < 0 ||

                paise > 1000000000

            ) {



                invalid = true;



                dailyInvalid[day] = true;



                input.setCustomValidity(

                    'Enter an amount from 0 to 10000000 with up to two decimal places.'

                );



                return;



            }



            /* Add daily amount */

            dailyTotals[day] += paise;



            dailyCounts[day]++;



            /* Add trip amount */

            total += paise;



            count++;



        });




        /* =========================================
           UPDATE DAILY TOTALS
        ========================================= */

        for (

            let day = 1;

            day <= days;

            day++

        ) {



            const element = getElement(

                'day-estimate-' + day

            );



            if (!element) {

                continue;

            }



            if (dailyInvalid[day]) {



                element.textContent =

                    'Invalid amount';



            } else if (

                dailyCounts[day] > 0

            ) {



                element.textContent =

                    formatMoney(

                        dailyTotals[day]

                    );



            } else {



                element.textContent =

                    'Not entered';



            }



        }




        /* =========================================
           HANDLE INVALID INPUT
        ========================================= */

        if (invalid) {



            getElement(

                'estimated-total'

            ).textContent = '—';




            getElement(

                'estimated-balance'

            ).textContent = '—';




            getElement(

                'estimate-status'

            ).textContent =

                'Correct invalid amounts to calculate totals.';




            return;



        }




        /* =========================================
           UPDATE TRIP TOTAL
        ========================================= */

        getElement(

            'estimated-total'

        ).textContent =

            formatMoney(total);




        const balance =

            budget - total;




        const status = getElement(

            'estimate-status'

        );




        status.classList.remove(

            'over-budget'

        );




        /* =========================================
           OVER BUDGET
        ========================================= */

        if (balance < 0) {



            getElement(

                'balance-label'

            ).textContent =

                'Amount Over Budget:';




            getElement(

                'estimated-balance'

            ).textContent =

                formatMoney(

                    Math.abs(balance)

                );




            status.textContent =

                'Warning: Your entered estimates exceed your travel budget.';




            status.classList.add(

                'over-budget'

            );




        } else {




            /* =========================================
               WITHIN BUDGET
            ========================================= */

            getElement(

                'balance-label'

            ).textContent =

                'Budget Not Yet Allocated:';




            getElement(

                'estimated-balance'

            ).textContent =

                formatMoney(balance);




            if (count > 0) {



                status.textContent =

                    'Your entered estimates are within budget. Check that all expected costs are included.';



            } else {



                status.textContent =

                    'Enter your estimated expenses.';



            }



        }



    }




    /* =========================================
       AUTOMATIC CALCULATION
    ========================================= */

    inputs.forEach(function (input) {



        input.addEventListener(

            'input',

            calculateExpenses

        );



    });




    /* Initial calculation */

    calculateExpenses();



})();

</script>



</body>

</html>