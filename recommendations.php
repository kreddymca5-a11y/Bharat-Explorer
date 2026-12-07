<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Allow only logged-in users.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/image_helper.php';

function escapeHtml($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// User preferences
$budget = filter_var(
    $_GET['budget'] ?? 10000,
    FILTER_VALIDATE_FLOAT
);

if ($budget === false || !is_finite($budget) || $budget <= 0) {
    $budget = 10000;
}

$category = $_GET['category'] ?? '';
$state = $_GET['state'] ?? '';

if (!is_string($category)) {
    $category = '';
}

if (!is_string($state)) {
    $state = '';
}

$recommendations = [];

try {

    // Get categories from active destinations only.
    $categoryStmt = $conn->query(
        "SELECT DISTINCT category
         FROM destinations
         WHERE is_active = 1
           AND category IS NOT NULL
           AND TRIM(category) <> ''
         ORDER BY category"
    );

    $categories = $categoryStmt->fetchAll(
        PDO::FETCH_COLUMN
    );

    // Get states from active destinations only.
    $stateStmt = $conn->query(
        "SELECT DISTINCT LOWER(TRIM(state))
         FROM destinations
         WHERE is_active = 1
           AND state IS NOT NULL
           AND TRIM(state) <> ''
         ORDER BY LOWER(TRIM(state))"
    );

    $states = $stateStmt->fetchAll(
        PDO::FETCH_COLUMN
    );

    // Fetch active destinations and their ratings.
    // Archived destinations are excluded.
    $sql = "SELECT
                d.*,
                COALESCE(r.average_rating, 0)
                    AS average_rating,
                COALESCE(r.total_reviews, 0)
                    AS total_reviews
            FROM destinations d
            LEFT JOIN (
                SELECT
                    destination_id,
                    AVG(rating) AS average_rating,
                    COUNT(*) AS total_reviews
                FROM reviews
                GROUP BY destination_id
            ) r ON d.id = r.destination_id
            WHERE d.is_active = 1
              AND d.estimated_cost IS NOT NULL
              AND d.estimated_cost >= 0
              AND d.estimated_cost <= :budget";

    $params = [
        ':budget' => $budget
    ];

    // Filter by travel interest.
    if ($category !== '') {

        $sql .= " AND d.category = :category";

        $params[':category'] = $category;
    }

    // Filter by preferred state.
    if ($state !== '') {

        $sql .= " AND LOWER(TRIM(d.state)) = :state";

        $params[':state'] = strtolower(trim($state));
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    $destinations = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

    // Rule-based recommendation algorithm.
    foreach ($destinations as $destination) {

        // Smart Recommendations uses estimated_cost.
        // AI Travel Recommendations uses daily_cost_per_person.
        $cost = (float)$destination['estimated_cost'];

        $rating = (float)$destination['average_rating'];

        // Budget affordability: maximum 40 points.
        $budgetScore = 40 * (1 - ($cost / $budget));

        // Interest compatibility: maximum 30 points.
        $interestScore = ($category !== '') ? 30 : 15;

        // State compatibility: maximum 15 points.
        $stateScore = ($state !== '') ? 15 : 7.5;

        // Rating score: maximum 15 points.
        $ratingScore = ($rating / 5) * 15;

        // Calculate final recommendation score.
        $score = $budgetScore
               + $interestScore
               + $stateScore
               + $ratingScore;

        $destination['score'] = round(
            max(0, min(100, $score)),
            1
        );

        $destination['remaining_budget'] =
            $budget - $cost;

        $recommendations[] = $destination;
    }

    // Sort by highest recommendation score.
    usort($recommendations, function ($a, $b) {

        return $b['score'] <=> $a['score']
            ?: $a['estimated_cost'] <=> $b['estimated_cost'];

    });

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit("Unable to load recommendations.");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Smart Recommendations - Bharat Explorer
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
            padding: 40px 20px;
        }

        header h1 {
            margin: 0 0 15px;
            font-size: 34px;
        }

        .container {
            max-width: 1300px;
            margin: 35px auto;
            padding: 20px;
        }

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 25px;
        }

        .button {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
        }

        .button:hover {
            background: #12558b;
        }

        .panel {
            background: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h2, h3 {
            color: #173b63;
        }

        .form-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%, 220px), 1fr));
            gap: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            color: #173b63;
            margin-bottom: 10px;
        }

        input, select {
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 16px;
            background: white;
        }

        .form-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 25px;
        }

        .reset-button {
            background: #6c757d;
        }

        .stats {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%, 220px), 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            text-align: center;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .stat-card h3 {
            font-size: 17px;
        }

        .stat-value {
            color: #1769aa;
            font-size: 30px;
            font-weight: bold;
        }

        .results-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%, 300px), 1fr));
            gap: 25px;
        }

        .destination-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            display: flex;
            flex-direction: column;
        }

        .destination-card:hover {
            transform: translateY(-5px);
        }

        .destination-image {
            display: block;
            width: 100%;
            height: 220px;
            object-fit: cover;
            background: #e7eff7;
        }

        .destination-image.placeholder-image {
            object-fit: contain;
        }

        .card-content {
            padding: 22px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .category {
            display: inline-block;
            align-self: flex-start;
            background: #e3efff;
            color: #1769aa;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .description {
            line-height: 1.7;
            color: #555;
            flex-grow: 1;
        }

        .cost {
            color: #1769aa;
            font-size: 25px;
            font-weight: bold;
        }

        .remaining {
            color: #198754;
            font-weight: bold;
        }

        .rating {
            color: #9a6700;
            font-weight: bold;
        }

        .score-box {
            background: #f0f8f3;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
        }

        .score-title {
            display: flex;
            justify-content: space-between;
            color: #146c43;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .progress {
            background: #dce5df;
            height: 12px;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-bar {
            background: #198754;
            height: 100%;
            border-radius: 10px;
        }

        .card-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }

        .card-buttons .button {
            flex: 1;
        }

        .map-button {
            background: #6f42c1;
        }

        .review-button {
            background: #e0a800;
            color: #173b63;
        }

        .empty {
            background: white;
            text-align: center;
            padding: 50px 20px;
            border-radius: 12px;
        }

        .notice {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 6px;
            margin-top: 25px;
            line-height: 1.6;
        }

        footer {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 25px;
            margin-top: 40px;
        }

        @media (max-width: 600px) {

            header h1 {
                font-size: 25px;
            }

            .container {
                padding: 12px;
            }

            .panel {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

<header>

    <h1>✨ Smart Destination Recommendations</h1>

    <p>
        Discover destinations that match your
        budget and travel interests
    </p>

</header>

<div class="container">

    <div class="navigation">

        <a href="dashboard.php" class="button">
            Back to Dashboard
        </a>

        <a href="destinations.php" class="button">
            Explore Destinations
        </a>

        <a href="trip_planner.php" class="button">
            Plan Your Trip
        </a>

    </div>

    <!-- User Preferences -->

    <div class="panel">

        <h2>🎯 Tell Us Your Travel Preferences</h2>

        <p>
            Enter your budget and interests to receive
            personalized destination recommendations.
        </p>

        <form method="GET"
              action="recommendations.php">

            <div class="form-grid">

                <div>

                    <label for="budget">
                        Your Travel Budget (₹)
                    </label>

                    <input
                        type="number"
                        id="budget"
                        name="budget"
                        min="1"
                        step="1"
                        value="<?= escapeHtml($budget) ?>"
                        required>

                </div>

                <div>

                    <label for="category">
                        Travel Interest
                    </label>

                    <select name="category"
                            id="category">

                        <option value="">
                            All Interests
                        </option>

                        <?php foreach ($categories as $item): ?>

                            <option
                                value="<?= escapeHtml($item) ?>"
                                <?= $category === $item
                                    ? 'selected' : '' ?>>

                                <?= escapeHtml($item) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div>

                    <label for="state">
                        Preferred State
                    </label>

                    <select name="state" id="state">

                        <option value="">
                            All States
                        </option>

                        <?php foreach ($states as $item): ?>

                            <option
                                value="<?= escapeHtml($item) ?>"
                                <?= $state === $item
                                    ? 'selected' : '' ?>>

                                <?= escapeHtml(ucwords($item)) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </div>

            <div class="form-actions">

                <button type="submit" class="button">

                    ✨ Get Smart Recommendations

                </button>

                <a href="recommendations.php"
                   class="button reset-button">

                    Reset Filters

                </a>

            </div>

        </form>

    </div>

    <!-- Statistics -->

    <div class="stats">

        <div class="stat-card">

            <h3>💰 Your Budget</h3>

            <div class="stat-value">

                ₹<?= number_format($budget, 2) ?>

            </div>

        </div>

        <div class="stat-card">

            <h3>📍 Matching Destinations</h3>

            <div class="stat-value">

                <?= count($recommendations) ?>

            </div>

        </div>

        <div class="stat-card">

            <h3>🎯 Travel Interest</h3>

            <div class="stat-value">

                <?= escapeHtml(
                    $category ?: 'All'
                ) ?>

            </div>

        </div>

    </div>

    <!-- Recommendation Results -->

    <h2>🌟 Recommended Destinations</h2>

    <?php if (empty($recommendations)): ?>

        <div class="empty">

            <h2>No Matching Destinations Found</h2>

            <p>
                Try increasing your budget or
                changing your travel preferences.
            </p>

            <a href="recommendations.php"
               class="button">

                Reset Preferences

            </a>

        </div>

    <?php else: ?>

        <div class="results-grid">

            <?php foreach ($recommendations as $item): ?>

                <?php

                // Resolve the destination image safely.
                $imageUrl = getDestinationImage(
                    $item['image'] ?? null
                );

                $isPlaceholder = (
                    $imageUrl === 'assets/destination-placeholder.svg'
                );

                $imageAlt = $isPlaceholder
                    ? 'Destination photo unavailable: ' . $item['name']
                    : $item['name'];

                ?>

                <div class="destination-card">

                    <!-- Destination image with fallback -->

                    <img
                        src="<?= escapeHtml($imageUrl) ?>"
                        alt="<?= escapeHtml($imageAlt) ?>"
                        class="destination-image<?= $isPlaceholder
                            ? ' placeholder-image'
                            : '' ?>"
                        loading="lazy"
                    >

                    <div class="card-content">

                        <span class="category">

                            <?= escapeHtml($item['category']) ?>

                        </span>

                        <h2>

                            <?= escapeHtml($item['name']) ?>

                        </h2>

                        <p>

                            📍 <?= escapeHtml(
                                ucwords(
                                    (string)($item['state'] ?? '')
                                )
                            ) ?>

                        </p>

                        <p class="description">

                            <?= escapeHtml($item['description']) ?>

                        </p>

                        <p>

                            Estimated Cost Per Person

                        </p>

                        <div class="cost">

                            ₹<?= number_format(
                                $item['estimated_cost'], 2
                            ) ?>

                        </div>

                        <p class="remaining">

                            Remaining Budget:

                            ₹<?= number_format(
                                $item['remaining_budget'], 2
                            ) ?>

                        </p>

                        <p>

                            🌤️ Best Season:

                            <strong>

                                <?= escapeHtml($item['best_season']) ?>

                            </strong>

                        </p>

                        <p class="rating">

                            ⭐

                            <?php if ($item['total_reviews'] > 0): ?>

                                <?= number_format(
                                    $item['average_rating'], 1
                                ) ?> / 5

                                (<?= (int)$item['total_reviews'] ?>
                                reviews)

                            <?php else: ?>

                                No reviews yet

                            <?php endif; ?>

                        </p>

                        <!-- Recommendation Score -->

                        <div class="score-box">

                            <div class="score-title">

                                <span>Recommendation Score</span>

                                <span>

                                    <?= escapeHtml($item['score']) ?>/100

                                </span>

                            </div>

                            <div class="progress">

                                <div class="progress-bar"
                                     style="width: <?= (float)$item['score'] ?>%">

                                </div>

                            </div>

                        </div>

                        <div class="card-buttons">

                            <a href="trip_planner.php?destination_id=<?= (int)$item['id'] ?>"
                               class="button">

                                Plan Trip

                            </a>

                            <a href="destination_map.php"
                               class="button map-button">

                                Explore Map

                            </a>

                            <a href="reviews.php?destination_id=<?= (int)$item['id'] ?>"
                               class="button review-button">

                                Reviews

                            </a>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <div class="notice">

        <strong>Note:</strong>

        Travel costs are approximate sample estimates.
        Actual expenses may vary depending on
        transportation, accommodation, season
        and personal preferences.

        Recommendation scores are calculated using
        a rule-based algorithm, not a probability
        or a machine learning prediction.

    </div>

</div>

<footer>

    &copy; <?= date("Y") ?>

    Bharat Explorer | Smart Tourism System

</footer>

</body>
</html>