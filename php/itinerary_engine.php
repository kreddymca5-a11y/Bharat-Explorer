<?php

declare(strict_types=1);

/* =========================================
   BHARAT EXPLORER
   INTELLIGENT ITINERARY ENGINE
========================================= */


/* =========================================
   CONVERT DATABASE COST TO PAISE
========================================= */

function itineraryCostToPaise($value): ?int
{
    if ($value === null) {
        return null;
    }

    $value = trim((string)$value);

    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value)) {
        return null;
    }

    $parts = explode('.', $value, 2);

    return ((int)$parts[0] * 100)
        + (int)str_pad($parts[1] ?? '', 2, '0');
}


/* =========================================
   SUPPORTED TRAVEL INTERESTS
========================================= */

function getItineraryInterests(): array
{
    return [
        'Any',
        'Beach',
        'Historical',
        'Nature',
        'Religious',
        'Hill Station',
        'Adventure',
        'Wildlife',
        'Shopping',
        'Food',
        'Relaxation'
    ];
}


/* =========================================
   FETCH ACTIVE DESTINATION ACTIVITIES
========================================= */

function getDestinationActivities(
    PDO $conn,
    int $destinationId
): array {

    $stmt = $conn->prepare(
        "SELECT
            a.id,
            a.activity_name,
            a.description,
            a.category,
            a.preferred_time,
            a.estimated_cost_per_person,
            a.duration_minutes,
            a.priority
         FROM destination_activities a
         INNER JOIN destinations d
            ON a.destination_id = d.id
         WHERE a.destination_id = :destination_id
           AND a.is_active = 1
           AND d.is_active = 1
         ORDER BY a.priority DESC, a.id ASC"
    );

    $stmt->execute([
        ':destination_id' => $destinationId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


/* =========================================
   SELECT BEST AVAILABLE ACTIVITY
========================================= */

function selectItineraryActivity(
    array $activities,
    array $usedActivities,
    string $time,
    string $interest,
    int $travellers,
    int $remainingActivityBudget
): ?array {

    $bestActivity = null;

    $bestScore = PHP_INT_MIN;

    foreach ($activities as $activity) {

        $id = (int)$activity['id'];

        /* Prevent repeated activities */

        if (isset($usedActivities[$id])) {
            continue;
        }

        /* Match preferred visiting time */

        if (
            $activity['preferred_time'] !== $time &&
            $activity['preferred_time'] !== 'Anytime'
        ) {
            continue;
        }

        /* Limit activities to three hours per slot */

        $duration = (int)$activity['duration_minutes'];

        if ($duration < 1 || $duration > 180) {
            continue;
        }

        /* Calculate activity cost */

        $costPerPerson = itineraryCostToPaise(
            $activity['estimated_cost_per_person']
        );

        /* Unknown prices are not treated as free */

        if ($costPerPerson === null) {
            continue;
        }

        $totalCost = $costPerPerson * $travellers;

        /* Check available activity budget */

        if ($totalCost > $remainingActivityBudget) {
            continue;
        }

        /* Calculate recommendation score */

        $score = (int)$activity['priority'] * 10;

        /* Reward matching travel interests */

        if (
            $interest !== 'Any' &&
            $activity['category'] === $interest
        ) {
            $score += 100;
        }

        /* Reward exact visiting time */

        if ($activity['preferred_time'] === $time) {
            $score += 20;
        }

        /* Reward affordable activities */

        if ($totalCost === 0) {
            $score += 10;
        }

        /* Select highest-scoring activity */

        if ($score > $bestScore) {

            $bestScore = $score;

            $bestActivity = [
                'id' => $id,

                'name' => $activity['activity_name'],

                'category' => $activity['category'],

                'duration_minutes' => $duration,

                'cost_paise' => $totalCost,

                'score' => $score
            ];
        }
    }

    return $bestActivity;
}


/* =========================================
   FLEXIBLE ACTIVITIES
========================================= */

function getFlexibleItineraryActivity(
    string $time,
    int $day
): string {

    $options = [

        'Morning' => [
            'Explore a nearby public attraction',
            'Take a relaxed local sightseeing walk',
            'Choose an optional cultural experience',
            'Enjoy a flexible morning'
        ],

        'Afternoon' => [
            'Explore local markets or neighbourhoods',
            'Choose an optional nearby attraction',
            'Allow time for lunch and relaxation',
            'Plan an activity within your remaining budget'
        ],

        'Evening' => [
            'Enjoy a relaxed evening',
            'Explore the local area at your own pace',
            'Review your travel expenses',
            'Relax at your accommodation'
        ]
    ];

    $items = $options[$time] ?? [
        'Enjoy flexible leisure time'
    ];

    return $items[
        ($day - 1) % count($items)
    ];
}


/* =========================================
   GENERATE INTELLIGENT ITINERARY
========================================= */

function generateIntelligentItinerary(
    PDO $conn,
    int $destinationId,
    int $days,
    int $travellers,
    int $budgetPaise,
    string $interest = 'Any'
): array {

    /* Validate destination */

    if ($destinationId < 1) {
        throw new InvalidArgumentException(
            'Invalid destination.'
        );
    }

    /* Validate duration */

    if ($days < 1 || $days > 15) {
        throw new InvalidArgumentException(
            'Travel duration must be between 1 and 15 days.'
        );
    }

    /* Validate travellers */

    if ($travellers < 1 || $travellers > 100) {
        throw new InvalidArgumentException(
            'Travellers must be between 1 and 100.'
        );
    }

    /* Validate budget */

    if (
        $budgetPaise < 50000 ||
        $budgetPaise > 1000000000
    ) {
        throw new InvalidArgumentException(
            'Invalid travel budget.'
        );
    }

    /* Validate interest */

    if (
        !in_array(
            $interest,
            getItineraryInterests(),
            true
        )
    ) {
        throw new InvalidArgumentException(
            'Invalid travel interest.'
        );
    }


    /* =====================================
       FETCH DESTINATION INFORMATION
    ===================================== */

    $stmt = $conn->prepare(
        "SELECT
            id,
            name,
            state,
            category,
            daily_cost_per_person
         FROM destinations
         WHERE id = :id
           AND is_active = 1
         LIMIT 1"
    );

    $stmt->execute([
        ':id' => $destinationId
    ]);

    $destination = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$destination) {
        throw new InvalidArgumentException(
            'Active destination not found.'
        );
    }


    /* =====================================
       FETCH AVAILABLE ACTIVITIES
    ===================================== */

    $activities = getDestinationActivities(
        $conn,
        $destinationId
    );


    /* =====================================
       ACTIVITY BUDGET
       Reserve 15% for sightseeing
    ===================================== */

    $activityBudget = intdiv(
        $budgetPaise * 15,
        100
    );

    $remainingActivityBudget = $activityBudget;

    $usedActivities = [];

    $itinerary = [];

    $totalActivityCost = 0;

    $flexibleSlots = 0;

    $timeSlots = [
        'Morning',
        'Afternoon',
        'Evening'
    ];


    /* =====================================
       GENERATE EACH TRAVEL DAY
    ===================================== */

    for ($day = 1; $day <= $days; $day++) {

        $dailyActivities = [];

        $dailyActivityCost = 0;

        $isFlexible = false;

        foreach ($timeSlots as $time) {

            $activity = selectItineraryActivity(
                $activities,
                $usedActivities,
                $time,
                $interest,
                $travellers,
                $remainingActivityBudget
            );

            if ($activity !== null) {

                $usedActivities[$activity['id']] = true;

                $dailyActivities[strtolower($time)] =
                    $activity['name'];

                $dailyActivityCost +=
                    $activity['cost_paise'];

                $remainingActivityBudget -=
                    $activity['cost_paise'];

            } else {

                $dailyActivities[strtolower($time)] =
                    getFlexibleItineraryActivity(
                        $time,
                        $day
                    );

                $isFlexible = true;

                $flexibleSlots++;
            }
        }

        $totalActivityCost += $dailyActivityCost;

        $itinerary[] = [

            'day' => $day,

            'morning' => $dailyActivities['morning'],

            'afternoon' => $dailyActivities['afternoon'],

            'evening' => $dailyActivities['evening'],

            'flexible' => $isFlexible,

            'activity_cost_paise' => $dailyActivityCost
        ];
    }


    /* =====================================
       BASE DESTINATION COST ESTIMATE
    ===================================== */

    $dailyCost = itineraryCostToPaise(
        $destination['daily_cost_per_person']
    );

    $estimatedTripCost = null;

    if ($dailyCost !== null && $dailyCost > 0) {

        $estimatedTripCost =
            $dailyCost * $days * $travellers;
    }


    /* =====================================
       RETURN GENERATED ITINERARY
    ===================================== */

    return [

        'destination_id' => $destinationId,

        'destination_name' => $destination['name'],

        'state' => $destination['state'],

        'days' => $days,

        'travellers' => $travellers,

        'interest' => $interest,

        'budget_paise' => $budgetPaise,

        'estimated_trip_cost_paise' => $estimatedTripCost,

        'estimated_trip_within_budget' =>
            $estimatedTripCost === null
                ? null
                : $estimatedTripCost <= $budgetPaise,

        'activity_budget_paise' => $activityBudget,

        'total_activity_cost_paise' => $totalActivityCost,

        'remaining_activity_budget_paise' =>
            $remainingActivityBudget,

        'available_activities' => count($activities),

        'selected_activities' => count($usedActivities),

        'flexible_slots' => $flexibleSlots,

        'itinerary' => $itinerary
    ];
}