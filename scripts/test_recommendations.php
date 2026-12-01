<?php

declare(strict_types=1);

// Allow command-line execution only
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Access denied.");
}

require_once __DIR__ . '/../php/db_connection.php';
require_once __DIR__ . '/../php/recommendation_engine.php';

try {

    // Verify test database
    $database = $conn->query(
        "SELECT DATABASE()"
    )->fetchColumn();

    if ($database !== "bharat_explorer_ai_test") {
        echo "ERROR: Incorrect database!" . PHP_EOL;
        exit(1);
    }

    // Sample user preferences
    $budget = 10000;
    $days = 3;
    $travellers = 2;
    $interest = "Beach";

    echo "BHARAT EXPLORER - TRAVEL RECOMMENDATIONS"
        . PHP_EOL;

    echo str_repeat("=", 45) . PHP_EOL;

    echo "Budget: Rs. " . $budget . PHP_EOL;
    echo "Days: " . $days . PHP_EOL;
    echo "Travellers: " . $travellers . PHP_EOL;
    echo "Interest: " . $interest . PHP_EOL;

    echo str_repeat("-", 45) . PHP_EOL;

    // Get recommendations
    $results = getTravelRecommendations(
        $conn,
        $budget,
        $days,
        $travellers,
        $interest
    );

    echo "Total recommendations: "
        . count($results) . PHP_EOL;

    foreach ($results as $index => $destination) {

        echo PHP_EOL;

        echo ($index + 1) . ". "
            . $destination["name"] . PHP_EOL;

        echo "State: "
            . $destination["state"] . PHP_EOL;

        echo "Daily cost per person: Rs. "
            . number_format(
                $destination["daily_cost"], 2
            ) . PHP_EOL;

        echo "Total estimated cost: Rs. "
            . number_format(
                $destination["total_cost"], 2
            ) . PHP_EOL;

        echo "Remaining budget: Rs. "
            . number_format(
                $destination["remaining_budget"], 2
            ) . PHP_EOL;

        echo "Budget utilization: "
            . $destination["budget_utilization"]
            . "%" . PHP_EOL;

        echo "Best season: "
            . $destination["best_season"] . PHP_EOL;

        echo str_repeat("-", 45) . PHP_EOL;
    }

    // Verify expected results
    $expected = [
        ["Mangalore", 7200, 2800],
        ["Gokarna", 8400, 1600],
        ["Goa Beaches", 9600, 400]
    ];

    $actual = [];

    foreach ($results as $destination) {
        $actual[] = [
            $destination["name"],
            (int) round($destination["total_cost"] * 100),
            (int) round($destination["remaining_budget"] * 100)
        ];
    }

    foreach ($expected as &$item) {
        $item[1] *= 100;
        $item[2] *= 100;
    }

    unset($item);

    if ($actual === $expected) {
        echo PHP_EOL;
        echo "TEST PASSED: Recommendations are correct!"
            . PHP_EOL;
    } else {
        echo PHP_EOL;
        echo "TEST FAILED: Unexpected recommendations."
            . PHP_EOL;
        exit(1);
    }

} catch (Throwable $e) {

    echo "ERROR: " . $e->getMessage() . PHP_EOL;
    exit(1);
}