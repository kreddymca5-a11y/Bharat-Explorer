<?php

declare(strict_types=1);

/* Allow CLI execution only */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

require_once __DIR__ . '/../php/db_connection.php';
require_once __DIR__ . '/../php/itinerary_engine.php';

/* Protect the original database */

$database = $conn->query(
    'SELECT DATABASE()'
)->fetchColumn();

if ($database !== 'bharat_explorer_ai_test') {
    fwrite(STDERR, "ERROR: Incorrect test database.\n");
    exit(1);
}

echo "========================================\n";
echo "BHARAT EXPLORER - ITINERARY ENGINE TEST\n";
echo "========================================\n\n";

echo "Database: " . $database . "\n\n";

function testMoney(int $paise): string
{
    return 'Rs. ' . number_format($paise / 100, 2);
}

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

    /* Generate itinerary */

    $result = generateIntelligentItinerary(
        $conn,
        (int)$destinationId,
        3,
        2,
        1000000,
        'Beach'
    );

    /* Display trip summary */

    echo "Destination: "
        . $result['destination_name'] . "\n";

    echo "Travel days: "
        . $result['days'] . "\n";

    echo "Travellers: "
        . $result['travellers'] . "\n";

    echo "Interest: "
        . $result['interest'] . "\n";

    echo "Total budget: "
        . testMoney($result['budget_paise']) . "\n";

    echo "Estimated trip cost: "
        . (
            $result['estimated_trip_cost_paise'] === null
                ? 'Unknown'
                : testMoney(
                    $result['estimated_trip_cost_paise']
                )
        ) . "\n";

    echo "Activity budget: "
        . testMoney(
            $result['activity_budget_paise']
        ) . "\n";

    echo "Total activity cost: "
        . testMoney(
            $result['total_activity_cost_paise']
        ) . "\n";

    echo "Remaining activity budget: "
        . testMoney(
            $result['remaining_activity_budget_paise']
        ) . "\n";

    echo "Available activities: "
        . $result['available_activities'] . "\n";

    echo "Selected activities: "
        . $result['selected_activities'] . "\n";

    echo "Flexible slots: "
        . $result['flexible_slots'] . "\n\n";

    /* Display daily itinerary */

    foreach ($result['itinerary'] as $day) {

        echo "----------------------------------------\n";

        echo "DAY " . $day['day'] . "\n";

        echo "Morning: "
            . $day['morning'] . "\n";

        echo "Afternoon: "
            . $day['afternoon'] . "\n";

        echo "Evening: "
            . $day['evening'] . "\n";

        echo "Activity cost: "
            . testMoney(
                $day['activity_cost_paise']
            ) . "\n";

        echo "Flexible: "
            . ($day['flexible'] ? 'Yes' : 'No')
            . "\n\n";
    }

    /* Verify daily activity cost totals */

    $dailyTotal = array_sum(
        array_column(
            $result['itinerary'],
            'activity_cost_paise'
        )
    );

    /* Verify expected results */

    $checks = [

        'Correct travel duration' =>
            count($result['itinerary']) === 3,

        'Correct traveller count' =>
            $result['travellers'] === 2,

        'Correct total budget' =>
            $result['budget_paise'] === 1000000,

        'Correct estimated trip cost' =>
            $result['estimated_trip_cost_paise']
                === 960000,

        'Correct activity budget' =>
            $result['activity_budget_paise']
                === 150000,

        'Correct available activities' =>
            $result['available_activities'] === 6,

        'Correct selected activities' =>
            $result['selected_activities'] === 6,

        'Correct flexible slots' =>
            $result['flexible_slots'] === 3,

        'Correct activity cost' =>
            $result['total_activity_cost_paise']
                === 50000,

        'Correct remaining activity budget' =>
            $result['remaining_activity_budget_paise']
                === 100000,

        'Activity costs within allocation' =>
            $result['total_activity_cost_paise']
                <= $result['activity_budget_paise'],

        'Daily activity totals match' =>
            $dailyTotal
                === $result['total_activity_cost_paise']
    ];

    echo "========================================\n";
    echo "AUTOMATED TEST RESULTS\n";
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

        echo "\nALL ITINERARY TESTS PASSED.\n";
        exit(0);

    }

    echo "\nSOME TESTS FAILED.\n";
    exit(1);

} catch (Throwable $e) {

    fwrite(
        STDERR,
        "ERROR: " . $e->getMessage() . "\n"
    );

    exit(1);
}