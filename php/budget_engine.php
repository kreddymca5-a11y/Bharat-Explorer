<?php

declare(strict_types=1);

/* =========================================
   BHARAT EXPLORER
   SMART DAILY BUDGET ENGINE
========================================= */


/* =========================================
   DISTRIBUTE MONEY WITHOUT ROUNDING LOSS
========================================= */

function distributeBudgetPaise(
    int $amountPaise,
    int $days
): array {

    if ($amountPaise < 0 || $days < 1 || $days > 15) {

        throw new InvalidArgumentException(
            'Invalid budget distribution values.'
        );
    }

    $baseAmount = intdiv($amountPaise, $days);

    $remainder = $amountPaise % $days;

    $distribution = [];

    for ($day = 1; $day <= $days; $day++) {

        $distribution[$day] = $baseAmount;

        if ($day <= $remainder) {

            $distribution[$day]++;
        }
    }

    return $distribution;
}


/* =========================================
   ALLOCATE BUDGET BY CATEGORY
========================================= */

function allocateSmartBudget(
    int $budgetPaise
): array {

    if (
        $budgetPaise < 50000 ||
        $budgetPaise > 1000000000
    ) {

        throw new InvalidArgumentException(
            'Invalid total budget.'
        );
    }

    $percentages = [

        'hotel' => 40,

        'food' => 25,

        'transport' => 20,

        'sightseeing' => 15,

        'other' => 0
    ];

    $allocation = [];

    $remainders = [];

    $allocatedTotal = 0;

    foreach ($percentages as $category => $percentage) {

        $weightedAmount = $budgetPaise * $percentage;

        $allocation[$category] = intdiv(
            $weightedAmount,
            100
        );

        $remainders[$category] =
            $weightedAmount % 100;

        $allocatedTotal += $allocation[$category];
    }

    /* Distribute remaining paise accurately */

    $remaining = $budgetPaise - $allocatedTotal;

    arsort($remainders);

    foreach ($remainders as $category => $remainder) {

        if ($remaining <= 0) {
            break;
        }

        $allocation[$category]++;

        $remaining--;
    }

    return $allocation;
}


/* =========================================
   GENERATE SMART DAILY BUDGET
========================================= */

function generateSmartDailyBudget(
    array $generatedItinerary
): array {

    /* Validate required information */

    $requiredFields = [

        'days',

        'travellers',

        'budget_paise',

        'itinerary'
    ];

    foreach ($requiredFields as $field) {

        if (!array_key_exists(
            $field,
            $generatedItinerary
        )) {

            throw new InvalidArgumentException(
                'Missing itinerary field: ' . $field
            );
        }
    }

    $days = $generatedItinerary['days'];

    $travellers = $generatedItinerary['travellers'];

    $budgetPaise = $generatedItinerary['budget_paise'];

    $itinerary = $generatedItinerary['itinerary'];


    /* =====================================
       VALIDATE INPUT VALUES
    ===================================== */

    if (!is_int($days) || $days < 1 || $days > 15) {

        throw new InvalidArgumentException(
            'Invalid travel duration.'
        );
    }

    if (
        !is_int($travellers) ||
        $travellers < 1 ||
        $travellers > 100
    ) {

        throw new InvalidArgumentException(
            'Invalid traveller count.'
        );
    }

    if (
        !is_int($budgetPaise) ||
        $budgetPaise < 50000 ||
        $budgetPaise > 1000000000
    ) {

        throw new InvalidArgumentException(
            'Invalid travel budget.'
        );
    }

    if (
        !is_array($itinerary) ||
        count($itinerary) !== $days
    ) {

        throw new InvalidArgumentException(
            'Invalid itinerary days.'
        );
    }


    /* =====================================
       CALCULATE CATEGORY ALLOCATIONS
    ===================================== */

    $allocation = allocateSmartBudget(
        $budgetPaise
    );


    /* =====================================
       DISTRIBUTE ESSENTIAL EXPENSES
    ===================================== */

    $hotelDistribution = distributeBudgetPaise(
        $allocation['hotel'],
        $days
    );

    $foodDistribution = distributeBudgetPaise(
        $allocation['food'],
        $days
    );

    $transportDistribution = distributeBudgetPaise(
        $allocation['transport'],
        $days
    );

    $otherDistribution = distributeBudgetPaise(
        $allocation['other'],
        $days
    );


    /* =====================================
       PREPARE DAILY BUDGET
    ===================================== */

    $dailyBudget = [];

    $totalActivityCost = 0;

    $totalPlannedAmount = 0;

    $usedDays = [];

    foreach ($itinerary as $item) {

        if (
            !is_array($item) ||
            !isset(
                $item['day'],
                $item['activity_cost_paise']
            )
        ) {

            throw new InvalidArgumentException(
                'Invalid itinerary activity information.'
            );
        }

        $day = $item['day'];

        $activityCost = $item['activity_cost_paise'];

        if (
            !is_int($day) ||
            $day < 1 ||
            $day > $days ||
            isset($usedDays[$day])
        ) {

            throw new InvalidArgumentException(
                'Invalid or duplicate itinerary day.'
            );
        }

        if (
            !is_int($activityCost) ||
            $activityCost < 0 ||
            $activityCost > $budgetPaise
        ) {

            throw new InvalidArgumentException(
                'Invalid activity cost.'
            );
        }

        $usedDays[$day] = true;

        $hotel = $hotelDistribution[$day];

        $food = $foodDistribution[$day];

        $transport = $transportDistribution[$day];

        $other = $otherDistribution[$day];

        $sightseeing = $activityCost;


        /* Calculate total daily planned amount */

        $dailyTotal =

            $hotel +

            $food +

            $transport +

            $sightseeing +

            $other;


        /* Update overall totals */

        $totalActivityCost += $sightseeing;

        $totalPlannedAmount += $dailyTotal;


        /* Store daily budget information */

        $dailyBudget[$day] = [

            'day' => $day,

            'hotel_paise' => $hotel,

            'food_paise' => $food,

            'transport_paise' => $transport,

            'sightseeing_paise' => $sightseeing,

            'other_paise' => $other,

            'total_paise' => $dailyTotal,

            'per_person_paise' => intdiv(
                $dailyTotal,
                $travellers
            )
        ];
    }

    ksort($dailyBudget);


    /* =====================================
       CALCULATE REMAINING BUDGET
    ===================================== */

    $remainingBudget =

        $budgetPaise - $totalPlannedAmount;

    $remainingSightseeingBudget =

        $allocation['sightseeing'] - $totalActivityCost;


    /* =====================================
       DESTINATION COST ESTIMATE
    ===================================== */

    $estimatedTripCost =

        $generatedItinerary[
            'estimated_trip_cost_paise'
        ] ?? null;

    if (
        $estimatedTripCost !== null &&
        (
            !is_int($estimatedTripCost) ||
            $estimatedTripCost < 0
        )
    ) {

        throw new InvalidArgumentException(
            'Invalid estimated trip cost.'
        );
    }

    $estimatedShortfall = null;

    if ($estimatedTripCost !== null) {

        $estimatedShortfall = max(
            0,
            $estimatedTripCost - $budgetPaise
        );
    }


    /* =====================================
       BUDGET UTILIZATION
    ===================================== */

    $budgetUtilization = round(

        ($totalPlannedAmount / $budgetPaise) * 100,

        2
    );


    /* =====================================
       GENERATE BUDGET WARNINGS
    ===================================== */

    $warnings = [];

    if ($remainingBudget < 0) {

        $warnings[] =
            'The planned expenses exceed your total budget.';
    }

    if ($remainingSightseeingBudget < 0) {

        $warnings[] =
            'Sightseeing costs exceed the allocated budget.';
    }

    if (
        $estimatedShortfall !== null &&
        $estimatedShortfall > 0
    ) {

        $warnings[] =
            'Your budget is below the estimated destination cost.';
    }

    if ($estimatedTripCost === null) {

        $warnings[] =
            'Destination cost estimate is unavailable.';
    }

    if (
        ($generatedItinerary['flexible_slots'] ?? 0) > 0
    ) {

        $warnings[] =
            'Flexible activities may require additional expenses.';
    }


    /* =====================================
       RETURN COMPLETE BUDGET INFORMATION
    ===================================== */

    return [

        'days' => $days,

        'travellers' => $travellers,

        'budget_paise' => $budgetPaise,

        'category_allocation' => $allocation,

        'daily_budget' => array_values($dailyBudget),

        'total_hotel_paise' =>
            $allocation['hotel'],

        'total_food_paise' =>
            $allocation['food'],

        'total_transport_paise' =>
            $allocation['transport'],

        'total_sightseeing_paise' =>
            $totalActivityCost,

        'total_other_paise' =>
            $allocation['other'],

        'total_planned_paise' =>
            $totalPlannedAmount,

        'remaining_budget_paise' =>
            $remainingBudget,

        'remaining_sightseeing_paise' =>
            $remainingSightseeingBudget,

        'estimated_trip_cost_paise' =>
            $estimatedTripCost,

        'estimated_shortfall_paise' =>
            $estimatedShortfall,

        'budget_utilization' =>
            $budgetUtilization,

        'within_budget' =>
            $remainingBudget >= 0,

        'warnings' => $warnings
    ];
}