-- Bharat Explorer
-- Migration 002
-- Intelligent Itinerary Generation
-- Apply only once to a database without these changes.

CREATE TABLE destination_activities (
    id INT NOT NULL AUTO_INCREMENT,
    destination_id INT NOT NULL,
    activity_name VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,

    category ENUM(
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
    ) NOT NULL,

    preferred_time ENUM(
        'Morning',
        'Afternoon',
        'Evening',
        'Anytime'
    ) NOT NULL DEFAULT 'Anytime',

    estimated_cost_per_person DECIMAL(10,2)
        DEFAULT NULL,

    duration_minutes SMALLINT UNSIGNED
        NOT NULL DEFAULT 60,

    priority TINYINT UNSIGNED
        NOT NULL DEFAULT 5,

    is_active TINYINT(1)
        NOT NULL DEFAULT 1,

    created_at TIMESTAMP
        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY uq_destination_activity (
        destination_id,
        activity_name
    ),

    CONSTRAINT fk_activity_destination
        FOREIGN KEY (destination_id)
        REFERENCES destinations(id)
        ON DELETE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;


-- Add traveller count to saved itineraries.
-- NULL preserves unknown traveller counts
-- for previously saved itineraries.

ALTER TABLE saved_itineraries
ADD COLUMN number_of_travellers SMALLINT UNSIGNED
NULL DEFAULT NULL
AFTER travel_days;