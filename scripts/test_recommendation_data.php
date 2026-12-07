<?php

declare(strict_types=1);

// Allow command-line execution only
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
    echo "ERROR: Incorrect database!" . PHP_EOL;
    exit(1);
}

// Verify transactional storage engine
$engine = $conn->query("
    SELECT ENGINE
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'destinations'
")->fetchColumn();

if ($engine !== "InnoDB") {
    echo "ERROR: InnoDB storage engine required."
        . PHP_EOL;
    exit(1);
}

$passed = 0;
$failed = 0;

function checkTest(string $name, bool $condition): void
{
    global $passed, $failed;

    if ($condition) {
        echo "[PASS] " . $name . PHP_EOL;
        $passed++;
    } else {
        echo "[FAIL] " . $name . PHP_EOL;
        $failed++;
    }
}

echo "BHARAT EXPLORER - DATA VALIDATION TESTS"
    . PHP_EOL;

echo str_repeat("=", 45) . PHP_EOL;

// Record original destination data
$originalData = $conn->query("
    SELECT *
    FROM destinations
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Dynamically determine original destination count
$originalCount = count($originalData);

if ($originalCount === 0) {
    echo "ERROR: No sample destinations found."
        . PHP_EOL;
    exit(1);
}

echo "Original destination count: "
    . $originalCount . PHP_EOL;

echo str_repeat("-", 45) . PHP_EOL;

try {

    // Start a temporary transaction
    $conn->beginTransaction();

    $stmt = $conn->prepare("
        INSERT INTO destinations
        (
            name,
            state,
            description,
            category,
            estimated_cost,
            daily_cost_per_person,
            best_season,
            is_active
        )
        VALUES
        (
            :name,
            'Test State',
            'Temporary test destination',
            :category,
            :estimated_cost,
            :daily_cost,
            'October to March',
            :active
        )
    ");

    // Name, category, old cost, daily cost, active
    $testData = [
        [
            "Archived Beach Test",
            "Beach",
            500,
            500,
            0
        ],
        [
            "Missing Cost Test",
            "Beach",
            500,
            null,
            1
        ],
        [
            "Zero Cost Test",
            "Beach",
            500,
            0,
            1
        ],
        [
            "Negative Cost Test",
            "Beach",
            500,
            -500,
            1
        ],
        [
            "Missing Category Test",
            null,
            500,
            500,
            1
        ],
        [
            "Valid Beach Test",
            "Beach",
            50000,
            1000,
            1
        ],
        [
            "Expensive Daily Cost Test",
            "Beach",
            100,
            5000,
            1
        ],
        [
            "Missing Old Cost Test",
            "Beach",
            null,
            1100,
            1
        ]
    ];

    foreach ($testData as $data) {

        $stmt->execute([
            "name" => $data[0],
            "category" => $data[1],
            "estimated_cost" => $data[2],
            "daily_cost" => $data[3],
            "active" => $data[4]
        ]);
    }

    // Run original recommendation engine
    $results = getTravelRecommendations(
        $conn,
        10000,
        3,
        2,
        "Beach"
    );

    $names = array_column($results, "name");

    // Test 1
    checkTest(
        "Archived destination excluded",
        !in_array(
            "Archived Beach Test",
            $names,
            true
        )
    );

    // Test 2
    checkTest(
        "Missing daily cost excluded",
        !in_array(
            "Missing Cost Test",
            $names,
            true
        )
    );

    // Test 3
    checkTest(
        "Zero daily cost excluded",
        !in_array(
            "Zero Cost Test",
            $names,
            true
        )
    );

    // Test 4
    checkTest(
        "Negative daily cost excluded",
        !in_array(
            "Negative Cost Test",
            $names,
            true
        )
    );

    // Test 5
    checkTest(
        "Missing category excluded",
        !in_array(
            "Missing Category Test",
            $names,
            true
        )
    );

    // Test 6
    checkTest(
        "Valid destination included",
        in_array(
            "Valid Beach Test",
            $names,
            true
        )
    );

    // Test 7
    checkTest(
        "Correct recommendation count",
        count($results) === 5
    );

    // Test 8
    checkTest(
        "Lowest daily cost ranked first",
        isset($results[0]) &&
        $results[0]["name"] === "Valid Beach Test"
    );

    // Test 9
    checkTest(
        "High old cost does not prevent recommendation",
        in_array(
            "Valid Beach Test",
            $names,
            true
        )
    );

    // Test 10
    checkTest(
        "Low old cost cannot override expensive daily cost",
        !in_array(
            "Expensive Daily Cost Test",
            $names,
            true
        )
    );

    // Test 11
    checkTest(
        "Missing old cost does not prevent recommendation",
        in_array(
            "Missing Old Cost Test",
            $names,
            true
        )
    );

    // Find the valid test destination
    $validDestination = null;

    foreach ($results as $destination) {

        if ($destination["name"] === "Valid Beach Test") {
            $validDestination = $destination;
            break;
        }
    }

    // Test 12
    checkTest(
        "Correct daily cost calculation",
        $validDestination !== null &&
        (int) round(
            $validDestination["daily_cost"] * 100
        ) === 100000
    );

    // Test 13
    checkTest(
        "Correct total trip cost",
        $validDestination !== null &&
        (int) round(
            $validDestination["total_cost"] * 100
        ) === 600000
    );

    // Test 14
    checkTest(
        "Correct remaining budget",
        $validDestination !== null &&
        (int) round(
            $validDestination["remaining_budget"] * 100
        ) === 400000
    );

    // Test 15
    checkTest(
        "Correct budget utilization",
        $validDestination !== null &&
        (float) $validDestination["budget_utilization"]
            === 60.0
    );

    // Test 16
    checkTest(
        "Complete daily cost sorting order",
        $names === [
            "Valid Beach Test",
            "Missing Old Cost Test",
            "Mangalore",
            "Gokarna",
            "Goa Beaches"
        ]
    );

} catch (Throwable $e) {

    echo "ERROR: " . $e->getMessage() . PHP_EOL;
    $failed++;

} finally {

    // Remove temporary test records
    if ($conn->inTransaction()) {

        $conn->rollBack();

        echo "Temporary test records rolled back."
            . PHP_EOL;
    }
}

// Retrieve records after rollback
$currentData = $conn->query("
    SELECT *
    FROM destinations
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Test 17: Dynamic destination count verification
checkTest(
    "Original destination count preserved",
    count($currentData) === $originalCount
);

// Test 18: Verify all original values remain unchanged
checkTest(
    "Original destination values unchanged",
    $currentData === $originalData
);

// Display destination counts
echo str_repeat("-", 45) . PHP_EOL;

echo "Destination count before testing: "
    . $originalCount . PHP_EOL;

echo "Destination count after testing: "
    . count($currentData) . PHP_EOL;

// Final test summary
echo str_repeat("=", 45) . PHP_EOL;

echo "Total tests: " . ($passed + $failed) . PHP_EOL;
echo "Passed: " . $passed . PHP_EOL;
echo "Failed: " . $failed . PHP_EOL;

if ($failed === 0) {

    echo "ALL DATA VALIDATION TESTS PASSED!"
        . PHP_EOL;

    exit(0);
}

echo "SOME TESTS FAILED!" . PHP_EOL;

exit(1);
