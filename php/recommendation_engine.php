<?php

declare(strict_types=1);

function getTravelRecommendations(
    PDO $conn,
    float $budget,
    int $days,
    int $travellers,
    string $interest
): array {

    // Supported travel interests
    $allowedCategories = [
        "Beach",
        "Historical",
        "Nature",
        "Religious",
        "Hill Station",
        "Adventure",
        "Wildlife"
    ];

    // Validate input
    if (
        !is_finite($budget) ||
        $budget < 1 ||
        $budget > 10000000 ||
        $days < 1 ||
        $days > 365 ||
        $travellers < 1 ||
        $travellers > 100 ||
        !in_array($interest, $allowedCategories, true)
    ) {
        throw new InvalidArgumentException(
            "Invalid travel preferences."
        );
    }

    // Retrieve matching active destinations
    // Use daily cost instead of existing trip cost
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

    // Convert budget into paise
    $budgetPaise = (int) round($budget * 100);

    foreach ($destinations as $destination) {

        // Daily expense per person in paise
        $dailyCostPaise = (int) round(
            (float) $destination["daily_cost_per_person"] * 100
        );

        // Calculate total trip expense
        $totalCostPaise =
            $dailyCostPaise * $days * $travellers;

        // Include only affordable destinations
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