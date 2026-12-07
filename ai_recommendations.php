<?php

declare(strict_types=1);

require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Check user authentication
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Database and recommendation engine
require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/recommendation_engine.php';

// Generate CSRF token
if (empty($_SESSION["recommendation_csrf"])) {
    $_SESSION["recommendation_csrf"] =
        bin2hex(random_bytes(32));
}

// Escape HTML output
function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Format currency
function money($amount): string
{
    return '₹' . number_format((float) $amount, 2);
}

// Available travel categories
$categories = [
    "Beach",
    "Historical",
    "Nature",
    "Religious",
    "Hill Station",
    "Adventure",
    "Wildlife"
];

// Default form values
$budget = "10000";
$days = "3";
$travellers = "2";
$interest = "Beach";

$recommendations = [];
$error = "";
$submitted = false;

// Process recommendation form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submitted = true;

    $token = $_POST["csrf_token"] ?? "";

    // Validate CSRF token
    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION["recommendation_csrf"],
            $token
        )
    ) {

        http_response_code(403);
        $error = "Invalid request. Please try again.";

    } else {

        // Get submitted values
        $budget = is_string($_POST["budget"] ?? null)
            ? trim($_POST["budget"]) : "";

        $days = is_string($_POST["days"] ?? null)
            ? trim($_POST["days"]) : "";

        $travellers = is_string(
            $_POST["travellers"] ?? null
        ) ? trim($_POST["travellers"]) : "";

        $interest = is_string(
            $_POST["interest"] ?? null
        ) ? $_POST["interest"] : "";

        // Validate budget
        $validBudget = preg_match(
            '/^\d{1,8}(\.\d{1,2})?$/D',
            $budget
        ) && (float) $budget >= 1
          && (float) $budget <= 10000000;

        // Validate number of days
        $validDays = filter_var(
            $days,
            FILTER_VALIDATE_INT,
            [
                "options" => [
                    "min_range" => 1,
                    "max_range" => 365
                ]
            ]
        );

        // Validate number of travellers
        $validTravellers = filter_var(
            $travellers,
            FILTER_VALIDATE_INT,
            [
                "options" => [
                    "min_range" => 1,
                    "max_range" => 100
                ]
            ]
        );

        if (!$validBudget) {

            $error = "Enter a valid budget between "
                . "₹1 and ₹1,00,00,000.";

        } elseif ($validDays === false) {

            $error = "Enter between 1 and 365 days.";

        } elseif ($validTravellers === false) {

            $error = "Enter between 1 and 100 travellers.";

        } elseif (
            !in_array($interest, $categories, true)
        ) {

            $error = "Select a valid travel interest.";

        } else {

            try {

                // Get recommendations from engine
                $recommendations =
                    getTravelRecommendations(
                        $conn,
                        (float) $budget,
                        (int) $days,
                        (int) $travellers,
                        $interest
                    );

            } catch (InvalidArgumentException $e) {

                $error = "Invalid travel preferences.";

            } catch (Throwable $e) {

                error_log($e->getMessage());

                $error = "Unable to load recommendations. "
                    . "Please try again later.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        AI Travel Recommendations - Bharat Explorer
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #263445;
        }

        header {
            background: #173b63;
            color: white;
            padding: 35px 20px;
            text-align: center;
        }

        header h1 {
            margin: 0 0 12px;
        }

        header p {
            margin: 0;
            line-height: 1.6;
        }

        .container {
            max-width: 1150px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .back-button {
            display: inline-block;
            background: #173b63;
            color: white;
            text-decoration: none;
            padding: 12px 18px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .back-button:hover {
            background: #245787;
        }

        .form-card {
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .form-card h2 {
            color: #173b63;
            margin-top: 0;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 9px;
        }

        input, select {
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 16px;
            background: white;
        }

        input:focus, select:focus {
            outline: 2px solid #173b63;
        }

        .submit-button {
            width: 100%;
            padding: 15px;
            margin-top: 24px;
            background: #173b63;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .submit-button:hover {
            background: #245787;
        }

        .note {
            color: #596779;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 0;
        }

        .error {
            background: #fde8e8;
            color: #a51d2d;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .results-heading {
            color: #173b63;
            margin-top: 35px;
        }

        .results-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .destination-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-top: 4px solid #173b63;
        }

        .rank {
            font-size: 13px;
            color: #173b63;
            font-weight: bold;
        }

        .destination-card h3 {
            color: #173b63;
            font-size: 23px;
            margin: 12px 0;
        }

        .category {
            display: inline-block;
            background: #e8eff7;
            color: #173b63;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
        }

        .description {
            line-height: 1.6;
            color: #596779;
        }

        .cost {
            font-size: 28px;
            font-weight: bold;
            color: #173b63;
            margin: 12px 0;
        }

        .remaining {
            color: #18783d;
            font-weight: bold;
        }

        .progress {
            width: 100%;
            height: 10px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            background: #24965b;
            border-radius: 10px;
        }

        .reason {
            background: #eef7f0;
            color: #24613a;
            padding: 12px;
            border-radius: 7px;
            font-size: 14px;
            line-height: 1.5;
        }

        .empty {
            background: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            line-height: 1.6;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #596779;
            font-size: 14px;
        }

        /* Mobile responsive design */
        @media (max-width: 600px) {

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-card {
                padding: 20px;
            }

            .results-grid {
                grid-template-columns: 1fr;
            }

            header h1 {
                font-size: 25px;
            }
        }

    </style>

</head>

<body>

<header>

    <h1>✨ AI Travel Recommendations</h1>

    <p>
        Discover destinations that match your
        interests and travel budget.
    </p>

</header>

<main class="container">

    <a href="dashboard.php" class="back-button">
        ← Back to Dashboard
    </a>

    <?php if ($error !== ""): ?>

        <div class="error" role="alert">
            <?= escapeHtml($error) ?>
        </div>

    <?php endif; ?>

    <section class="form-card">

        <h2>Enter Your Travel Preferences</h2>

        <form method="POST"
              action="ai_recommendations.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeHtml(
                    $_SESSION["recommendation_csrf"]
                ) ?>"
            >

            <div class="form-grid">

                <div>

                    <label for="budget">
                        Total Budget (₹)
                    </label>

                    <input
                        type="number"
                        id="budget"
                        name="budget"
                        min="1"
                        max="10000000"
                        step="0.01"
                        value="<?= escapeHtml($budget) ?>"
                        required
                    >

                </div>

                <div>

                    <label for="days">
                        Number of Days
                    </label>

                    <input
                        type="number"
                        id="days"
                        name="days"
                        min="1"
                        max="365"
                        value="<?= escapeHtml($days) ?>"
                        required
                    >

                </div>

                <div>

                    <label for="travellers">
                        Number of Travellers
                    </label>

                    <input
                        type="number"
                        id="travellers"
                        name="travellers"
                        min="1"
                        max="100"
                        value="<?= escapeHtml(
                            $travellers
                        ) ?>"
                        required
                    >

                </div>

                <div>

                    <label for="interest">
                        Travel Interest
                    </label>

                    <select
                        id="interest"
                        name="interest"
                        required
                    >

                        <?php foreach (
                            $categories as $category
                        ): ?>

                            <option
                                value="<?= escapeHtml(
                                    $category
                                ) ?>"
                                <?= $interest === $category
                                    ? "selected" : "" ?>
                            >
                                <?= escapeHtml($category) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </div>

            <button
                type="submit"
                class="submit-button"
            >
                ✨ Get Recommendations
            </button>

            <p class="note">
                Recommendations use destination categories
                and estimated daily expenses per person.
                Travel to and from the destination is
                not included.
            </p>

        </form>

    </section>

    <?php if ($submitted && $error === ""): ?>

        <h2 class="results-heading">

            Recommended Destinations
            (<?= count($recommendations) ?>)

        </h2>

        <?php if (empty($recommendations)): ?>

            <div class="empty">

                <h3>No matching destinations found</h3>

                <p>
                    Try increasing your budget,
                    reducing the trip duration,
                    reducing the number of travellers,
                    or selecting another interest.
                </p>

            </div>

        <?php else: ?>

            <div class="results-grid">

                <?php foreach (
                    $recommendations as $index => $item
                ): ?>

                    <article class="destination-card">

                        <span class="rank">

                            Recommendation
                            #<?= $index + 1 ?>

                        </span>

                        <h3>
                            <?= escapeHtml($item["name"]) ?>
                        </h3>

                        <p>
                            📍 <?= escapeHtml(
                                $item["state"]
                            ) ?>
                        </p>

                        <span class="category">
                            <?= escapeHtml(
                                $item["category"]
                            ) ?>
                        </span>

                        <p class="description">
                            <?= escapeHtml(
                                $item["description"] ?? ""
                            ) ?>
                        </p>

                        <p>
                            Daily cost per person:

                            <strong>
                                <?= money(
                                    $item["daily_cost"]
                                ) ?>
                            </strong>
                        </p>

                        <p>Estimated trip expense</p>

                        <div class="cost">
                            <?= money($item["total_cost"]) ?>
                        </div>

                        <p class="remaining">
                            Remaining budget:

                            <?= money(
                                $item["remaining_budget"]
                            ) ?>
                        </p>

                        <div
                            class="progress"
                            role="progressbar"
                            aria-label="Budget utilization"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="<?= escapeHtml(
                                $item["budget_utilization"]
                            ) ?>"
                        >

                            <div
                                class="progress-bar"
                                style="width: <?= escapeHtml(
                                    max(
                                        0,
                                        min(
                                            100,
                                            (float)
                                            $item[
                                                "budget_utilization"
                                            ]
                                        )
                                    )
                                ) ?>%;"
                            ></div>

                        </div>

                        <p>
                            Budget used:

                            <?= escapeHtml(
                                $item["budget_utilization"]
                            ) ?>%
                        </p>

                        <p>
                            <strong>Best season:</strong>

                            <?= escapeHtml(
                                $item["best_season"]
                                ?? "Not specified"
                            ) ?>
                        </p>

                        <div class="reason">

                            ✓ <?= escapeHtml(
                                $item["recommendation_reason"]
                                ?? "Matches your travel interest and budget."
                            ) ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <p class="note">
            Costs are illustrative estimates, not live
            travel prices. Recommendations are ranked
            by lowest estimated expense.
        </p>

    <?php endif; ?>

</main>

<footer>

    &copy; <?= date("Y") ?> Bharat Explorer |
    Smart Tourism and Travel Planning

</footer>

</body>

</html>