-- Bharat Explorer
-- Intelligent Itinerary Activity Seed Data
-- Sample planning costs, not verified travel prices.
-- Run after creating the schema and adding destinations.

INSERT INTO destination_activities
(
    destination_id,
    activity_name,
    category,
    preferred_time,
    estimated_cost_per_person,
    duration_minutes,
    priority
)
SELECT
    d.id,
    a.activity_name,
    a.category,
    a.preferred_time,
    a.estimated_cost,
    a.duration_minutes,
    a.priority
FROM destinations d
INNER JOIN (

    SELECT
        'Goa Beaches' AS destination_name,
        'Calangute Beach' AS activity_name,
        'Beach' AS category,
        'Morning' AS preferred_time,
        0.00 AS estimated_cost,
        120 AS duration_minutes,
        10 AS priority

    UNION ALL SELECT
        'Goa Beaches', 'Baga Beach',
        'Beach', 'Afternoon', 0, 120, 9

    UNION ALL SELECT
        'Goa Beaches', 'Fort Aguada',
        'Historical', 'Morning', 50, 90, 8

    UNION ALL SELECT
        'Goa Beaches', 'Anjuna Beach',
        'Beach', 'Evening', 0, 120, 8

    UNION ALL SELECT
        'Goa Beaches', 'Basilica of Bom Jesus',
        'Religious', 'Morning', 0, 90, 9

    UNION ALL SELECT
        'Goa Beaches', 'Panaji Sightseeing',
        'Historical', 'Afternoon', 200, 120, 7

    UNION ALL SELECT
        'Mangalore', 'Panambur Beach',
        'Beach', 'Morning', 0, 120, 10

    UNION ALL SELECT
        'Mangalore', 'Kadri Temple',
        'Religious', 'Afternoon', 0, 60, 8

    UNION ALL SELECT
        'Mangalore', 'Tannirbhavi Beach',
        'Beach', 'Evening', 0, 120, 9

    UNION ALL SELECT
        'Mangalore', 'Pilikula Nisargadhama',
        'Nature', 'Morning', 150, 180, 8

    UNION ALL SELECT
        'Mangalore', 'St. Aloysius Chapel',
        'Historical', 'Afternoon', 0, 60, 7

    UNION ALL SELECT
        'Mangalore', 'Mangaladevi Temple',
        'Religious', 'Evening', 0, 60, 7

    UNION ALL SELECT
        'Gokarna', 'Om Beach',
        'Beach', 'Morning', 0, 120, 10

    UNION ALL SELECT
        'Gokarna', 'Kudle Beach',
        'Beach', 'Evening', 0, 120, 9

    UNION ALL SELECT
        'Gokarna', 'Mahabaleshwar Temple',
        'Religious', 'Morning', 0, 60, 9

    UNION ALL SELECT
        'Gokarna', 'Beach Trek',
        'Adventure', 'Afternoon', 300, 180, 8

    UNION ALL SELECT
        'Gokarna', 'Local Market',
        'Shopping', 'Afternoon', 200, 90, 7

    UNION ALL SELECT
        'Gokarna', 'Gokarna Main Beach',
        'Beach', 'Evening', 0, 90, 8

) a ON d.name = a.destination_name

WHERE d.is_active = 1

AND NOT EXISTS (
    SELECT 1
    FROM destination_activities existing
    WHERE existing.destination_id = d.id
    AND existing.activity_name = a.activity_name
);