<?php

declare(strict_types=1);

/**
 * Bharat Explorer
 * Advanced Rule-Based Travel Recommendation Engine
 */

function getRecommendationCategories(): array
{
    return [
        "Beach",
        "Historical",
        "Nature",
        "Religious",
        "Hill Station",
        "Adventure",
        "Wildlife"
    ];
}


/**
 * Validate common travel preferences.
 */
function validateTravelPreferences(
    float $budget,
    int $days,
    int $travellers
): void {

    if (
        !is_finite($budget) ||
        $budget < 1 ||
        $budget > 10000000 ||
        $days < 1 ||
        $days > 365 ||
        $travellers < 1 ||
        $travellers > 100
    ) {
        throw new InvalidArgumentException(
            "Invalid travel preferences."
        );
    }
}


/**
 * Original recommendation function.
 * Preserved for backward compatibility.
 */
function getTravelRecommendations(
    PDO $conn,
    float $budget,
    int $days,
    int $travellers,
    string $interest
): array {

    validateTravelPreferences(
        $budget,
        $days,
        $travellers
    );

    if (
        !in_array(
            $interest,
            getRecommendationCategories(),
            true
        )
    ) {
        throw new InvalidArgumentException(
            "Invalid travel preferences."
        );
    }

    $sql = "
        SELECT
            id,
            name,
            state,
            description,
            image,
            category,
            daily_cost_per_person,
            best_season
        FROM destinations
        WHERE is_active = 1
          AND category = :category
          AND daily_cost_per_person IS NOT NULL
          AND daily_cost_per_person > 0
        ORDER BY daily_cost_per_person ASC, id ASC
    ";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        "category" => $interest
    ]);

    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $recommendations = [];

    $budgetPaise = (int) round($budget * 100);

    foreach ($destinations as $destination) {

        $dailyCostPaise = (int) round(
            (float) $destination["daily_cost_per_person"] * 100
        );

        $totalCostPaise =
            $dailyCostPaise * $days * $travellers;

        if ($totalCostPaise <= $budgetPaise) {

            $destination["daily_cost"] =
                $dailyCostPaise / 100;

            $destination["total_cost"] =
                $totalCostPaise / 100;

            $destination["remaining_budget"] =
                ($budgetPaise - $totalCostPaise) / 100;

            $destination["budget_utilization"] = round(
                ($totalCostPaise / $budgetPaise) * 100,
                2
            );

            $destination["recommendation_reason"] =
                "Matches your travel interest and estimated budget.";

            $recommendations[] = $destination;
        }
    }

    return $recommendations;
}


/**
 * Convert a month name into a month number.
 */
function recommendationMonthNumber(
    string $month
): ?int {

    $months = [
        "jan" => 1,
        "january" => 1,
        "feb" => 2,
        "february" => 2,
        "mar" => 3,
        "march" => 3,
        "apr" => 4,
        "april" => 4,
        "may" => 5,
        "jun" => 6,
        "june" => 6,
        "jul" => 7,
        "july" => 7,
        "aug" => 8,
        "august" => 8,
        "sep" => 9,
        "sept" => 9,
        "september" => 9,
        "oct" => 10,
        "october" => 10,
        "nov" => 11,
        "november" => 11,
        "dec" => 12,
        "december" => 12
    ];

    return $months[strtolower(trim($month))] ?? null;
}


/**
 * Convert a season description into supported months.
 *
 * Examples:
 * October to March
 * October-March
 * March-June
 * All Year
 *
 * Unknown formats return null.
 */
function getRecommendationSeasonMonths(
    ?string $season
): ?array {

    if ($season === null || trim($season) === "") {
        return null;
    }

    $season = strtolower(trim($season));

    $season = str_replace(
        ["–", "—"],
        "-",
        $season
    );

    $season = preg_replace(
        '/\s+/',
        ' ',
        $season
    );

    if (
        in_array(
            $season,
            [
                "all year",
                "all seasons",
                "year round",
                "year-round",
                "throughout the year",
                "all year round"
            ],
            true
        )
    ) {
        return range(1, 12);
    }

    // Support a single month.
    $singleMonth = recommendationMonthNumber($season);

    if ($singleMonth !== null) {
        return [$singleMonth];
    }

    // Support ranges separated by "-" or "to".
    $parts = preg_split(
        '/\s*(?:-|\bto\b)\s*/i',
        $season
    );

    if ($parts === false || count($parts) !== 2) {
        return null;
    }

    $start = recommendationMonthNumber($parts[0]);
    $end = recommendationMonthNumber($parts[1]);

    if ($start === null || $end === null) {
        return null;
    }

    $months = [];
    $current = $start;

    for ($i = 0; $i < 12; $i++) {

        $months[] = $current;

        if ($current === $end) {
            break;
        }

        $current = ($current % 12) + 1;
    }

    return $months;
}


/**
 * Calculate seasonal suitability.
 */
function calculateRecommendationSeasonScore(
    ?string $season,
    int $travelMonth
): array {

    if ($travelMonth < 0 || $travelMonth > 12) {
        throw new InvalidArgumentException(
            "Invalid travel month."
        );
    }

    // Month 0 means no seasonal preference.
    if ($travelMonth === 0) {
        return [
            "score" => 12.5,
            "status" => "Any month",
            "reason" => "No preferred travel month selected."
        ];
    }

    $months = getRecommendationSeasonMonths($season);

    if ($months === null) {
        return [
            "score" => 12.5,
            "status" => "Season unknown",
            "reason" => "Seasonal information is unavailable."
        ];
    }

    if (in_array($travelMonth, $months, true)) {
        return [
            "score" => 25.0,
            "status" => "Best season",
            "reason" => "Your selected month matches the best travel season."
        ];
    }

    return [
        "score" => 0.0,
        "status" => "Outside best season",
        "reason" => "Your selected month is outside the listed best season."
    ];
}


/**
 * Advanced recommendation engine.
 *
 * Maximum score: 100 points.
 *
 * Interest:       35
 * Budget:         30
 * Season:         25
 * Rating:          5
 * Personalization: 5
 *
 * userId must come from the authenticated session.
 */
function getAdvancedTravelRecommendations(
    PDO $conn,
    float $budget,
    int $days,
    int $travellers,
    array $interests,
    int $travelMonth = 0,
    ?int $userId = null,
    bool $personalize = false
): array {

    validateTravelPreferences(
        $budget,
        $days,
        $travellers
    );

    $allowedCategories = getRecommendationCategories();

    if (
        count($interests) < 1 ||
        count($interests) > count($allowedCategories) ||
        $travelMonth < 0 ||
        $travelMonth > 12 ||
        ($userId !== null && $userId < 1) ||
        ($personalize && $userId === null)
    ) {
        throw new InvalidArgumentException(
            "Invalid travel preferences."
        );
    }

    foreach ($interests as $interest) {

        if (
            !is_string($interest) ||
            !in_array($interest, $allowedCategories, true)
        ) {
            throw new InvalidArgumentException(
                "Invalid travel interest."
            );
        }
    }

    $interests = array_values(
        array_unique($interests)
    );

    // Load only the authenticated user's favourites.
    $favoriteIds = [];
    $favoriteCategories = [];

    if ($personalize && $userId !== null) {

        $favoriteStmt = $conn->prepare(
            "SELECT DISTINCT
                d.id,
                d.category
             FROM favorites f
             INNER JOIN destinations d
                 ON f.destination_id = d.id
             WHERE f.user_id = :user_id
               AND d.is_active = 1"
        );

        $favoriteStmt->execute([
            "user_id" => $userId
        ]);

        foreach (
            $favoriteStmt->fetchAll(PDO::FETCH_ASSOC)
            as $favorite
        ) {

            $favoriteIds[(int) $favorite["id"]] = true;

            $favoriteCategories[
                (string) $favorite["category"]
            ] = true;
        }
    }

    // Generate safe prepared-statement placeholders.
    $placeholders = implode(
        ",",
        array_fill(0, count($interests), "?")
    );

    $sql = "
        SELECT
            d.id,
            d.name,
            d.state,
            d.description,
            d.image,
            d.category,
            d.daily_cost_per_person,
            d.best_season,
            COALESCE(r.review_count, 0) AS review_count,
            r.average_rating
        FROM destinations d
        LEFT JOIN (
            SELECT
                destination_id,
                COUNT(*) AS review_count,
                AVG(rating) AS average_rating
            FROM reviews
            WHERE rating BETWEEN 1 AND 5
            GROUP BY destination_id
        ) r
            ON r.destination_id = d.id
        WHERE d.is_active = 1
          AND d.category IN ($placeholders)
          AND d.daily_cost_per_person IS NOT NULL
          AND d.daily_cost_per_person > 0
        ORDER BY d.id ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($interests);

    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $budgetPaise = (int) round($budget * 100);

    $recommendations = [];

    foreach ($destinations as $destination) {

        $dailyCost = (float)
            $destination["daily_cost_per_person"];

        if (!is_finite($dailyCost) || $dailyCost <= 0) {
            continue;
        }

        $dailyCostPaise = (int) round($dailyCost * 100);

        if ($dailyCostPaise < 1) {
            continue;
        }

        $totalCostPaise =
            $dailyCostPaise * $days * $travellers;

        // Never recommend destinations exceeding the budget.
        if ($totalCostPaise > $budgetPaise) {
            continue;
        }

        $remainingPaise =
            $budgetPaise - $totalCostPaise;

        $utilization =
            ($totalCostPaise / $budgetPaise) * 100;

        // 1. Interest score: maximum 35.
        $interestScore = 35.0;

        // 2. Budget score: maximum 30.
        // Affordable trips receive at least 15 points.
        // A larger remaining budget earns more points.
        $budgetScore = 15.0 + (
            15.0 * ($remainingPaise / $budgetPaise)
        );

        // 3. Season score: maximum 25.
        $seasonResult =
            calculateRecommendationSeasonScore(
                $destination["best_season"] ?? null,
                $travelMonth
            );

        $seasonScore = (float) $seasonResult["score"];

        // 4. Rating score: maximum 5.
        // Use a neutral prior of 3 stars with a weight of
        // five reviews to reduce small-sample bias.
        $reviewCount = (int) $destination["review_count"];

        $averageRating =
            $reviewCount > 0 &&
            $destination["average_rating"] !== null
                ? (float) $destination["average_rating"]
                : null;

        $ratingScore = 2.5;

        if ($averageRating !== null) {

            $adjustedRating = (
                ($averageRating * $reviewCount) +
                (3.0 * 5)
            ) / ($reviewCount + 5);

            $ratingScore = (
                ($adjustedRating - 1.0) / 4.0
            ) * 5.0;
        }

        // 5. Personalization score: maximum 5.
        $preferenceScore = 2.5;

        $preferenceReason =
            "No saved preference information applied.";

        if ($personalize && !empty($favoriteIds)) {

            if (
                isset(
                    $favoriteIds[(int) $destination["id"]]
                )
            ) {

                $preferenceScore = 5.0;

                $preferenceReason =
                    "This destination is in your favourites.";

            } elseif (
                isset(
                    $favoriteCategories[
                        (string) $destination["category"]
                    ]
                )
            ) {

                $preferenceScore = 4.0;

                $preferenceReason =
                    "Matches categories in your favourites.";

            } else {

                $preferenceScore = 2.5;

                $preferenceReason =
                    "No matching saved preference.";
            }
        }

        // Calculate final recommendation score.
        $score = round(
            max(
                0,
                min(
                    100,
                    $interestScore +
                    $budgetScore +
                    $seasonScore +
                    $ratingScore +
                    $preferenceScore
                )
            ),
            2
        );

        // Build transparent recommendation explanations.
        $reasons = [
            "Matches your selected " .
                $destination["category"] . " interest.",

            "Estimated trip expense is within your budget.",

            $seasonResult["reason"]
        ];

        if ($averageRating !== null) {

            $reasons[] =
                "Rated " .
                number_format($averageRating, 1) .
                " out of 5 from " .
                $reviewCount .
                ($reviewCount === 1 ? " review." : " reviews.");

        } else {

            $reasons[] = "No destination reviews yet.";
        }

        if ($personalize) {
            $reasons[] = $preferenceReason;
        }

        // Preserve existing result fields.
        $destination["daily_cost"] =
            $dailyCostPaise / 100;

        $destination["total_cost"] =
            $totalCostPaise / 100;

        $destination["remaining_budget"] =
            $remainingPaise / 100;

        $destination["budget_utilization"] =
            round($utilization, 2);

        // Advanced recommendation fields.
        $destination["recommendation_score"] = $score;

        $destination["interest_score"] =
            round($interestScore, 2);

        $destination["budget_score"] =
            round($budgetScore, 2);

        $destination["season_score"] =
            round($seasonScore, 2);

        $destination["rating_score"] =
            round($ratingScore, 2);

        $destination["preference_score"] =
            round($preferenceScore, 2);

        $destination["season_status"] =
            $seasonResult["status"];

        $destination["average_rating"] =
            $averageRating !== null
                ? round($averageRating, 2)
                : null;

        $destination["review_count"] = $reviewCount;

        $destination["preference_reason"] =
            $preferenceReason;

        $destination["recommendation_reasons"] =
            $reasons;

        $destination["recommendation_reason"] =
            implode(" ", $reasons);

        $recommendations[] = $destination;
    }

    // Rank by score, then cost, then destination ID.
    usort(
        $recommendations,
        static function (array $a, array $b): int {

            $scoreComparison =
                $b["recommendation_score"] <=>
                $a["recommendation_score"];

            if ($scoreComparison !== 0) {
                return $scoreComparison;
            }

            $costComparison =
                $a["total_cost"] <=> $b["total_cost"];

            if ($costComparison !== 0) {
                return $costComparison;
            }

            return (int) $a["id"] <=> (int) $b["id"];
        }
    );

    return $recommendations;
}
