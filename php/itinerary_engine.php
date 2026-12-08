<?php

declare(strict_types=1);

require_once __DIR__ . '/budget_engine.php';
require_once __DIR__ . '/recommendation_engine.php';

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
   SUPPORTED TRAVEL MONTHS
========================================= */

function getItineraryMonths(): array
{
    return [
        0 => 'Any month',
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December'
    ];
}


/* =========================================
   NORMALIZE MULTIPLE TRAVEL INTERESTS
========================================= */

function normalizeItineraryInterests(
    string|array $interests
): array {

    if (is_string($interests)) {
        $interests = [$interests];
    }

    if (
        count($interests) < 1 ||
        count($interests) > count(getItineraryInterests())
    ) {
        throw new InvalidArgumentException(
            'Please select valid travel interests.'
        );
    }

    $allowedInterests = getItineraryInterests();

    $normalized = [];

    foreach ($interests as $interest) {

        if (
            !is_string($interest) ||
            !in_array(
                $interest,
                $allowedInterests,
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid travel interest.'
            );
        }

        $normalized[] = $interest;
    }


    /* Remove duplicate interests */

    $normalized = array_values(
        array_unique($normalized)
    );


    /* All Interests cannot be combined
       with specific interests */

    if (in_array('Any', $normalized, true)) {

        if (count($normalized) > 1) {
            throw new InvalidArgumentException(
                'Select All Interests or specific interests, not both.'
            );
        }

        return ['Any'];
    }

    return $normalized;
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
    string|array $interest,
    int $travellers,
    int $remainingActivityBudget
): ?array {

    $selectedInterests = normalizeItineraryInterests(
        $interest
    );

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


        /* Check whether activity matches
           selected travel interests */

        $matchesInterest = (

            !in_array(
                'Any',
                $selectedInterests,
                true
            ) &&

            in_array(
                $activity['category'],
                $selectedInterests,
                true
            )
        );


        /* Reward matching travel interests */

        if ($matchesInterest) {
            $score += 100;
        }


        /* Reward exact visiting time */

        if ($activity['preferred_time'] === $time) {
            $score += 20;
        }


        /* Reward free activities */

        if ($totalCost === 0) {
            $score += 10;
        }


        /* Select highest-scoring activity */

        if ($score > $bestScore) {

            $bestScore = $score;

            $bestActivity = [

                'id' => $id,

                'name' => $activity['activity_name'],

                'description' =>
                    $activity['description'] ?? '',

                'category' =>
                    $activity['category'],

                'preferred_time' =>
                    $activity['preferred_time'],

                'scheduled_time' => $time,

                'duration_minutes' => $duration,

                'cost_per_person_paise' =>
                    $costPerPerson,

                'cost_paise' => $totalCost,

                'matches_interest' =>
                    $matchesInterest,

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
    string|array $interest = 'Any',
    int $travelMonth = 0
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


    /* Validate and normalize travel interests */

    $selectedInterests = normalizeItineraryInterests(
        $interest
    );


    /* Validate preferred travel month */

    if ($travelMonth < 0 || $travelMonth > 12) {

        throw new InvalidArgumentException(
            'Invalid travel month.'
        );
    }


    /* Get selected month name */

    $months = getItineraryMonths();

    $travelMonthName = $months[$travelMonth];


    /* =====================================
       FETCH DESTINATION INFORMATION
    ===================================== */

    $stmt = $conn->prepare(
        "SELECT
            id,
            name,
            state,
            category,
            best_season,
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
       SEASONAL TRAVEL SUITABILITY

       Reuse the recommendation engine.
       Seasonal suitability applies to the
       destination, not individual activities.
    ===================================== */

    $bestSeason = $destination['best_season'] ?? null;

    $seasonInformation =
        calculateRecommendationSeasonScore(
            $bestSeason,
            $travelMonth
        );


    /* =====================================
       FETCH AVAILABLE ACTIVITIES
    ===================================== */

    $activities = getDestinationActivities(
        $conn,
        $destinationId
    );


    /* =====================================
       SMART ACTIVITY BUDGET
    ===================================== */

    $budgetAllocation = allocateSmartBudget(
        $budgetPaise
    );

    $activityBudget =
        $budgetAllocation['sightseeing'];

    $remainingActivityBudget = $activityBudget;

    $usedActivities = [];

    $itinerary = [];

    $totalActivityCost = 0;

    $totalActivityDuration = 0;

    $matchedActivities = 0;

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

        $dailyActivityDetails = [];

        $dailyActivityCost = 0;

        $dailyActivityDuration = 0;

        $isFlexible = false;


        /* Generate morning, afternoon
           and evening activities */

        foreach ($timeSlots as $time) {

            $slot = strtolower($time);

            $activity = selectItineraryActivity(
                $activities,
                $usedActivities,
                $time,
                $selectedInterests,
                $travellers,
                $remainingActivityBudget
            );

            if ($activity !== null) {

                /* Mark activity as used */

                $usedActivities[$activity['id']] = true;


                /* Preserve existing activity name */

                $dailyActivities[$slot] =
                    $activity['name'];


                /* Store detailed activity information */

                $dailyActivityDetails[$slot] =
                    $activity;


                /* Update daily activity cost */

                $dailyActivityCost +=
                    $activity['cost_paise'];


                /* Update daily activity duration */

                $dailyActivityDuration +=
                    $activity['duration_minutes'];


                /* Update remaining activity budget */

                $remainingActivityBudget -=
                    $activity['cost_paise'];


                /* Count interest-matched activities */

                if ($activity['matches_interest']) {
                    $matchedActivities++;
                }

            } else {

                /* Add flexible activity suggestion */

                $dailyActivities[$slot] =
                    getFlexibleItineraryActivity(
                        $time,
                        $day
                    );


                /* Flexible activities have unknown
                   costs and durations */

                $dailyActivityDetails[$slot] = null;

                $isFlexible = true;

                $flexibleSlots++;
            }
        }


        /* Update total activity cost */

        $totalActivityCost += $dailyActivityCost;


        /* Update total planned activity duration */

        $totalActivityDuration +=
            $dailyActivityDuration;


        /* Store generated travel day */

        $itinerary[] = [

            'day' => $day,

            'morning' =>
                $dailyActivities['morning'],

            'afternoon' =>
                $dailyActivities['afternoon'],

            'evening' =>
                $dailyActivities['evening'],

            'flexible' => $isFlexible,

            'activity_cost_paise' =>
                $dailyActivityCost,

            'activity_duration_minutes' =>
                $dailyActivityDuration,

            'activity_details' =>
                $dailyActivityDetails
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

        /* Destination information */

        'destination_id' => $destinationId,

        'destination_name' =>
            $destination['name'],

        'state' => $destination['state'],

        'destination_category' =>
            $destination['category'],


        /* Travel information */

        'days' => $days,

        'travellers' => $travellers,

        'interest' =>
            implode(', ', $selectedInterests),

        'interests' => $selectedInterests,


        /* Seasonal information */

        'travel_month' => $travelMonth,

        'travel_month_name' => $travelMonthName,

        'best_season' => $bestSeason,

        'season_score' =>
            $seasonInformation['score'],

        'season_status' =>
            $seasonInformation['status'],

        'season_reason' =>
            $seasonInformation['reason'],


        /* Budget information */

        'budget_paise' => $budgetPaise,

        'estimated_trip_cost_paise' =>
            $estimatedTripCost,

        'estimated_trip_within_budget' =>
            $estimatedTripCost === null
                ? null
                : $estimatedTripCost <= $budgetPaise,

        'activity_budget_paise' =>
            $activityBudget,

        'total_activity_cost_paise' =>
            $totalActivityCost,

        'remaining_activity_budget_paise' =>
            $remainingActivityBudget,


        /* Activity statistics */

        'available_activities' =>
            count($activities),

        'selected_activities' =>
            count($usedActivities),

        'matched_activities' =>
            $matchedActivities,

        'total_activity_duration_minutes' =>
            $totalActivityDuration,

        'flexible_slots' =>
            $flexibleSlots,


        /* Complete day-by-day itinerary */

        'itinerary' => $itinerary
    ];
}