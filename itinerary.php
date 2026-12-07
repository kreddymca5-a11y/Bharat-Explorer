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
require_once __DIR__ . '/php/itinerary_engine.php';
require_once __DIR__ . '/php/budget_engine.php';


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

function decimalPaise(int $paise): string
{
    return number_format($paise / 100, 2, '.', '');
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

    return ((int)$parts[0] * 100)
        + (int)str_pad($parts[1] ?? '', 2, '0');
}


/* =========================================
   DESTINATION FALLBACK ACTIVITIES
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
   FLEXIBLE FALLBACK ACTIVITIES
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
   SECURITY TOKEN
========================================= */

if (empty($_SESSION['generate_itinerary_csrf'])) {

    $_SESSION['generate_itinerary_csrf'] =
        bin2hex(random_bytes(32));
}


/* =========================================
   EXPENSE CATEGORY LABELS
========================================= */

$expenseFields = [

    'hotel' => 'Hotel / Accommodation',

    'food' => 'Food',

    'transport' => 'Transport',

    'sightseeing' => 'Sightseeing / Activities',

    'other' => 'Other Expenses'
];

$categoryPercentages = [

    'hotel' => 40,

    'food' => 25,

    'transport' => 20,

    'sightseeing' => 15,

    'other' => 0
];

$interests = getItineraryInterests();


/* =========================================
   FETCH ACTIVE DESTINATIONS
========================================= */

try {

    $stmt = $conn->query(

        "SELECT
            id,
            name,
            state,
            description,
            best_season,
            category,
            daily_cost_per_person
         FROM destinations
         WHERE is_active = 1
         ORDER BY name ASC"
    );

    $destinations = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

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

$travellers = 1;

$budgetInput = '10000';

$interest = 'Any';

$selectedDestination = null;

$itinerary = [];

$generatedPlan = [];

$smartBudget = [];

$totalPaise = 0;

$dailyAverage = 0;

$error = '';

$generated = false;

$usingFallback = false;


/* =========================================
   GENERATE INTELLIGENT ITINERARY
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

    $travellers = filter_var(

        $_POST['travellers'] ?? '',

        FILTER_VALIDATE_INT
    );

    $budgetInput = is_string(
        $_POST['budget'] ?? null
    )
        ? trim($_POST['budget'])
        : '';

    $interest = is_string(
        $_POST['interest'] ?? null
    )
        ? $_POST['interest']
        : '';

    $parsedPaise = rupeesToPaise(
        $budgetInput
    );

    $csrfToken = $_POST['csrf_token'] ?? '';


    /* Validate CSRF token */

    if (

        !is_string($csrfToken) ||

        !hash_equals(

            $_SESSION['generate_itinerary_csrf'],

            $csrfToken
        )

    ) {

        $error = 'Invalid security token. Refresh the page and try again.';


    /* Validate destination */

    } elseif (

        $destinationId === false ||

        $destinationId < 1

    ) {

        $error = 'Please select a destination.';


    /* Validate travel duration */

    } elseif (

        $days === false ||

        $days < 1 ||

        $days > 15

    ) {

        $error = 'Travel duration must be between 1 and 15 days.';


    /* Validate traveller count */

    } elseif (

        $travellers === false ||

        $travellers < 1 ||

        $travellers > 100

    ) {

        $error = 'Number of travellers must be between 1 and 100.';


    /* Validate budget */

    } elseif (

        $parsedPaise === null ||

        $parsedPaise < 50000 ||

        $parsedPaise > 1000000000

    ) {

        $error = 'Enter a budget between ₹500 and ₹1 crore.';


    /* Validate interest */

    } elseif (

        !in_array($interest, $interests, true)

    ) {

        $error = 'Please select a valid travel interest.';

    } else {

        foreach ($destinations as $destination) {

            if (
                (int)$destination['id'] === $destinationId
            ) {

                $selectedDestination = $destination;

                break;
            }
        }

        if ($selectedDestination === null) {

            $error = 'Active destination not found.';

        } else {

            try {

                $totalPaise = $parsedPaise;


                /* =================================
                   CALL INTELLIGENT ITINERARY ENGINE
                ================================= */

                $generatedPlan =
                    generateIntelligentItinerary(

                        $conn,

                        $destinationId,

                        $days,

                        $travellers,

                        $totalPaise,

                        $interest
                    );


                /* =================================
                   PRESERVE EXISTING FALLBACK PLANS
                ================================= */

                if (
                    $generatedPlan['available_activities'] === 0
                ) {

                    $usingFallback = true;

                    $specificActivities =

                        $activities[
                            $selectedDestination['name']
                        ] ?? [];

                    $generatedPlan['flexible_slots'] = 0;

                    foreach (
                        $generatedPlan['itinerary']
                        as $index => &$dayPlan
                    ) {

                        if (
                            isset($specificActivities[$index])
                        ) {

                            $items =
                                $specificActivities[$index];

                        } else {

                            $flexIndex =
                                $index -
                                count($specificActivities);

                            $items = $flexibleActivities[
                                $flexIndex %
                                count($flexibleActivities)
                            ];
                        }

                        $dayPlan['morning'] = $items[0];

                        $dayPlan['afternoon'] = $items[1];

                        $dayPlan['evening'] = $items[2];

                        /*
                         * Fallback activity prices are
                         * unknown, not confirmed free.
                         */

                        $dayPlan['flexible'] = true;

                        $generatedPlan['flexible_slots'] += 3;
                    }

                    unset($dayPlan);
                }


                /* =================================
                   CALL SMART BUDGET ENGINE
                ================================= */

                $smartBudget = generateSmartDailyBudget(
                    $generatedPlan
                );

                $dailyAverage =

                    ($totalPaise / 100) / $days;

                $dailyBudgetMap = [];

                foreach (
                    $smartBudget['daily_budget']
                    as $dailyBudget
                ) {

                    $dailyBudgetMap[
                        $dailyBudget['day']
                    ] = $dailyBudget;
                }


                /* =================================
                   COMBINE ACTIVITIES AND BUDGET
                ================================= */

                foreach (
                    $generatedPlan['itinerary']
                    as $dayPlan
                ) {

                    $dayNumber = $dayPlan['day'];

                    $dailyBudget =
                        $dailyBudgetMap[$dayNumber];

                    $dayPlan['cost_paise'] =
                        $dailyBudget['total_paise'];

                    $dayPlan['budget'] = $dailyBudget;

                    $itinerary[] = $dayPlan;
                }


                /* =================================
                   STORE GENERATED PLAN IN SESSION
                ================================= */

                $_SESSION['generated_itinerary'] = [

                    'destination_id' =>
                        (int)$destinationId,

                    'days' =>
                        (int)$days,

                    'travellers' =>
                        (int)$travellers,

                    'interest' =>
                        $interest,

                    'budget_paise' =>
                        (int)$totalPaise,

                    'itinerary' =>
                        $itinerary
                ];

                $_SESSION['itinerary_csrf'] =
                    bin2hex(random_bytes(32));

                $generated = true;

            } catch (InvalidArgumentException $e) {

                $error = $e->getMessage();

            } catch (Throwable $e) {

                error_log($e->getMessage());

                $error = 'Unable to generate itinerary. Please try again.';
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

<title>
    Intelligent Travel Itinerary - Bharat Explorer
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
    line-height: 1.6;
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

p {
    line-height: 1.6;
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
        repeat(auto-fit, minmax(min(100%, 210px), 1fr));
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
    font-size: 25px;
    overflow-wrap: anywhere;
}

.summary-card .green-text {
    color: #198754;
}

.summary-card .red-text {
    color: #b02a37;
}

.small-text {
    font-size: 13px;
    color: #64748b;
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
    line-height: 1.8;
}

.expense-estimator {
    margin-top: 20px;
}


/* =========================================
   BUDGET PROGRESS BAR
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
    transition: width 0.3s;
}

.progress-fill.danger {
    background: #dc3545;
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

.total-row {
    background: #eef4fa;
    font-weight: bold;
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

.info {
    background: #e7f1ff;
    color: #084298;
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
   MOBILE RESPONSIVE DESIGN
========================================= */

@media (max-width: 600px) {

    .container {
        padding: 12px;
        margin: 15px auto;
    }

    .panel,
    .day-content {
        padding: 18px;
    }

    header h1 {
        font-size: 25px;
    }

    .button {
        width: 100%;
        text-align: center;
    }

    .summary-card strong {
        font-size: 23px;
    }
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

    input {
        border: 1px solid #ddd;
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
        🤖 Intelligent Travel Itinerary Generator
    </h1>

    <p>
        Personalized activities and smart daily budget planning
    </p>

</header>


<main class="container">


<!-- =========================================
     NAVIGATION
========================================= -->

<nav class="navigation">

    <a href="dashboard.php" class="button">
        Back to Dashboard
    </a>

    <a href="destinations.php" class="button">
        Explore Destinations
    </a>

    <a href="recommendations.php" class="button">
        Smart Recommendations
    </a>

    <a href="ai_recommendations.php" class="button">
        AI Recommendations
    </a>

    <a href="saved_itineraries.php" class="button">
        Saved Itineraries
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
        Select your destination, travel duration,
        number of travellers, interests and total budget.
    </p>

    <?php if ($error !== ''): ?>

        <div class="error" role="alert">

            <?= escapeHtml($error) ?>

        </div>

    <?php endif; ?>


    <form method="POST" action="itinerary.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapeHtml(
                $_SESSION['generate_itinerary_csrf']
            ) ?>"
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

                            <?= (int)$destinationId ===
                                (int)$destination['id']
                                ? 'selected'
                                : '' ?>

                        >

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


            <!-- TRAVEL DAYS -->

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


            <!-- TRAVELLERS -->

            <div>

                <label for="travellers">
                    Number of Travellers
                </label>

                <input
                    type="number"
                    name="travellers"
                    id="travellers"
                    min="1"
                    max="100"
                    step="1"
                    value="<?= escapeHtml($travellers) ?>"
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

                <p class="small-text">
                    Combined budget for all travellers.
                </p>

            </div>


            <!-- TRAVEL INTEREST -->

            <div>

                <label for="interest">
                    Travel Interest
                </label>

                <select
                    name="interest"
                    id="interest"
                    required
                >

                    <?php foreach ($interests as $item): ?>

                        <option

                            value="<?= escapeHtml($item) ?>"

                            <?= $interest === $item
                                ? 'selected'
                                : '' ?>

                        >

                            <?= $item === 'Any'
                                ? 'All Interests'
                                : escapeHtml($item) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>


        <div class="actions">

            <button type="submit" class="button">

                ✨ Generate Intelligent Itinerary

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

        <h3>📍 Destination</h3>

        <strong>
            <?= escapeHtml(
                $selectedDestination['name']
            ) ?>
        </strong>

    </div>


    <div class="summary-card">

        <h3>📅 Travel Duration</h3>

        <strong>

            <?= (int)$days ?>

            <?= $days === 1 ? 'Day' : 'Days' ?>

        </strong>

    </div>


    <div class="summary-card">

        <h3>👥 Travellers</h3>

        <strong>
            <?= (int)$travellers ?>
        </strong>

    </div>


    <div class="summary-card">

        <h3>🎯 Travel Interest</h3>

        <strong>
            <?= escapeHtml($interest) ?>
        </strong>

    </div>


    <div class="summary-card">

        <h3>💰 Total Budget</h3>

        <strong>
            ₹<?= formatPaise($totalPaise) ?>
        </strong>

    </div>


    <div class="summary-card">

        <h3>💵 Average Daily Budget</h3>

        <strong>
            ₹<?= number_format($dailyAverage, 2) ?>
        </strong>

    </div>


    <div class="summary-card">

        <h3>📊 Suggested Planned Amount</h3>

        <strong>

            ₹<?= formatPaise(
                $smartBudget['total_planned_paise']
            ) ?>

        </strong>

    </div>


    <div class="summary-card">

        <h3>💳 Suggested Remaining Budget</h3>

        <strong class="<?=

            $smartBudget['remaining_budget_paise'] < 0
                ? 'red-text'
                : 'green-text'

        ?>">

            ₹<?= formatPaise(
                $smartBudget['remaining_budget_paise']
            ) ?>

        </strong>

    </div>

</section>


<!-- =========================================
     DESTINATION INFORMATION
========================================= -->

<section class="panel">

    <h2>🌍 Destination Information</h2>

    <h3>

        <?= escapeHtml(
            $selectedDestination['name']
        ) ?>

        -

        <?= escapeHtml(
            $selectedDestination['state']
        ) ?>

    </h3>

    <p>

        <?= escapeHtml(
            $selectedDestination['description']
        ) ?>

    </p>

    <p>

        <strong>Category:</strong>

        <?= escapeHtml(
            $selectedDestination['category']
            ?: 'Not specified'
        ) ?>

    </p>

    <p>

        <strong>Best Season:</strong>

        <?= escapeHtml(
            $selectedDestination['best_season']
            ?: 'Not specified'
        ) ?>

    </p>

    <p>

        <strong>
            Estimated Daily Cost Per Person:
        </strong>

        <?php

        $destinationDailyCost =
            itineraryCostToPaise(
                $selectedDestination[
                    'daily_cost_per_person'
                ]
            );

        ?>

        <?php if (
            $destinationDailyCost !== null &&
            $destinationDailyCost > 0
        ): ?>

            ₹<?= formatPaise(
                $destinationDailyCost
            ) ?>

        <?php else: ?>

            Not available

        <?php endif; ?>

    </p>

</section>


<!-- =========================================
     INTELLIGENT PLANNING SUMMARY
========================================= -->

<section class="panel">

    <h2>🤖 Intelligent Planning Summary</h2>

    <div class="summary-grid">

        <div class="summary-card">

            <h3>Available Database Activities</h3>

            <strong>

                <?= (int)$generatedPlan[
                    'available_activities'
                ] ?>

            </strong>

        </div>

        <div class="summary-card">

            <h3>Selected Database Activities</h3>

            <strong>

                <?= (int)$generatedPlan[
                    'selected_activities'
                ] ?>

            </strong>

        </div>

        <div class="summary-card">

            <h3>Flexible / Unpriced Slots</h3>

            <strong>

                <?= (int)$generatedPlan[
                    'flexible_slots'
                ] ?>

            </strong>

        </div>

        <div class="summary-card">

            <h3>Known Activity Costs</h3>

            <strong>

                ₹<?= formatPaise(
                    $generatedPlan[
                        'total_activity_cost_paise'
                    ]
                ) ?>

            </strong>

        </div>

    </div>


    <?php if ($usingFallback): ?>

        <div class="notice">

            This destination does not currently have
            active database activity records.

            Existing destination-specific suggestions
            or flexible alternatives have been used.

            Activity prices are unknown, and these
            suggestions are not ranked by travel interest.

        </div>

    <?php else: ?>

        <div class="info">

            Activities are selected using travel interest,
            visiting time, activity priority, duration
            and the available sightseeing budget.

            Selected database activities are not repeated.

        </div>

    <?php endif; ?>

</section>


<!-- =========================================
     DESTINATION COST AND WARNINGS
========================================= -->

<section class="panel">

    <h2>💰 Budget Analysis</h2>

    <p>

        <strong>
            Estimated Destination Trip Cost:
        </strong>

        <?php if (
            $smartBudget[
                'estimated_trip_cost_paise'
            ] !== null
        ): ?>

            ₹<?= formatPaise(
                $smartBudget[
                    'estimated_trip_cost_paise'
                ]
            ) ?>

        <?php else: ?>

            Not available

        <?php endif; ?>

    </p>

    <p>

        <strong>
            Suggested Sightseeing Allocation:
        </strong>

        ₹<?= formatPaise(
            $smartBudget[
                'category_allocation'
            ]['sightseeing']
        ) ?>

    </p>

    <p>

        <strong>
            Known Selected Activity Costs:
        </strong>

        ₹<?= formatPaise(
            $smartBudget[
                'total_sightseeing_paise'
            ]
        ) ?>

    </p>

    <p>

        <strong>
            Remaining Sightseeing Allocation:
        </strong>

        ₹<?= formatPaise(
            $smartBudget[
                'remaining_sightseeing_paise'
            ]
        ) ?>

    </p>

    <p>

        <strong>
            Suggested Budget Utilization:
        </strong>

        <?= number_format(
            $smartBudget['budget_utilization'],
            2
        ) ?>%

    </p>

    <div class="progress-track">

        <div

            class="progress-fill <?=

                $smartBudget['budget_utilization'] > 100
                    ? 'danger'
                    : ''

            ?>"

            style="width: <?=

                max(
                    0,
                    min(
                        100,
                        $smartBudget['budget_utilization']
                    )
                )

            ?>%;"

        ></div>

    </div>


    <?php if (
        ($smartBudget[
            'estimated_shortfall_paise'
        ] ?? 0) > 0
    ): ?>

        <div class="error">

            <strong>
                ⚠️ Insufficient Estimated Travel Budget
            </strong>

            <p>

                Your budget is below the destination
                cost estimate by

                <strong>

                    ₹<?= formatPaise(
                        $smartBudget[
                            'estimated_shortfall_paise'
                        ]
                    ) ?>

                </strong>.

            </p>

            Consider increasing your budget,
            reducing travel days or changing
            the number of travellers.

        </div>

    <?php endif; ?>


    <?php foreach (
        $smartBudget['warnings']
        as $warning
    ): ?>

        <div class="notice">

            ⚠️ <?= escapeHtml($warning) ?>

        </div>

    <?php endforeach; ?>


    <div class="info">

        The destination trip cost is a separate
        reference estimate. It is not added again
        to the suggested daily expenses.

        Remaining budget is an unallocated reserve,
        not guaranteed savings.

    </div>

</section>


<!-- =========================================
     PERSONALIZED DAILY ITINERARY
========================================= -->

<h2>
    🗓️ Your Personalized Travel Itinerary
</h2>


<?php foreach ($itinerary as $day): ?>

<section class="day-card">

    <div class="day-header">

        Day <?= (int)$day['day'] ?>

        <?= $day['flexible']
            ? '— Includes Flexible Suggestions'
            : '' ?>

    </div>


    <div class="day-content">


        <?php if ($day['flexible']): ?>

            <div class="notice">

                This day includes activities with
                unknown prices or flexible suggestions.

                Confirm their availability and costs
                before travelling.

            </div>

            <br>

        <?php endif; ?>


        <!-- MORNING -->

        <div class="activity morning">

            <h3>🌅 Morning</h3>

            <p>
                <?= escapeHtml($day['morning']) ?>
            </p>

        </div>


        <!-- AFTERNOON -->

        <div class="activity afternoon">

            <h3>☀️ Afternoon</h3>

            <p>
                <?= escapeHtml($day['afternoon']) ?>
            </p>

        </div>


        <!-- EVENING -->

        <div class="activity evening">

            <h3>🌇 Evening</h3>

            <p>
                <?= escapeHtml($day['evening']) ?>
            </p>

        </div>


        <!-- SMART DAILY BUDGET -->

        <div class="daily-cost">

            Suggested Daily Budget:

            ₹<?= formatPaise(
                $day['cost_paise']
            ) ?>

            <br>

            Known Activity Costs:

            ₹<?= formatPaise(
                $day['activity_cost_paise']
            ) ?>

            <br>

            Suggested Amount Per Person:

            ₹<?= formatPaise(
                $day['budget']['per_person_paise']
            ) ?>

        </div>


        <!-- =================================
             EDITABLE DAILY EXPENSES
        ================================= -->

        <div class="expense-estimator">

            <h3>

                Estimated Expenses —

                Day <?= (int)$day['day'] ?>

            </h3>

            <p>

                Suggested amounts are automatically
                filled in. You can edit them according
                to your expected expenses.

            </p>

            <div class="form-grid">

                <?php foreach (
                    $expenseFields as $key => $label
                ): ?>

                    <?php

                    $suggestedPaise =
                        $day['budget'][$key . '_paise'];

                    $suggestedValue =
                        decimalPaise($suggestedPaise);

                    /*
                     * Do not display unknown sightseeing
                     * costs as confirmed zero expenses.
                     */

                    if (
                        $key === 'sightseeing' &&
                        $day['flexible'] &&
                        $suggestedPaise === 0
                    ) {

                        $suggestedValue = '';
                    }

                    ?>

                    <div>

                        <label

                            for="expense-<?=

                                (int)$day['day']

                            ?>-<?= escapeHtml($key) ?>"

                        >

                            <?= escapeHtml($label) ?>

                            (₹)

                        </label>

                        <input

                            type="number"

                            class="estimated-expense"

                            id="expense-<?=

                                (int)$day['day']

                            ?>-<?= escapeHtml($key) ?>"

                            name="expenses[<?=

                                (int)$day['day']

                            ?>][<?= escapeHtml($key) ?>]"

                            form="save-itinerary-form"

                            data-day="<?= (int)$day['day'] ?>"

                            data-suggested="<?=

                                escapeHtml($suggestedValue)

                            ?>"

                            min="0"

                            max="10000000"

                            step="0.01"

                            value="<?=

                                escapeHtml($suggestedValue)

                            ?>"

                            placeholder="Not estimated"

                        >

                    </div>

                <?php endforeach; ?>

            </div>


            <div class="daily-cost">

                Estimated Daily Expenses:

                <span id="day-estimate-<?=

                    (int)$day['day']

                ?>">

                    Calculating...

                </span>

            </div>

        </div>

    </div>

</section>

<?php endforeach; ?>


<!-- =========================================
     TOTAL EDITABLE EXPENSE SUMMARY
========================================= -->

<section

    class="panel"

    id="expense-summary"

    data-budget="<?= (int)$totalPaise ?>"

    data-days="<?= (int)$days ?>"

>

    <h2>💰 Estimated Trip Expenses</h2>

    <p>

        Total Travel Budget:

        <strong>

            ₹<?= formatPaise($totalPaise) ?>

        </strong>

    </p>

    <p>

        Total Entered Estimates:

        <strong id="estimated-total">

            Calculating...

        </strong>

    </p>

    <p>

        <span id="balance-label">

            Budget Not Yet Allocated:

        </span>

        <strong id="estimated-balance">

            Calculating...

        </strong>

    </p>

    <p id="estimate-status" role="status">

        Calculating estimated expenses...

    </p>


    <div class="progress-track">

        <div

            id="live-budget-progress"

            class="progress-fill"

            style="width: 0%;"

        ></div>

    </div>

    <p>

        Entered Budget Utilization:

        <strong id="live-budget-percentage">
            0%
        </strong>

    </p>


    <button

        type="button"

        id="reset-expenses"

        class="button gray-button no-print"

    >

        Restore Suggested Expenses

    </button>


    <div class="notice">

        These amounts are editable planning estimates,
        not actual expenses or verified prices.

        Blank fields are excluded from the calculation.

        Flexible activities may require additional
        expenses. Add these costs before saving
        your itinerary.

    </div>

</section>


<!-- =========================================
     TRAVEL BUDGET BREAKDOWN
========================================= -->

<section class="panel">

    <h2>📊 Smart Travel Budget Breakdown</h2>

    <p>

        Compare the original category allocation
        with the suggested planned expenses.

        This table remains unchanged when you edit
        the expense fields above.

    </p>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>Expense Category</th>

                    <th>Allocation %</th>

                    <th>Allocated Budget</th>

                    <th>Suggested Amount</th>

                </tr>

            </thead>

            <tbody>

                <?php foreach (
                    $categoryPercentages
                    as $key => $percentage
                ): ?>

                    <tr>

                        <td>

                            <?= escapeHtml(
                                $expenseFields[$key]
                            ) ?>

                        </td>

                        <td>

                            <?= (int)$percentage ?>%

                        </td>

                        <td>

                            ₹<?= formatPaise(

                                $smartBudget[
                                    'category_allocation'
                                ][$key]

                            ) ?>

                        </td>

                        <td>

                            ₹<?= formatPaise(

                                $smartBudget[
                                    'total_' .
                                    $key .
                                    '_paise'
                                ]

                            ) ?>

                        </td>

                    </tr>

                <?php endforeach; ?>


                <tr class="total-row">

                    <td>Total</td>

                    <td>100%</td>

                    <td>

                        ₹<?= formatPaise($totalPaise) ?>

                    </td>

                    <td>

                        ₹<?= formatPaise(

                            $smartBudget[
                                'total_planned_paise'
                            ]

                        ) ?>

                    </td>

                </tr>

                <tr>

                    <td colspan="3">

                        <strong>
                            Suggested Remaining Budget
                        </strong>

                    </td>

                    <td>

                        <strong>

                            ₹<?= formatPaise(

                                $smartBudget[
                                    'remaining_budget_paise'
                                ]

                            ) ?>

                        </strong>

                    </td>

                </tr>

            </tbody>

        </table>

    </div>


    <div class="info">

        <strong>Budget Note:</strong>

        Category allocations and daily totals
        are calculated using integer paise.

        Per-person amounts are approximate.

        Accommodation is allocated across travel
        days rather than confirmed hotel nights.

    </div>


    <div class="notice">

        <strong>Travel Note:</strong>

        This is a suggested itinerary, not a
        confirmed booking or verified quotation.

        Check opening hours, travel times,
        activity prices and availability
        before travelling.

        Travel to and from the destination
        may require additional expenses.

    </div>

</section>


<!-- =========================================
     SAVE AND PRINT ITINERARY
========================================= -->

<section class="panel no-print">

    <h2>📄 Your Travel Plan Is Ready</h2>

    <p>

        Save your generated itinerary and
        estimated daily expenses to your
        Bharat Explorer account.

    </p>

    <form

        id="save-itinerary-form"

        method="POST"

        action="save_itinerary.php"

    >

        <input

            type="hidden"

            name="csrf_token"

            value="<?= escapeHtml(
                $_SESSION['itinerary_csrf']
            ) ?>"

        >

        <div class="actions">

            <button

                type="submit"

                class="button green-button"

            >

                💾 Save Itinerary

            </button>


            <button

                type="button"

                onclick="window.print()"

                class="button"

            >

                🖨️ Print Itinerary

            </button>


            <a

                href="trip_planner.php"

                class="button"

            >

                Plan Your Trip

            </a>


            <a

                href="saved_itineraries.php"

                class="button"

            >

                View Saved Itineraries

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
     LIVE JAVASCRIPT EXPENSE CALCULATOR
========================================= -->

<script>

(function () {

    const summary = document.getElementById(
        'expense-summary'
    );

    if (!summary) {
        return;
    }

    const inputs = [

        ...document.querySelectorAll(
            '.estimated-expense'
        )
    ];

    const days = Number(
        summary.dataset.days
    );

    const budget = Number(
        summary.dataset.budget
    );

    const saveForm = document.getElementById(
        'save-itinerary-form'
    );


    /* =====================================
       HELPER FUNCTIONS
    ===================================== */

    function getElement(id) {

        return document.getElementById(id);
    }

    function formatMoney(paise) {

        return '₹' + (paise / 100).toLocaleString(

            'en-IN',

            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );
    }


    /* =====================================
       CALCULATE DAILY AND TOTAL EXPENSES
    ===================================== */

    function calculateExpenses() {

        let total = 0;

        let count = 0;

        let invalid = false;

        const dailyTotals =
            Array(days + 1).fill(0);

        const dailyCounts =
            Array(days + 1).fill(0);

        const dailyInvalid =
            Array(days + 1).fill(false);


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


            /* Validate amount */

            const match =
                /^(\d{1,8})(?:\.(\d{1,2}))?$/
                .exec(value);

            let paise = NaN;

            if (match) {

                const rupees = Number(
                    match[1]
                );

                const decimal = Number(

                    (match[2] || '')
                        .padEnd(2, '0')
                );

                paise = rupees * 100 + decimal;
            }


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


            dailyTotals[day] += paise;

            dailyCounts[day]++;

            total += paise;

            count++;

        });


        /* =================================
           UPDATE DAILY TOTALS
        ================================= */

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

            } else if (dailyCounts[day] > 0) {

                element.textContent =
                    formatMoney(
                        dailyTotals[day]
                    );

            } else {

                element.textContent =
                    'Not entered';
            }
        }


        const status = getElement(
            'estimate-status'
        );

        const progress = getElement(
            'live-budget-progress'
        );

        status.classList.remove(
            'over-budget'
        );


        /* =================================
           INVALID INPUT
        ================================= */

        if (invalid) {

            getElement(
                'estimated-total'
            ).textContent = '—';

            getElement(
                'estimated-balance'
            ).textContent = '—';

            getElement(
                'live-budget-percentage'
            ).textContent = '—';

            progress.style.width = '0%';

            progress.classList.remove(
                'danger'
            );

            status.textContent =
                'Correct invalid amounts to calculate totals.';

            return false;
        }


        /* =================================
           CALCULATE BALANCE
        ================================= */

        getElement(
            'estimated-total'
        ).textContent = formatMoney(total);

        const balance = budget - total;

        const utilization =
            (total / budget) * 100;

        getElement(
            'live-budget-percentage'
        ).textContent =
            utilization.toFixed(2) + '%';

        progress.style.width =

            Math.min(
                100,
                Math.max(0, utilization)
            ) + '%';

        progress.classList.toggle(
            'danger',
            balance < 0
        );


        /* =================================
           OVER BUDGET WARNING
        ================================= */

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

        return true;
    }


    /* =====================================
       LIVE INPUT CALCULATION
    ===================================== */

    inputs.forEach(function (input) {

        input.addEventListener(

            'input',

            calculateExpenses
        );
    });


    /* =====================================
       RESTORE SUGGESTED EXPENSES
    ===================================== */

    const resetButton = getElement(
        'reset-expenses'
    );

    if (resetButton) {

        resetButton.addEventListener(

            'click',

            function () {

                inputs.forEach(function (input) {

                    input.value =
                        input.dataset.suggested;

                    input.setCustomValidity('');
                });

                calculateExpenses();
            }
        );
    }


    /* =====================================
       VALIDATE BEFORE SAVING
    ===================================== */

    if (saveForm) {

        saveForm.addEventListener(

            'submit',

            function (event) {

                if (!calculateExpenses()) {

                    event.preventDefault();

                    saveForm.reportValidity();
                }
            }
        );
    }


    /* INITIAL CALCULATION */

    calculateExpenses();

})();

</script>

</body>

</html>