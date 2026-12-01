<?php

declare(strict_types=1);

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Access denied.");
}

require_once __DIR__ . '/../php/db_connection.php';
require_once __DIR__ . '/../php/recommendation_engine.php';

// Verify test database
$database = $conn->query(
    "SELECT DATABASE()"
)->fetchColumn();

if ($database !== "bharat_explorer_ai_test") {
    echo "ERROR: Incorrect test database." . PHP_EOL;
    echo "Expected: bharat_explorer_ai_test" . PHP_EOL;
    exit(1);
}

$passed = 0;
$failed = 0;

function checkTest(
    string $name,
    bool $condition
): void {

    global $passed, $failed;

    if ($condition) {
        echo "[PASS] " . $name . PHP_EOL;
        $passed++;
    } else {
        echo "[FAIL] " . $name . PHP_EOL;
        $failed++;
    }
}

echo "BHARAT EXPLORER - VALIDATION TESTS" . PHP_EOL;
echo str_repeat("=", 45) . PHP_EOL;

// Test 1: Normal budget
$results = getTravelRecommendations(
    $conn, 10000, 3, 2, "Beach"
);

checkTest(
    "Normal budget",
    count($results) === 3
);

// Test 2: Limited budget
$results = getTravelRecommendations(
    $conn, 8000, 3, 2, "Beach"
);

checkTest(
    "Limited budget",
    count($results) === 1 &&
    $results[0]["name"] === "Mangalore"
);

// Test 3: Insufficient budget
$results = getTravelRecommendations(
    $conn, 1000, 3, 2, "Beach"
);

checkTest(
    "Insufficient budget",
    count($results) === 0
);

// Test 4: Exact budget
$results = getTravelRecommendations(
    $conn, 7200, 3, 2, "Beach"
);

checkTest(
    "Exact budget",
    count($results) === 1 &&
    $results[0]["remaining_budget"] == 0
);

// Test 5: Different travel duration
$results = getTravelRecommendations(
    $conn, 10000, 7, 2, "Beach"
);

checkTest(
    "Seven-day trip",
    count($results) === 0
);

// Test 6: Single traveller
$results = getTravelRecommendations(
    $conn, 5000, 3, 1, "Beach"
);

checkTest(
    "Single traveller",
    count($results) === 3
);

// Test 7: Different category
$results = getTravelRecommendations(
    $conn, 10000, 3, 2, "Historical"
);

$valid = count($results) === 4;

foreach ($results as $destination) {
    if ($destination["category"] !== "Historical") {
        $valid = false;
    }
}

checkTest("Historical category", $valid);

// Test 8 to 16: Invalid inputs
$invalidTests = [
    ["Zero budget", 0, 3, 2, "Beach"],
    ["Negative budget", -5000, 3, 2, "Beach"],
    ["Zero days", 10000, 0, 2, "Beach"],
    ["Zero travellers", 10000, 3, 0, "Beach"],
    ["Invalid category", 10000, 3, 2, "Invalid"],
    ["SQL injection input", 10000, 3, 2, "' OR 1=1 --"],

    // NEW: Minimum budget boundary tests
    ["Tiny positive budget (0.001)", 0.001, 3, 2, "Beach"],
    ["Below minimum budget (0.50)", 0.50, 3, 2, "Beach"],
    ["Below minimum budget (0.99)", 0.99, 3, 2, "Beach"]
];

foreach ($invalidTests as $test) {

    try {

        getTravelRecommendations(
            $conn,
            $test[1],
            $test[2],
            $test[3],
            $test[4]
        );

        checkTest($test[0], false);

    } catch (InvalidArgumentException $e) {

        checkTest($test[0], true);
    }
}

// Test 17: Exact minimum valid budget
try {

    $results = getTravelRecommendations(
        $conn, 1.00, 3, 2, "Beach"
    );

    checkTest(
        "Minimum valid budget (1.00)",
        count($results) === 0
    );

} catch (InvalidArgumentException $e) {

    checkTest(
        "Minimum valid budget (1.00)",
        false
    );
}

// Test 18: Just above minimum valid budget
try {

    $results = getTravelRecommendations(
        $conn, 1.01, 3, 2, "Beach"
    );

    checkTest(
        "Above minimum budget (1.01)",
        count($results) === 0
    );

} catch (InvalidArgumentException $e) {

    checkTest(
        "Above minimum budget (1.01)",
        false
    );
}

// Final test summary
echo str_repeat("=", 45) . PHP_EOL;

echo "Total tests: " . ($passed + $failed) . PHP_EOL;
echo "Passed: " . $passed . PHP_EOL;
echo "Failed: " . $failed . PHP_EOL;

if ($failed === 0) {
    echo "ALL VALIDATION TESTS PASSED!" . PHP_EOL;
    exit(0);
}

echo "SOME TESTS FAILED!" . PHP_EOL;
exit(1);
