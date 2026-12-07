<?php
declare(strict_types=1);

require_once __DIR__ . '/php/session_security.php';

startBharatSession();

$userId = filter_var(
    $_SESSION["user_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if ($userId === false) {
    header("Location: login.php");
    exit;
}

header("Cache-Control: no-store");

require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/recommendation_engine.php';
require_once __DIR__ . '/php/image_helper.php';

if (empty($_SESSION["recommendation_csrf"])) {
    $_SESSION["recommendation_csrf"] =
        bin2hex(random_bytes(32));
}

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function money($amount): string
{
    return '₹' . number_format((float) $amount, 2);
}

function postString(string $key): string
{
    $value = $_POST[$key] ?? "";

    return is_string($value) ? trim($value) : "";
}

$categories = getRecommendationCategories();

$months = [
    0 => "Any month",
    1 => "January",
    2 => "February",
    3 => "March",
    4 => "April",
    5 => "May",
    6 => "June",
    7 => "July",
    8 => "August",
    9 => "September",
    10 => "October",
    11 => "November",
    12 => "December"
];

$budget = "10000";
$days = "3";
$travellers = "2";
$interests = ["Beach"];
$travelMonth = 0;
$personalize = false;

$recommendations = [];
$error = "";
$submitted = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submitted = true;

    $token = $_POST["csrf_token"] ?? "";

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

        $budget = postString("budget");
        $days = postString("days");
        $travellers = postString("travellers");

        $rawInterests = $_POST["interests"] ?? [];
        $rawMonth = $_POST["travel_month"] ?? "";
        $rawPersonalize = $_POST["personalize"] ?? null;

        $interests = [];

        $validInterests =
            is_array($rawInterests) &&
            count($rawInterests) >= 1 &&
            count($rawInterests) <= count($categories);

        if ($validInterests) {
            foreach ($rawInterests as $interest) {

                if (
                    !is_string($interest) ||
                    !in_array(
                        $interest,
                        $categories,
                        true
                    )
                ) {
                    $validInterests = false;
                    break;
                }

                $interests[] = $interest;
            }
        }

        $interests = array_values(
            array_unique($interests)
        );

        $validMonth =
            is_string($rawMonth) &&
            preg_match(
                '/\A(?:[0-9]|1[0-2])\z/',
                $rawMonth
            );

        if ($validMonth) {
            $travelMonth = (int) $rawMonth;
        }

        $validPersonalize =
            $rawPersonalize === null ||
            $rawPersonalize === "1";

        $personalize = $rawPersonalize === "1";

        $validBudget =
            preg_match(
                '/\A\d{1,8}(\.\d{1,2})?\z/',
                $budget
            ) &&
            (float) $budget >= 1 &&
            (float) $budget <= 10000000;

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

            $error = "Enter a budget between ₹1 and ₹1,00,00,000.";

        } elseif ($validDays === false) {

            $error = "Enter between 1 and 365 days.";

        } elseif ($validTravellers === false) {

            $error = "Enter between 1 and 100 travellers.";

        } elseif (!$validInterests) {

            $error = "Select at least one valid travel interest.";

        } elseif (!$validMonth) {

            $error = "Select a valid travel month.";

        } elseif (!$validPersonalize) {

            $error = "Invalid personalization preference.";

        } else {

            try {

                $recommendations =
                    getAdvancedTravelRecommendations(
                        $conn,
                        (float) $budget,
                        (int) $days,
                        (int) $travellers,
                        $interests,
                        $travelMonth,
                        (int) $userId,
                        $personalize
                    );

            } catch (InvalidArgumentException $e) {

                $error = "Invalid travel preferences.";

            } catch (Throwable $e) {

                error_log($e->getMessage());

                $error = "Unable to load recommendations. "
                    . "Please try again later.";
            }
        }

        if ($error !== "") {
            http_response_code(422);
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

    <title>AI Travel Recommendations - Bharat Explorer</title>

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

        .back-button:hover,
        .submit-button:hover {
            background: #245787;
        }

        .form-card,
        .destination-card,
        .empty {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .form-card h2,
        .results-heading,
        .destination-card h3 {
            color: #173b63;
        }

        .form-card h2 {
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

        input[type="number"],
        select {
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 16px;
            background: white;
        }

        input:focus-visible,
        select:focus-visible,
        button:focus-visible,
        a:focus-visible {
            outline: 2px solid #173b63;
            outline-offset: 3px;
        }

        fieldset {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 16px;
            margin: 24px 0;
            min-width: 0;
        }

        legend {
            font-weight: bold;
            color: #173b63;
        }

        .interest-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(145px, 1fr));
            gap: 12px;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            background: #f2f5f9;
            border-radius: 7px;
            margin: 0;
            cursor: pointer;
            font-weight: normal;
        }

        input[type="checkbox"] {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            accent-color: #173b63;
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

        .note {
            color: #596779;
            font-size: 14px;
            line-height: 1.6;
        }

        .error {
            background: #fde8e8;
            color: #a51d2d;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .results-heading {
            margin-top: 35px;
        }

        .results-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .destination-card {
            border-top: 4px solid #173b63;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .destination-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 8px;
            margin: 12px 0;
        }

        .rank {
            font-size: 13px;
            color: #173b63;
            font-weight: bold;
        }

        .destination-card h3 {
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

        .score-box {
            background: #e8eff7;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .score-value {
            font-size: 30px;
            font-weight: bold;
            color: #173b63;
            margin: 8px 0;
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

        progress {
            width: 100%;
            height: 12px;
            accent-color: #24965b;
        }

        .season {
            padding: 10px;
            border-radius: 7px;
            background: #e8eff7;
            color: #173b63;
            font-weight: bold;
        }

        .season-best {
            background: #eef7f0;
            color: #24613a;
        }

        .season-outside {
            background: #fff4dc;
            color: #855800;
        }

        .reason {
            background: #eef7f0;
            color: #24613a;
            padding: 14px;
            border-radius: 7px;
            font-size: 14px;
            line-height: 1.6;
        }

        .reason ul {
            padding-left: 20px;
            margin-bottom: 0;
        }

        .score-details {
            margin: 16px 0;
            line-height: 1.7;
            font-size: 14px;
        }

        .score-details summary {
            cursor: pointer;
            color: #173b63;
            font-weight: bold;
        }

        .score-details dl {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 6px;
        }

        .score-details dd {
            margin: 0;
        }

        .empty {
            text-align: center;
            line-height: 1.6;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #596779;
            font-size: 14px;
        }

        @media (max-width: 600px) {

            .form-grid,
            .results-grid {
                grid-template-columns: 1fr;
            }

            .form-card,
            .destination-card {
                padding: 18px;
            }

            header h1 {
                font-size: 25px;
            }

            .container {
                padding: 0 12px;
            }
        }

    </style>

</head>

<body>

<header>

    <h1>✨ AI Travel Recommendations</h1>

    <p>
        Discover destinations that match your interests,
        budget and preferred travel season.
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
                        step="1"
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
                        step="1"
                        value="<?= escapeHtml($travellers) ?>"
                        required
                    >

                </div>

                <div>

                    <label for="travel_month">
                        Preferred Travel Month
                    </label>

                    <select
                        id="travel_month"
                        name="travel_month"
                        required
                    >

                        <?php foreach ($months as $number => $name): ?>

                            <option
                                value="<?= $number ?>"
                                <?= $travelMonth === $number
                                    ? "selected" : "" ?>
                            >
                                <?= escapeHtml($name) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </div>

            <fieldset>

                <legend>Select Travel Interests</legend>

                <p class="note">
                    Select one or more categories.
                </p>

                <div class="interest-grid">

                    <?php foreach ($categories as $category): ?>

                        <label class="checkbox-label">

                            <input
                                type="checkbox"
                                name="interests[]"
                                value="<?= escapeHtml($category) ?>"
                                <?= in_array(
                                    $category,
                                    $interests,
                                    true
                                ) ? "checked" : "" ?>
                            >

                            <?= escapeHtml($category) ?>

                        </label>

                    <?php endforeach; ?>

                </div>

            </fieldset>

            <label class="checkbox-label">

                <input
                    type="checkbox"
                    name="personalize"
                    value="1"
                    <?= $personalize ? "checked" : "" ?>
                >

                Personalize using my saved favourites

            </label>

            <p class="note">
                Optional: your saved favourite destinations
                and categories can improve recommendation ranking.
            </p>

            <button type="submit" class="submit-button">
                ✨ Get Recommendations
            </button>

            <p class="note">
                Estimates are based on daily expenses per person.
                Travel to and from the destination is not included.
                Seasonal matching uses your preferred month.
            </p>

        </form>

    </section>

    <?php if ($submitted && $error === ""): ?>

        <h2 class="results-heading">
            Recommended Destinations
            (<?= count($recommendations) ?>)
        </h2>

        <p class="note">

            Travel month:
            <strong>
                <?= escapeHtml($months[$travelMonth]) ?>
            </strong>

            |
            Personalization:
            <strong>
                <?= $personalize ? "Enabled" : "Disabled" ?>
            </strong>

        </p>

        <?php if (empty($recommendations)): ?>

            <div class="empty">

                <h3>No matching destinations found</h3>

                <p>
                    Try increasing your budget,
                    reducing the trip duration,
                    reducing the number of travellers,
                    or selecting additional interests.
                </p>

            </div>

        <?php else: ?>

            <div class="results-grid">

                <?php foreach ($recommendations as $index => $item): ?>

                    <?php

                    $score = max(
                        0,
                        min(
                            100,
                            (float) $item["recommendation_score"]
                        )
                    );

                    $utilization = max(
                        0,
                        min(
                            100,
                            (float) $item["budget_utilization"]
                        )
                    );

                    $seasonClass = "season";

                    if ($item["season_status"] === "Best season") {

                        $seasonClass .= " season-best";

                    } elseif (
                        $item["season_status"] === "Outside best season"
                    ) {

                        $seasonClass .= " season-outside";
                    }

                    ?>

                    <article class="destination-card">

                        <span class="rank">
                            Recommendation #<?= $index + 1 ?>
                        </span>

                        <img
                            class="destination-image"
                            src="<?= escapeHtml(
                                getDestinationImage(
                                    $item["image"] ?? null
                                )
                            ) ?>"
                            alt="<?= escapeHtml($item["name"]) ?>"
                            loading="lazy"
                        >

                        <h3>
                            <?= escapeHtml($item["name"]) ?>
                        </h3>

                        <p>
                            📍 <?= escapeHtml($item["state"]) ?>
                        </p>

                        <span class="category">
                            <?= escapeHtml($item["category"]) ?>
                        </span>

                        <div class="score-box">

                            <strong>Recommendation Score</strong>

                            <div class="score-value">
                                <?= number_format($score, 2) ?>/100
                            </div>

                            <progress
                                max="100"
                                value="<?= escapeHtml($score) ?>"
                                aria-label="Recommendation score"
                            ></progress>

                        </div>

                        <p class="description">
                            <?= escapeHtml(
                                $item["description"] ?? ""
                            ) ?>
                        </p>

                        <p>

                            <strong>Rating:</strong>

                            <?php if ($item["average_rating"] !== null): ?>

                                ⭐ <?= number_format(
                                    (float) $item["average_rating"],
                                    2
                                ) ?>/5

                                (<?= (int) $item["review_count"] ?>
                                reviews)

                            <?php else: ?>

                                Not rated yet

                            <?php endif; ?>

                        </p>

                        <p>
                            Daily cost per person:

                            <strong>
                                <?= money($item["daily_cost"]) ?>
                            </strong>
                        </p>

                        <p>Estimated trip expense</p>

                        <div class="cost">
                            <?= money($item["total_cost"]) ?>
                        </div>

                        <p class="remaining">
                            Remaining budget:
                            <?= money($item["remaining_budget"]) ?>
                        </p>

                        <progress
                            max="100"
                            value="<?= escapeHtml($utilization) ?>"
                            aria-label="Budget utilization"
                        ></progress>

                        <p>
                            Budget used:
                            <?= number_format($utilization, 2) ?>%
                        </p>

                        <p>
                            <strong>Best season:</strong>

                            <?= escapeHtml(
                                $item["best_season"]
                                ?? "Not specified"
                            ) ?>
                        </p>

                        <div class="<?= escapeHtml($seasonClass) ?>">

                            <?= escapeHtml($item["season_status"]) ?>

                        </div>

                        <details class="score-details">

                            <summary>View score breakdown</summary>

                            <dl>

                                <dt>Interest matching</dt>
                                <dd>
                                    <?= escapeHtml(
                                        $item["interest_score"]
                                    ) ?>/35
                                </dd>

                                <dt>Budget suitability</dt>
                                <dd>
                                    <?= escapeHtml(
                                        $item["budget_score"]
                                    ) ?>/30
                                </dd>

                                <dt>Seasonal suitability</dt>
                                <dd>
                                    <?= escapeHtml(
                                        $item["season_score"]
                                    ) ?>/25
                                </dd>

                                <dt>Review rating</dt>
                                <dd>
                                    <?= escapeHtml(
                                        $item["rating_score"]
                                    ) ?>/5
                                </dd>

                                <dt>Personal preference</dt>
                                <dd>
                                    <?= escapeHtml(
                                        $item["preference_score"]
                                    ) ?>/5
                                </dd>

                            </dl>

                        </details>

                        <div class="reason">

                            <strong>
                                Why we recommend this destination
                            </strong>

                            <ul>

                                <?php foreach (
                                    $item["recommendation_reasons"]
                                    as $reason
                                ): ?>

                                    <li>
                                        <?= escapeHtml($reason) ?>
                                    </li>

                                <?php endforeach; ?>

                            </ul>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <p class="note">
            Recommendations are ranked using a weighted,
            rule-based scoring algorithm. Scores are not
            probabilities or guarantees of travel suitability.
            Costs are illustrative estimates, not live prices.
            Check current weather, local conditions and travel
            advisories before travelling.
        </p>

    <?php endif; ?>

</main>

<footer>

    &copy; <?= date("Y") ?> Bharat Explorer |
    Smart Tourism and Travel Planning

</footer>

</body>
</html>
