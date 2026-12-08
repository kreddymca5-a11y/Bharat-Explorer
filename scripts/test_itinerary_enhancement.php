<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

require_once __DIR__ . '/../php/db_connection.php';
require_once __DIR__ . '/../php/itinerary_engine.php';

$database = $conn->query(
    'SELECT DATABASE()'
)->fetchColumn();

if ($database !== 'bharat_explorer_ai_test') {
    exit("Tests must use the test database.\n");
}

$passed = 0;
$failed = 0;

function checkTest(
    string $name,
    bool $condition
): void {

    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "[PASS] $name\n";
    } else {
        $failed++;
        echo "[FAIL] $name\n";
    }
}

echo "========================================\n";
echo "ITINERARY ENHANCEMENT TESTS\n";
echo "========================================\n\n";

$stmt = $conn->prepare(
    "SELECT id
     FROM destinations
     WHERE name = :name
     AND is_active = 1
     LIMIT 1"
);

$stmt->execute([
    ':name' => 'Goa Beaches'
]);

$destinationId = $stmt->fetchColumn();

if (!$destinationId) {
    exit("Goa Beaches destination not found.\n");
}

/* Generate enhanced itinerary */

$plan = generateIntelligentItinerary(
    $conn,
    (int)$destinationId,
    3,
    2,
    1000000,
    ['Beach', 'Historical'],
    12
);

/* Multiple interests */

checkTest(
    'Multiple interests retained',
    $plan['interests'] === ['Beach', 'Historical']
);

checkTest(
    'Correct interest matching',
    $plan['matched_activities'] === 5
);

/* Seasonal suitability */

checkTest(
    'Preferred month retained',
    $plan['travel_month'] === 12
);

checkTest(
    'Correct month name',
    $plan['travel_month_name'] === 'December'
);

checkTest(
    'December matches Goa best season',
    $plan['season_status'] === 'Best season'
);

$outsideSeason = generateIntelligentItinerary(
    $conn,
    (int)$destinationId,
    3,
    2,
    1000000,
    ['Beach', 'Historical'],
    7
);

checkTest(
    'July is outside the listed best season',
    $outsideSeason['season_status']
        === 'Outside best season'
);

/* Activity details */

checkTest(
    'Correct total activity duration',
    $plan['total_activity_duration_minutes'] === 660
);

$activityIds = [];
$detailsValid = true;
$flexibleSlots = 0;
$totalDuration = 0;
$totalCost = 0;

foreach ($plan['itinerary'] as $day) {

    foreach (
        ['morning', 'afternoon', 'evening']
        as $slot
    ) {

        $detail = $day['activity_details'][$slot]
            ?? null;

        if ($detail === null) {
            $flexibleSlots++;
            continue;
        }

        $activityIds[] = $detail['id'];

        $totalDuration += $detail['duration_minutes'];

        $totalCost += $detail['cost_paise'];

        if (
            $detail['name'] !== $day[$slot] ||

            $detail['duration_minutes'] < 1 ||

            $detail['duration_minutes'] > 180 ||

            $detail['cost_paise'] !==
                $detail['cost_per_person_paise'] * 2 ||

            $detail['scheduled_time'] !== ucfirst($slot)
        ) {
            $detailsValid = false;
        }
    }
}

checkTest(
    'Activity details are consistent',
    $detailsValid && count($activityIds) === 6
);

checkTest(
    'No repeated database activities',
    count($activityIds) ===
        count(array_unique($activityIds))
);

checkTest(
    'Flexible activity slots are consistent',
    $flexibleSlots === 3 &&
    $flexibleSlots === $plan['flexible_slots']
);

checkTest(
    'Activity duration totals match',
    $totalDuration ===
        $plan['total_activity_duration_minutes']
);

checkTest(
    'Activity cost totals match',
    $totalCost === $plan['total_activity_cost_paise']
);

/* Smart budget integration */

$allocation = allocateSmartBudget(1000000);

checkTest(
    'Shared budget allocation is correct',
    $plan['activity_budget_paise'] ===
        $allocation['sightseeing']
);

$budget = generateSmartDailyBudget($plan);

checkTest(
    'Correct suggested total expenses',
    $budget['total_planned_paise'] === 900000
);

checkTest(
    'Correct remaining budget',
    $budget['remaining_budget_paise'] === 100000
);

/* Invalid interest validation */

$invalidInterestRejected = false;

try {
    normalizeItineraryInterests(['Invalid']);
} catch (InvalidArgumentException $e) {
    $invalidInterestRejected = true;
}

checkTest(
    'Invalid travel interest rejected',
    $invalidInterestRejected
);

/* Conflicting interest validation */

$conflictingInterestsRejected = false;

try {
    normalizeItineraryInterests(['Any', 'Beach']);
} catch (InvalidArgumentException $e) {
    $conflictingInterestsRejected = true;
}

checkTest(
    'Conflicting travel interests rejected',
    $conflictingInterestsRejected
);

/* Invalid month validation */

$invalidMonthRejected = false;

try {

    generateIntelligentItinerary(
        $conn,
        (int)$destinationId,
        3,
        2,
        1000000,
        ['Beach'],
        13
    );

} catch (InvalidArgumentException $e) {
    $invalidMonthRejected = true;
}

checkTest(
    'Invalid travel month rejected',
    $invalidMonthRejected
);

/* Final results */

echo "\n========================================\n";
echo "ENHANCEMENT TEST RESULTS\n";
echo "========================================\n";

echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total: " . ($passed + $failed) . "\n\n";

if ($failed === 0) {
    echo "ALL ENHANCEMENT TESTS PASSED.\n";
    exit(0);
}

echo "SOME ENHANCEMENT TESTS FAILED.\n";
exit(1);