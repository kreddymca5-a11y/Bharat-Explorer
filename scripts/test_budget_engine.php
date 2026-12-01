<?php

declare(strict_types=1);

/* Allow CLI execution only */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

require_once __DIR__ . '/../php/db_connection.php';
require_once __DIR__ . '/../php/itinerary_engine.php';
require_once __DIR__ . '/../php/budget_engine.php';

/* Protect original database */

$database = $conn->query(
    'SELECT DATABASE()'
)->fetchColumn();

if ($database !== 'bharat_explorer_ai_test') {
    fwrite(STDERR, "ERROR: Incorrect test database.\n");
    exit(1);
}

function budgetTestMoney(int $paise): string
{
    return 'Rs. ' . number_format($paise / 100, 2);
}

echo "========================================\n";
echo "BHARAT EXPLORER - SMART BUDGET TEST\n";
echo "========================================\n\n";

echo "Database: " . $database . "\n\n";

try {

    /* Find Goa destination */

    $stmt = $conn->prepare(
        "SELECT id
         FROM destinations
         WHERE name = ?
           AND is_active = 1
         ORDER BY id ASC
         LIMIT 1"
    );

    $stmt->execute(['Goa Beaches']);

    $destinationId = $stmt->fetchColumn();

    if (!$destinationId) {
        throw new RuntimeException(
            'Goa destination not found.'
        );
    }

    /* Generate intelligent itinerary */

    $itinerary = generateIntelligentItinerary(
        $conn,
        (int)$destinationId,
        3,
        2,
        1000000,
        'Beach'
    );

    /* Generate smart daily budget */

    $budget = generateSmartDailyBudget(
        $itinerary
    );

    /* Display budget summary */

    echo "Destination: "
        . $itinerary['destination_name'] . "\n";

    echo "Travel days: "
        . $budget['days'] . "\n";

    echo "Travellers: "
        . $budget['travellers'] . "\n";

    echo "Total budget: "
        . budgetTestMoney(
            $budget['budget_paise']
        ) . "\n";

    echo "Accommodation: "
        . budgetTestMoney(
            $budget['total_hotel_paise']
        ) . "\n";

    echo "Food: "
        . budgetTestMoney(
            $budget['total_food_paise']
        ) . "\n";

    echo "Transport: "
        . budgetTestMoney(
            $budget['total_transport_paise']
        ) . "\n";

    echo "Sightseeing: "
        . budgetTestMoney(
            $budget['total_sightseeing_paise']
        ) . "\n";

    echo "Other expenses: "
        . budgetTestMoney(
            $budget['total_other_paise']
        ) . "\n";

    echo "Total planned amount: "
        . budgetTestMoney(
            $budget['total_planned_paise']
        ) . "\n";

    echo "Remaining budget: "
        . budgetTestMoney(
            $budget['remaining_budget_paise']
        ) . "\n";

    echo "Budget utilization: "
        . $budget['budget_utilization']
        . "%\n\n";


    /* Display daily budget */

    foreach ($budget['daily_budget'] as $day) {

        echo "----------------------------------------\n";

        echo "DAY " . $day['day'] . "\n";

        echo "Hotel: "
            . budgetTestMoney(
                $day['hotel_paise']
            ) . "\n";

        echo "Food: "
            . budgetTestMoney(
                $day['food_paise']
            ) . "\n";

        echo "Transport: "
            . budgetTestMoney(
                $day['transport_paise']
            ) . "\n";

        echo "Sightseeing: "
            . budgetTestMoney(
                $day['sightseeing_paise']
            ) . "\n";

        echo "Other: "
            . budgetTestMoney(
                $day['other_paise']
            ) . "\n";

        echo "Daily total: "
            . budgetTestMoney(
                $day['total_paise']
            ) . "\n";

        echo "Per person: "
            . budgetTestMoney(
                $day['per_person_paise']
            ) . "\n\n";
    }


    /* Verify total daily expenses */

    $dailyTotal = array_sum(
        array_column(
            $budget['daily_budget'],
            'total_paise'
        )
    );


    /* Test rounding accuracy */

    $roundingTest = distributeBudgetPaise(
        100001,
        3
    );

    $allocationTest = allocateSmartBudget(
        1000001
    );


    /* Test insufficient destination budget */

    $lowBudgetItinerary =
        generateIntelligentItinerary(
            $conn,
            (int)$destinationId,
            3,
            2,
            500000,
            'Beach'
        );

    $lowBudget = generateSmartDailyBudget(
        $lowBudgetItinerary
    );


    /* Automated verification */

    $checks = [

        'Correct travel duration' =>
            count($budget['daily_budget']) === 3,

        'Correct traveller count' =>
            $budget['travellers'] === 2,

        'Correct accommodation allocation' =>
            $budget['total_hotel_paise'] === 400000,

        'Correct food allocation' =>
            $budget['total_food_paise'] === 250000,

        'Correct transport allocation' =>
            $budget['total_transport_paise'] === 200000,

        'Correct sightseeing expenses' =>
            $budget['total_sightseeing_paise'] === 50000,

        'Correct total planned amount' =>
            $budget['total_planned_paise'] === 900000,

        'Correct remaining budget' =>
            $budget['remaining_budget_paise'] === 100000,

        'Correct budget utilization' =>
            (float)$budget['budget_utilization'] === 90.0,

        'Daily totals match overall total' =>
            $dailyTotal ===
                $budget['total_planned_paise'],

        'Day 1 budget is correct' =>
            $budget['daily_budget'][0]['total_paise']
                === 283335,

        'Day 2 budget is correct' =>
            $budget['daily_budget'][1]['total_paise']
                === 323333,

        'Day 3 budget is correct' =>
            $budget['daily_budget'][2]['total_paise']
                === 293332,

        'Daily budget varies by activity' =>
            count(
                array_unique(
                    array_column(
                        $budget['daily_budget'],
                        'total_paise'
                    )
                )
            ) > 1,

        'Daily rounding preserves money' =>
            array_sum($roundingTest) === 100001,

        'Category rounding preserves money' =>
            array_sum($allocationTest) === 1000001,

        'Insufficient budget detected' =>
            $lowBudget['estimated_shortfall_paise']
                === 460000,

        'Insufficient budget warning generated' =>
            in_array(
                'Your budget is below the estimated destination cost.',
                $lowBudget['warnings'],
                true
            )
    ];


    /* Display test results */

    echo "========================================\n";
    echo "AUTOMATED BUDGET TEST RESULTS\n";
    echo "========================================\n";

    $passed = 0;
    $failed = 0;

    foreach ($checks as $name => $status) {

        if ($status) {

            echo "[PASS] " . $name . "\n";

            $passed++;

        } else {

            echo "[FAIL] " . $name . "\n";

            $failed++;
        }
    }

    echo "\nPassed: " . $passed . "\n";
    echo "Failed: " . $failed . "\n";
    echo "Total: " . count($checks) . "\n";

    if ($failed === 0) {

        echo "\nALL SMART BUDGET TESTS PASSED.\n";

        exit(0);
    }

    echo "\nSOME SMART BUDGET TESTS FAILED.\n";

    exit(1);

} catch (Throwable $e) {

    fwrite(
        STDERR,
        "ERROR: " . $e->getMessage() . "\n"
    );

    exit(1);
}