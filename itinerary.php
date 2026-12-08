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


/* =========================================
   TRAVEL INTERESTS AND MONTHS
========================================= */

$interests = getItineraryInterests();

$months = getItineraryMonths();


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

$selectedInterests = ['Any'];

$travelMonth = 0;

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
   FORMAT ACTIVITY DURATION
========================================= */

function formatActivityDuration(
    int $minutes
): string {

    if ($minutes <= 0) {
        return 'Not estimated';
    }

    $hours = intdiv($minutes, 60);

    $remainingMinutes = $minutes % 60;

    $parts = [];

    if ($hours > 0) {

        $parts[] = $hours .
            ($hours === 1 ? ' hour' : ' hours');
    }

    if ($remainingMinutes > 0) {

        $parts[] = $remainingMinutes .
            ($remainingMinutes === 1
                ? ' minute'
                : ' minutes');
    }

    return implode(' ', $parts);
}


/* =========================================
   GENERATE INTELLIGENT ITINERARY
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Read destination */

    $destinationId = filter_var(

        $_POST['destination_id'] ?? '',

        FILTER_VALIDATE_INT
    );


    /* Read travel duration */

    $days = filter_var(

        $_POST['days'] ?? '',

        FILTER_VALIDATE_INT
    );


    /* Read traveller count */

    $travellers = filter_var(

        $_POST['travellers'] ?? '',

        FILTER_VALIDATE_INT
    );


    /* Read travel budget */

    $budgetInput = is_string(
        $_POST['budget'] ?? null
    )
        ? trim($_POST['budget'])
        : '';


    /* =====================================
       READ MULTIPLE TRAVEL INTERESTS

       No selected checkbox means All Interests.
    ===================================== */

    $submittedInterests =
        $_POST['interests'] ?? ['Any'];

    $interestError = '';

    try {

        if (!is_array($submittedInterests)) {

            throw new InvalidArgumentException(
                'Please select valid travel interests.'
            );
        }

        $selectedInterests =
            normalizeItineraryInterests(
                $submittedInterests
            );

        $interest = implode(
            ', ',
            $selectedInterests
        );

    } catch (InvalidArgumentException $e) {

        $interestError = $e->getMessage();

        $selectedInterests = ['Any'];

        $interest = 'Any';
    }


    /* =====================================
       READ PREFERRED TRAVEL MONTH
    ===================================== */

    $travelMonth = filter_var(

        $_POST['travel_month'] ?? '0',

        FILTER_VALIDATE_INT
    );


    /* Convert budget to integer paise */

    $parsedPaise = rupeesToPaise(
        $budgetInput
    );


    /* Read security token */

    $csrfToken = $_POST['csrf_token'] ?? '';


    /* =====================================
       VALIDATE CSRF TOKEN
    ===================================== */

    if (

        !is_string($csrfToken) ||

        !hash_equals(

            $_SESSION['generate_itinerary_csrf'],

            $csrfToken
        )

    ) {

        http_response_code(403);

        $error =
            'Invalid security token. Refresh the page and try again.';


    /* =====================================
       VALIDATE DESTINATION
    ===================================== */

    } elseif (

        $destinationId === false ||

        $destinationId < 1

    ) {

        $error = 'Please select a destination.';


    /* =====================================
       VALIDATE TRAVEL DURATION
    ===================================== */

    } elseif (

        $days === false ||

        $days < 1 ||

        $days > 15

    ) {

        $error =
            'Travel duration must be between 1 and 15 days.';


    /* =====================================
       VALIDATE TRAVELLER COUNT
    ===================================== */

    } elseif (

        $travellers === false ||

        $travellers < 1 ||

        $travellers > 100

    ) {

        $error =
            'Number of travellers must be between 1 and 100.';


    /* =====================================
       VALIDATE BUDGET
    ===================================== */

    } elseif (

        $parsedPaise === null ||

        $parsedPaise < 50000 ||

        $parsedPaise > 1000000000

    ) {

        $error =
            'Enter a budget between ₹500 and ₹1 crore.';


    /* =====================================
       VALIDATE TRAVEL INTERESTS
    ===================================== */

    } elseif ($interestError !== '') {

        $error = $interestError;


    /* =====================================
       VALIDATE PREFERRED TRAVEL MONTH
    ===================================== */

    } elseif (

        $travelMonth === false ||

        $travelMonth < 0 ||

        $travelMonth > 12

    ) {

        $error =
            'Please select a valid travel month.';

        $travelMonth = 0;


    /* =====================================
       PROCESS VALID TRAVEL PREFERENCES
    ===================================== */

    } else {

        foreach ($destinations as $destination) {

            if (
                (int)$destination['id'] ===
                $destinationId
            ) {

                $selectedDestination =
                    $destination;

                break;
            }
        }


        /* Confirm destination is active */

        if ($selectedDestination === null) {

            $error =
                'Active destination not found.';

        } else {

            try {

                $totalPaise = $parsedPaise;


                /* =================================
                   CALL ENHANCED ITINERARY ENGINE
                ================================= */

                $generatedPlan =
                    generateIntelligentItinerary(

                        $conn,

                        $destinationId,

                        $days,

                        $travellers,

                        $totalPaise,

                        $selectedInterests,

                        $travelMonth
                    );


                /* =================================
                   PRESERVE EXISTING FALLBACK PLANS
                ================================= */

                if (
                    $generatedPlan[
                        'available_activities'
                    ] === 0
                ) {

                    $usingFallback = true;

                    $specificActivities =

                        $activities[
                            $selectedDestination['name']
                        ] ?? [];


                    $generatedPlan[
                        'flexible_slots'
                    ] = 0;


                    foreach (

                        $generatedPlan['itinerary']

                        as $index => &$dayPlan

                    ) {

                        if (
                            isset(
                                $specificActivities[$index]
                            )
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


                        /* Preserve activity names */

                        $dayPlan['morning'] =
                            $items[0];

                        $dayPlan['afternoon'] =
                            $items[1];

                        $dayPlan['evening'] =
                            $items[2];


                        /* =================================
                           FALLBACK ACTIVITY INFORMATION

                           Prices and durations are unknown.
                        ================================= */

                        $dayPlan['activity_details'] = [

                            'morning' => null,

                            'afternoon' => null,

                            'evening' => null
                        ];


                        $dayPlan[
                            'activity_duration_minutes'
                        ] = 0;


                        $dayPlan[
                            'activity_cost_paise'
                        ] = 0;


                        $dayPlan['flexible'] = true;


                        $generatedPlan[
                            'flexible_slots'
                        ] += 3;
                    }

                    unset($dayPlan);
                }


                /* =================================
                   CALL SMART BUDGET ENGINE
                ================================= */

                $smartBudget =
                    generateSmartDailyBudget(
                        $generatedPlan
                    );


                /* Calculate average daily budget */

                $dailyAverage =

                    ($totalPaise / 100) / $days;


                /* Create daily budget map */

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

                    $dayNumber =
                        $dayPlan['day'];


                    $dailyBudget =

                        $dailyBudgetMap[
                            $dayNumber
                        ];


                    $dayPlan['cost_paise'] =

                        $dailyBudget['total_paise'];


                    $dayPlan['budget'] =
                        $dailyBudget;


                    $itinerary[] = $dayPlan;
                }


                /* =================================
                   STORE GENERATED PLAN IN SESSION

                   Preserve the existing save format.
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


                /* =================================
                   GENERATE SECURE SAVE TOKEN
                ================================= */

                $_SESSION['itinerary_csrf'] =

                    bin2hex(random_bytes(32));


                /* Mark itinerary as generated */

                $generated = true;


            } catch (InvalidArgumentException $e) {

                $error = $e->getMessage();

            } catch (Throwable $e) {

                error_log($e->getMessage());

                http_response_code(500);

                $error =
                    'Unable to generate itinerary. Please try again.';
            }
        }
    }
}


/* =========================================
   NORMALIZE MONTH FOR FORM DISPLAY
========================================= */

if (

    !is_int($travelMonth) ||

    $travelMonth < 0 ||

    $travelMonth > 12

) {

    $travelMonth = 0;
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

.button:focus-visible {
    outline: 3px solid #1769aa;
    outline-offset: 3px;
}

.gray-button {
    background: #6c757d;
}

.gray-button:hover {
    background: #565e64;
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
   MULTIPLE TRAVEL INTERESTS
========================================= */

.interest-section {
    min-width: 0;
    margin: 0 0 25px;
    padding: 20px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #f8fafc;
}

.interest-section legend {
    padding: 0 8px;
    color: #173b63;
    font-size: 18px;
    font-weight: bold;
}

.interest-section p {
    margin-top: 0;
}

.interest-grid {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 170px), 1fr));
    gap: 12px;
}

.interest-option {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 13px;
    margin: 0;
    background: white;
    border: 1px solid #dbe4ee;
    border-radius: 8px;
    cursor: pointer;
    transition:
        background 0.2s,
        border-color 0.2s;
}

.interest-option:hover {
    background: #eef5fc;
    border-color: #1769aa;
}

.interest-option input[type="checkbox"] {
    width: 18px;
    height: 18px;
    padding: 0;
    margin: 0;
    flex-shrink: 0;
    accent-color: #1769aa;
    cursor: pointer;
}

.interest-option:has(input:checked) {
    background: #e7f1ff;
    border-color: #1769aa;
}

.interest-option span {
    font-size: 14px;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.interest-help {
    margin-top: 15px;
    margin-bottom: 0;
    font-size: 13px;
    color: #64748b;
}


/* =========================================
   SEASONAL SUITABILITY
========================================= */

.season-card {
    padding: 20px;
    margin-top: 20px;
    border-radius: 9px;
    border-left: 5px solid #1769aa;
    background: #e7f1ff;
    color: #084298;
    line-height: 1.7;
}

.season-card h3 {
    margin-top: 0;
    margin-bottom: 12px;
    color: inherit;
}

.season-card p {
    margin: 8px 0;
}

.season-good {
    background: #e8f5e9;
    border-left-color: #198754;
    color: #146c43;
}

.season-warning {
    background: #fff3cd;
    border-left-color: #e0a800;
    color: #664d03;
}

.season-neutral {
    background: #eef4fa;
    border-left-color: #1769aa;
    color: #173b63;
}

.season-note {
    font-size: 13px;
    margin-top: 12px;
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


/* =========================================
   DETAILED ACTIVITY INFORMATION
========================================= */

.activity-name {
    font-size: 17px;
    font-weight: bold;
    color: #173b63;
    overflow-wrap: anywhere;
}

.activity-description {
    margin-top: 10px !important;
    color: #475569;
    font-size: 14px;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.activity-details {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(min(100%, 150px), 1fr));
    gap: 10px;
    margin-top: 15px;
}

.activity-detail {
    padding: 12px;
    border: 1px solid #dbe4ee;
    border-radius: 7px;
    background: white;
    overflow-wrap: anywhere;
}

.activity-detail-label {
    display: block;
    margin-bottom: 6px;
    font-size: 12px;
    font-weight: bold;
    color: #64748b;
}

.activity-detail strong {
    font-size: 15px;
    color: #173b63;
}

.interest-match {
    display: inline-block;
    padding: 6px 10px;
    margin-top: 12px;
    border-radius: 6px;
    background: #e8f5e9;
    color: #146c43;
    font-size: 13px;
    font-weight: bold;
}

.flexible-label {
    display: inline-block;
    padding: 6px 10px;
    margin-top: 12px;
    border-radius: 6px;
    background: #fff3cd;
    color: #664d03;
    font-size: 13px;
    font-weight: bold;
}

.activity-unknown {
    margin-top: 10px !important;
    font-size: 13px;
    color: #64748b;
}


/* =========================================
   DAILY ACTIVITY DURATION
========================================= */

.daily-duration {
    padding: 14px 16px;
    margin-bottom: 15px;
    border-radius: 7px;
    background: #e7f1ff;
    color: #084298;
    line-height: 1.7;
}

.daily-duration strong {
    color: #173b63;
}


/* =========================================
   DAILY BUDGET AND EXPENSE ESTIMATOR
========================================= */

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
   TABLET RESPONSIVE DESIGN
========================================= */

@media (max-width: 900px) {

    .container {
        margin: 20px auto;
        padding: 15px;
    }

    .summary-card {
        padding: 20px;
    }

    .interest-grid {
        grid-template-columns:
            repeat(auto-fit, minmax(min(100%, 150px), 1fr));
    }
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

    header {
        padding: 25px 15px;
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

    .interest-section {
        padding: 15px;
    }

    .interest-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }

    .interest-option {
        padding: 10px;
        gap: 8px;
    }

    .interest-option span {
        font-size: 13px;
    }

    .activity-details {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .activity {
        padding: 14px;
    }

    .activity-detail {
        padding: 10px;
    }

    .day-header {
        padding: 16px 18px;
        font-size: 18px;
    }

    th,
    td {
        padding: 10px;
        font-size: 13px;
    }

    .season-card {
        padding: 15px;
    }
}


/* =========================================
   SMALL MOBILE SCREENS
========================================= */

@media (max-width: 360px) {

    .interest-grid,
    .activity-details {
        grid-template-columns: 1fr;
    }
}


/* =========================================
   REDUCED MOTION
========================================= */

@media (prefers-reduced-motion: reduce) {

    .progress-fill,
    .interest-option {
        transition: none;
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

    .activity,
    .activity-detail,
    .season-card,
    .daily-duration {
        background: white;
        color: black;
        break-inside: avoid;
    }

    .interest-match,
    .flexible-label {
        background: white;
        color: black;
        border: 1px solid #ddd;
    }

    .progress-track {
        display: none;
    }

    .table-wrapper {
        overflow: visible;
    }

    .day-card {
        overflow: visible;
        break-inside: auto;
    }

    .expense-estimator {
        break-inside: avoid;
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
        Personalized activities, seasonal recommendations
        and smart daily budget planning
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
        number of travellers, preferred travel month,
        interests and total budget.
    </p>


    <!-- DISPLAY VALIDATION ERRORS -->

    <?php if ($error !== ''): ?>

        <div class="error" role="alert">

            <?= escapeHtml($error) ?>

        </div>

    <?php endif; ?>


    <!-- GENERATE ITINERARY FORM -->

    <form method="POST" action="itinerary.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapeHtml(
                $_SESSION['generate_itinerary_csrf']
            ) ?>"
        >


        <div class="form-grid">


            <!-- =================================
                 DESTINATION
            ================================= -->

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


                    <?php foreach (
                        $destinations as $destination
                    ): ?>

                        <option

                            value="<?=
                                (int)$destination['id']
                            ?>"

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


            <!-- =================================
                 TRAVEL DAYS
            ================================= -->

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

                <p class="small-text">

                    Choose between 1 and 15 days.

                </p>

            </div>


            <!-- =================================
                 NUMBER OF TRAVELLERS
            ================================= -->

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


            <!-- =================================
                 TOTAL TRAVEL BUDGET
            ================================= -->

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


            <!-- =================================
                 PREFERRED TRAVEL MONTH
            ================================= -->

            <div>

                <label for="travel_month">

                    Preferred Travel Month

                </label>

                <select
                    name="travel_month"
                    id="travel_month"
                    required
                >

                    <?php foreach (
                        $months as $monthNumber => $monthName
                    ): ?>

                        <option

                            value="<?= (int)$monthNumber ?>"

                            <?= $travelMonth ===
                                (int)$monthNumber
                                ? 'selected'
                                : '' ?>

                        >

                            <?= escapeHtml($monthName) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <p class="small-text">

                    Compare your preferred month with
                    the destination's listed best season.

                </p>

            </div>

        </div>


        <!-- =====================================
             MULTIPLE TRAVEL INTERESTS
        ===================================== -->

        <fieldset class="interest-section">

            <legend>

                🎯 Select Your Travel Interests

            </legend>

            <p>

                Choose one or more interests to
                personalize your suggested activities.

            </p>


            <div class="interest-grid">

                <?php foreach (
                    $interests as $item
                ): ?>

                    <?php

                    /*
                     * All Interests is represented by
                     * leaving every checkbox unchecked.
                     */

                    if ($item === 'Any') {
                        continue;
                    }

                    ?>

                    <label class="interest-option">

                        <input

                            type="checkbox"

                            name="interests[]"

                            value="<?= escapeHtml($item) ?>"

                            <?= in_array(
                                $item,
                                $selectedInterests,
                                true
                            )
                                ? 'checked'
                                : '' ?>

                        >

                        <span>

                            <?= escapeHtml($item) ?>

                        </span>

                    </label>

                <?php endforeach; ?>

            </div>


            <p class="interest-help">

                Leave all checkboxes unchecked to
                generate an itinerary for All Interests.

                Selected interests are used to prioritize
                activities, but other suitable activities
                may also be included.

            </p>

        </fieldset>


        <!-- =====================================
             FORM ACTIONS
        ===================================== -->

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


<!-- =========================================
     DISPLAY GENERATED ITINERARY
========================================= -->

<?php if ($generated): ?>


<!-- =========================================
     TRIP SUMMARY
========================================= -->

<section class="summary-grid">


    <!-- DESTINATION -->

    <div class="summary-card">

        <h3>📍 Destination</h3>

        <strong>

            <?= escapeHtml(
                $selectedDestination['name']
            ) ?>

        </strong>

    </div>


    <!-- TRAVEL DURATION -->

    <div class="summary-card">

        <h3>📅 Travel Duration</h3>

        <strong>

            <?= (int)$days ?>

            <?= $days === 1 ? 'Day' : 'Days' ?>

        </strong>

    </div>


    <!-- TRAVELLERS -->

    <div class="summary-card">

        <h3>👥 Travellers</h3>

        <strong>

            <?= (int)$travellers ?>

        </strong>

    </div>


    <!-- SELECTED TRAVEL INTERESTS -->

    <div class="summary-card">

        <h3>🎯 Travel Interests</h3>

        <strong>

            <?= $interest === 'Any'

                ? 'All Interests'

                : escapeHtml($interest)

            ?>

        </strong>

    </div>


    <!-- PREFERRED TRAVEL MONTH -->

    <div class="summary-card">

        <h3>🗓️ Preferred Travel Month</h3>

        <strong>

            <?= escapeHtml(
                $generatedPlan['travel_month_name']
            ) ?>

        </strong>

    </div>


    <!-- SEASONAL SUITABILITY -->

    <div class="summary-card">

        <h3>🌤️ Seasonal Suitability</h3>

        <strong class="<?php

            if (
                $generatedPlan['season_status']
                === 'Best season'
            ) {

                echo 'green-text';

            } elseif (
                $generatedPlan['season_status']
                === 'Outside best season'
            ) {

                echo 'red-text';
            }

        ?>">

            <?= escapeHtml(
                $generatedPlan['season_status']
            ) ?>

        </strong>

    </div>


    <!-- TOTAL BUDGET -->

    <div class="summary-card">

        <h3>💰 Total Budget</h3>

        <strong>

            ₹<?= formatPaise($totalPaise) ?>

        </strong>

    </div>


    <!-- AVERAGE DAILY BUDGET -->

    <div class="summary-card">

        <h3>💵 Average Daily Budget</h3>

        <strong>

            ₹<?= number_format(
                $dailyAverage,
                2
            ) ?>

        </strong>

    </div>


    <!-- SUGGESTED PLANNED AMOUNT -->

    <div class="summary-card">

        <h3>📊 Suggested Planned Amount</h3>

        <strong>

            ₹<?= formatPaise(
                $smartBudget['total_planned_paise']
            ) ?>

        </strong>

    </div>


    <!-- SUGGESTED REMAINING BUDGET -->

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


    <!-- DESTINATION DESCRIPTION -->

    <p>

        <?= escapeHtml(
            $selectedDestination['description']
        ) ?>

    </p>


    <!-- DESTINATION CATEGORY -->

    <p>

        <strong>Category:</strong>

        <?= escapeHtml(
            $selectedDestination['category']
            ?: 'Not specified'
        ) ?>

    </p>


    <!-- BEST TRAVEL SEASON -->

    <p>

        <strong>Best Season:</strong>

        <?= escapeHtml(
            $selectedDestination['best_season']
            ?: 'Not specified'
        ) ?>

    </p>


    <!-- ESTIMATED DAILY COST -->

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


    <!-- =====================================
         SEASONAL SUITABILITY ANALYSIS
    ===================================== -->

    <?php

    $seasonClass = 'season-neutral';

    $seasonStatus =
        $generatedPlan['season_status'];


    if ($seasonStatus === 'Best season') {

        $seasonClass = 'season-good';

    } elseif (
        $seasonStatus === 'Outside best season'
    ) {

        $seasonClass = 'season-warning';
    }

    ?>


    <div class="season-card <?=
        escapeHtml($seasonClass)
    ?>">

        <h3>

            🌤️ Seasonal Travel Suitability

        </h3>


        <p>

            <strong>

                Preferred Travel Month:

            </strong>

            <?= escapeHtml(
                $generatedPlan['travel_month_name']
            ) ?>

        </p>


        <p>

            <strong>

                Listed Best Travel Season:

            </strong>

            <?= escapeHtml(

                $generatedPlan['best_season']

                ?: 'Not available'

            ) ?>

        </p>


        <p>

            <strong>

                Seasonal Status:

            </strong>

            <?= escapeHtml(
                $generatedPlan['season_status']
            ) ?>

        </p>


        <p>

            <?= escapeHtml(
                $generatedPlan['season_reason']
            ) ?>

        </p>


        <?php if (
            $seasonStatus === 'Outside best season'
        ): ?>

            <p>

                Consider checking local conditions
                and attraction availability before
                finalizing your travel dates.

            </p>

        <?php endif; ?>


        <p class="season-note">

            Seasonal suitability is calculated using
            stored destination information.

            It is not a live weather forecast and
            does not guarantee suitable conditions
            for individual activities.

        </p>

    </div>

</section>


<!-- =========================================
     INTELLIGENT PLANNING SUMMARY
========================================= -->

<section class="panel">

    <h2>🤖 Intelligent Planning Summary</h2>

    <p>

        Activities are selected using your travel
        preferences, available database records
        and sightseeing budget.

    </p>


    <div class="summary-grid">


        <!-- AVAILABLE DATABASE ACTIVITIES -->

        <div class="summary-card">

            <h3>

                Available Database Activities

            </h3>

            <strong>

                <?= (int)$generatedPlan[
                    'available_activities'
                ] ?>

            </strong>

        </div>


        <!-- SELECTED DATABASE ACTIVITIES -->

        <div class="summary-card">

            <h3>

                Selected Database Activities

            </h3>

            <strong>

                <?= (int)$generatedPlan[
                    'selected_activities'
                ] ?>

            </strong>

        </div>


        <!-- INTEREST MATCHED ACTIVITIES -->

        <div class="summary-card">

            <h3>

                Interest-Matched Activities

            </h3>


            <?php if (
                in_array(
                    'Any',
                    $selectedInterests,
                    true
                )
            ): ?>

                <strong>

                    All Interests

                </strong>

                <p class="small-text">

                    No specific interest selected.

                </p>

            <?php else: ?>

                <strong class="green-text">

                    <?= (int)$generatedPlan[
                        'matched_activities'
                    ] ?>

                    /

                    <?= (int)$generatedPlan[
                        'selected_activities'
                    ] ?>

                </strong>

                <p class="small-text">

                    Selected database activities
                    matching your interests.

                </p>

            <?php endif; ?>

        </div>


        <!-- TOTAL KNOWN ACTIVITY DURATION -->

        <div class="summary-card">

            <h3>

                Total Known Activity Duration

            </h3>

            <strong>

                <?= escapeHtml(

                    formatActivityDuration(

                        (int)$generatedPlan[
                            'total_activity_duration_minutes'
                        ]
                    )

                ) ?>

            </strong>

            <p class="small-text">

                Excludes flexible activities,
                transport and waiting time.

            </p>

        </div>


        <!-- FLEXIBLE OR UNPRICED SLOTS -->

        <div class="summary-card">

            <h3>

                Flexible / Unpriced Slots

            </h3>

            <strong>

                <?= (int)$generatedPlan[
                    'flexible_slots'
                ] ?>

            </strong>

        </div>


        <!-- KNOWN ACTIVITY COSTS -->

        <div class="summary-card">

            <h3>

                Known Activity Costs

            </h3>

            <strong>

                <?php if (

                    $generatedPlan[
                        'selected_activities'
                    ] > 0

                ): ?>

                    ₹<?= formatPaise(

                        $generatedPlan[
                            'total_activity_cost_paise'
                        ]

                    ) ?>

                <?php else: ?>

                    Not estimated

                <?php endif; ?>

            </strong>

            <p class="small-text">

                Combined known costs for all travellers.

            </p>

        </div>


        <!-- ACTIVITY BUDGET -->

        <div class="summary-card">

            <h3>

                Allocated Sightseeing Budget

            </h3>

            <strong>

                ₹<?= formatPaise(

                    $generatedPlan[
                        'activity_budget_paise'
                    ]

                ) ?>

            </strong>

        </div>


        <!-- REMAINING ACTIVITY BUDGET -->

        <div class="summary-card">

            <h3>

                Remaining Sightseeing Allocation

            </h3>

            <strong class="green-text">

                ₹<?= formatPaise(

                    $generatedPlan[
                        'remaining_activity_budget_paise'
                    ]

                ) ?>

            </strong>

            <p class="small-text">

                Before additional flexible activity costs.

            </p>

        </div>

    </div>


    <!-- =====================================
         FALLBACK INFORMATION
    ===================================== -->

    <?php if ($usingFallback): ?>

        <div class="notice">

            <strong>

                Flexible Destination Suggestions

            </strong>

            <p>

                This destination does not currently
                have active database activity records.

                Existing destination-specific suggestions
                or flexible alternatives have been used.

            </p>

            <p>

                Activity prices and durations are
                unknown, and these suggestions are
                not ranked by travel interest.

            </p>

        </div>

    <?php else: ?>

        <div class="info">

            <strong>

                How Intelligent Planning Works

            </strong>

            <p>

                Activities are selected using your
                travel interests, preferred visiting
                time, activity priority, duration
                limits and available sightseeing budget.

            </p>

            <p>

                Selected database activities are
                not repeated.

                Activities matching your selected
                interests receive additional priority.

            </p>

            <p>

                Other suitable activities may be
                included when they fit the available
                time slots and budget.

            </p>

        </div>

    <?php endif; ?>


    <!-- ADDITIONAL PLANNING INFORMATION -->

    <?php if (
        $generatedPlan['flexible_slots'] > 0
    ): ?>

        <div class="notice">

            Some itinerary slots contain flexible
            suggestions with unknown costs or durations.

            Confirm their availability and estimated
            expenses before travelling.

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

        <?php if (
            $generatedPlan['selected_activities'] > 0
        ): ?>

            ₹<?= formatPaise(
                $smartBudget[
                    'total_sightseeing_paise'
                ]
            ) ?>

        <?php else: ?>

            Not estimated

        <?php endif; ?>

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


    <!-- BUDGET PROGRESS BAR -->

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


    <!-- =====================================
         INSUFFICIENT BUDGET WARNING
    ===================================== -->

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


    <!-- SMART BUDGET WARNINGS -->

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
        reference estimate.

        It is not added again to the suggested
        daily expenses.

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


<p>

    Explore your suggested morning, afternoon
    and evening activities for each travel day.

    Known activity costs and durations are
    displayed wherever database information
    is available.

</p>


<?php foreach ($itinerary as $day): ?>


<section class="day-card">


    <!-- =====================================
         DAY HEADER
    ===================================== -->

    <div class="day-header">

        Day <?= (int)$day['day'] ?>

        <?= $day['flexible']

            ? '— Includes Flexible Suggestions'

            : ''

        ?>

    </div>


    <div class="day-content">


        <!-- =================================
             FLEXIBLE ACTIVITY WARNING
        ================================= -->

        <?php if ($day['flexible']): ?>

            <div class="notice">

                This day includes activities with
                unknown prices or flexible suggestions.

                Confirm their availability, duration
                and costs before travelling.

            </div>

            <br>

        <?php endif; ?>


        <!-- =================================
             ACTIVITY TIME SLOTS
        ================================= -->

        <?php

        $activitySlots = [

            'morning' => '🌅 Morning',

            'afternoon' => '☀️ Afternoon',

            'evening' => '🌇 Evening'
        ];

        ?>


        <?php foreach (

            $activitySlots

            as $slot => $slotLabel

        ): ?>


            <?php

            $activityDetails =

                $day['activity_details'][$slot]

                ?? null;

            ?>


            <div class="activity <?=
                escapeHtml($slot)
            ?>">


                <!-- ACTIVITY TIME -->

                <h3>

                    <?= escapeHtml($slotLabel) ?>

                </h3>


                <!-- ACTIVITY NAME -->

                <p class="activity-name">

                    <?= escapeHtml(
                        $day[$slot]
                    ) ?>

                </p>


                <!-- =========================
                     DATABASE ACTIVITY DETAILS
                ========================= -->

                <?php if (
                    is_array($activityDetails)
                ): ?>


                    <!-- ACTIVITY DESCRIPTION -->

                    <?php if (

                        trim(
                            (string)(
                                $activityDetails[
                                    'description'
                                ] ?? ''
                            )
                        ) !== ''

                    ): ?>

                        <p class="activity-description">

                            <?= escapeHtml(
                                $activityDetails[
                                    'description'
                                ]
                            ) ?>

                        </p>

                    <?php endif; ?>


                    <div class="activity-details">


                        <!-- ACTIVITY CATEGORY -->

                        <div class="activity-detail">

                            <span class="activity-detail-label">

                                Activity Category

                            </span>

                            <strong>

                                <?= escapeHtml(
                                    $activityDetails[
                                        'category'
                                    ]
                                ) ?>

                            </strong>

                        </div>


                        <!-- ESTIMATED DURATION -->

                        <div class="activity-detail">

                            <span class="activity-detail-label">

                                Estimated Duration

                            </span>

                            <strong>

                                <?= escapeHtml(

                                    formatActivityDuration(

                                        (int)$activityDetails[
                                            'duration_minutes'
                                        ]

                                    )

                                ) ?>

                            </strong>

                        </div>


                        <!-- COST PER PERSON -->

                        <div class="activity-detail">

                            <span class="activity-detail-label">

                                Estimated Cost Per Person

                            </span>

                            <strong>

                                <?php if (

                                    $activityDetails[
                                        'cost_per_person_paise'
                                    ] === 0

                                ): ?>

                                    ₹0.00

                                <?php else: ?>

                                    ₹<?= formatPaise(

                                        $activityDetails[
                                            'cost_per_person_paise'
                                        ]

                                    ) ?>

                                <?php endif; ?>

                            </strong>

                        </div>


                        <!-- TOTAL GROUP ACTIVITY COST -->

                        <div class="activity-detail">

                            <span class="activity-detail-label">

                                Total Group Cost

                            </span>

                            <strong>

                                ₹<?= formatPaise(

                                    $activityDetails[
                                        'cost_paise'
                                    ]

                                ) ?>

                            </strong>

                        </div>


                        <!-- PREFERRED VISITING TIME -->

                        <div class="activity-detail">

                            <span class="activity-detail-label">

                                Preferred Visiting Time

                            </span>

                            <strong>

                                <?= escapeHtml(

                                    $activityDetails[
                                        'preferred_time'
                                    ]

                                ) ?>

                            </strong>

                        </div>


                        <!-- SCHEDULED TIME -->

                        <div class="activity-detail">

                            <span class="activity-detail-label">

                                Scheduled Time

                            </span>

                            <strong>

                                <?= escapeHtml(

                                    $activityDetails[
                                        'scheduled_time'
                                    ]

                                ) ?>

                            </strong>

                        </div>

                    </div>


                    <!-- INTEREST MATCH INDICATOR -->

                    <?php if (

                        !empty(
                            $activityDetails[
                                'matches_interest'
                            ]
                        )

                    ): ?>

                        <span class="interest-match">

                            ✓ Matches Your Travel Interests

                        </span>

                    <?php endif; ?>


                    <!-- ZERO COST INFORMATION -->

                    <?php if (

                        $activityDetails[
                            'cost_paise'
                        ] === 0

                    ): ?>

                        <p class="activity-unknown">

                            Listed activity cost is ₹0.00
                            in the database.

                            Additional expenses may apply.

                        </p>

                    <?php endif; ?>


                <?php else: ?>


                    <!-- =========================
                         FLEXIBLE ACTIVITY DETAILS
                    ========================= -->

                    <span class="flexible-label">

                        Flexible Suggestion

                    </span>

                    <div class="activity-details">


                        <div class="activity-detail">

                            <span class="activity-detail-label">

                                Estimated Duration

                            </span>

                            <strong>

                                Not estimated

                            </strong>

                        </div>


                        <div class="activity-detail">

                            <span class="activity-detail-label">

                                Estimated Cost

                            </span>

                            <strong>

                                Not estimated

                            </strong>

                        </div>

                    </div>


                    <p class="activity-unknown">

                        This suggestion does not have
                        verified activity cost or duration
                        information.

                        Check availability and prices
                        before including it in your
                        final travel plan.

                    </p>


                <?php endif; ?>

            </div>


        <?php endforeach; ?>


        <!-- =================================
             TOTAL DAILY ACTIVITY DURATION
        ================================= -->

        <div class="daily-duration">

            <strong>

                ⏱️ Total Known Activity Duration:

            </strong>

            <?= escapeHtml(

                formatActivityDuration(

                    (int)$day[
                        'activity_duration_minutes'
                    ]

                )

            ) ?>


            <p class="small-text">

                Excludes travel between attractions,
                waiting time and flexible activities
                with unknown durations.

            </p>

        </div>


        <!-- =================================
             SMART DAILY BUDGET
        ================================= -->

        <div class="daily-cost">


            Suggested Daily Budget:

            ₹<?= formatPaise(
                $day['cost_paise']
            ) ?>


            <br>


            Known Activity Costs:

            <?php

            $hasKnownActivities = false;

            foreach (

                $day['activity_details'] ?? []

                as $detail

            ) {

                if (is_array($detail)) {

                    $hasKnownActivities = true;

                    break;
                }
            }

            ?>


            <?php if ($hasKnownActivities): ?>

                ₹<?= formatPaise(
                    $day['activity_cost_paise']
                ) ?>

            <?php else: ?>

                Not estimated

            <?php endif; ?>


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
                filled in.

                You can edit them according to your
                expected expenses.

            </p>


            <div class="form-grid">


                <?php foreach (

                    $expenseFields

                    as $key => $label

                ): ?>


                    <?php

                    $suggestedPaise =

                        $day['budget'][
                            $key . '_paise'
                        ];


                    $suggestedValue =

                        decimalPaise(
                            $suggestedPaise
                        );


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

                            data-day="<?=
                                (int)$day['day']
                            ?>"

                            data-suggested="<?=
                                escapeHtml(
                                    $suggestedValue
                                )
                            ?>"

                            min="0"

                            max="10000000"

                            step="0.01"

                            value="<?=
                                escapeHtml(
                                    $suggestedValue
                                )
                            ?>"

                            placeholder="Not estimated"

                        >


                        <?php if (

                            $key === 'sightseeing' &&

                            $day['flexible']

                        ): ?>

                            <p class="small-text">

                                Add any additional costs
                                for flexible activities.

                            </p>

                        <?php endif; ?>


                    </div>


                <?php endforeach; ?>


            </div>


            <!-- ESTIMATED DAILY TOTAL -->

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


    <!-- LIVE BUDGET PROGRESS BAR -->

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


    <!-- RESTORE SUGGESTED EXPENSES -->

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
        expenses.

        Add these costs before saving your itinerary.

    </div>

</section>


<!-- =========================================
     TRAVEL BUDGET BREAKDOWN
========================================= -->

<section class="panel">


    <h2>

        📊 Smart Travel Budget Breakdown

    </h2>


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


                        <!-- CATEGORY NAME -->

                        <td>

                            <?= escapeHtml(

                                $expenseFields[$key]

                            ) ?>

                        </td>


                        <!-- ALLOCATION PERCENTAGE -->

                        <td>

                            <?= (int)$percentage ?>%

                        </td>


                        <!-- ALLOCATED CATEGORY BUDGET -->

                        <td>

                            ₹<?= formatPaise(

                                $smartBudget[
                                    'category_allocation'
                                ][$key]

                            ) ?>

                        </td>


                        <!-- SUGGESTED CATEGORY AMOUNT -->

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


                <!-- TOTAL BUDGET ROW -->

                <tr class="total-row">

                    <td>

                        Total

                    </td>

                    <td>

                        100%

                    </td>

                    <td>

                        ₹<?= formatPaise(
                            $totalPaise
                        ) ?>

                    </td>

                    <td>

                        ₹<?= formatPaise(

                            $smartBudget[
                                'total_planned_paise'
                            ]

                        ) ?>

                    </td>

                </tr>


                <!-- REMAINING BUDGET ROW -->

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


    <!-- =====================================
         BUDGET CALCULATION INFORMATION
    ===================================== -->

    <div class="info">

        <strong>

            Budget Note:

        </strong>

        Category allocations and daily totals
        are calculated using integer paise.

        Per-person amounts are approximate.

        Accommodation is allocated across travel
        days rather than confirmed hotel nights.

        Unknown flexible activity costs are not
        included in the suggested activity totals.

    </div>


    <!-- =====================================
         TRAVEL PLANNING DISCLAIMER
    ===================================== -->

    <div class="notice">

        <strong>

            Travel Note:

        </strong>

        This is a suggested itinerary, not a
        confirmed booking or verified quotation.

        Check opening hours, travel times,
        activity prices and availability
        before travelling.

        Travel to and from the destination
        may require additional expenses.

        Seasonal recommendations are based on
        stored destination information and do
        not represent live weather conditions.

    </div>


</section>
<!-- =========================================
     SAVE AND PRINT ITINERARY
========================================= -->

<section class="panel no-print">

    <h2>

        📄 Your Travel Plan Is Ready

    </h2>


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


        <!-- SECURE SAVE TOKEN -->

        <input

            type="hidden"

            name="csrf_token"

            value="<?= escapeHtml(

                $_SESSION['itinerary_csrf']

            ) ?>"

        >


        <!-- ACTION BUTTONS -->

        <div class="actions">


            <!-- SAVE ITINERARY -->

            <button

                type="submit"

                class="button green-button"

            >

                💾 Save Itinerary

            </button>


            <!-- PRINT ITINERARY -->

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


            <!-- SAVED ITINERARIES -->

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


    /* =====================================
       FIND EXPENSE SUMMARY
    ===================================== */

    const summary = document.getElementById(

        'expense-summary'

    );


    if (!summary) {

        return;
    }


    /* =====================================
       GET EXPENSE INPUTS
    ===================================== */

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


        /* =================================
           PROCESS EACH EXPENSE INPUT
        ================================= */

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


            /* =================================
               VALIDATE EXPENSE AMOUNT
            ================================= */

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


            /* =================================
               REJECT INVALID EXPENSE VALUES
            ================================= */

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


            /* Add valid expense amounts */

            dailyTotals[day] += paise;


            dailyCounts[day]++;


            total += paise;


            count++;

        });


        /* =================================
           UPDATE DAILY EXPENSE TOTALS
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


        /* =================================
           GET SUMMARY ELEMENTS
        ================================= */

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
           HANDLE INVALID EXPENSE INPUT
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
           CALCULATE TOTAL EXPENSES
        ================================= */

        getElement(

            'estimated-total'

        ).textContent = formatMoney(total);


        /* =================================
           CALCULATE REMAINING BUDGET
        ================================= */

        const balance = budget - total;


        const utilization =

            (total / budget) * 100;


        /* =================================
           UPDATE BUDGET UTILIZATION
        ================================= */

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


            /* =============================
               WITHIN BUDGET
            ============================= */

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


    /* =====================================
       INITIAL EXPENSE CALCULATION
    ===================================== */

    calculateExpenses();


})();

</script>


</body>

</html>