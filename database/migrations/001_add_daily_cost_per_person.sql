-- Bharat Explorer
-- Migration 001: Add daily cost per person
--
-- Back up the existing database before running.
-- Select the correct database before execution.
-- Run only if daily_cost_per_person does not exist.
-- Do not run against a fresh installation that
-- already contains the new column.

ALTER TABLE `destinations`
ADD COLUMN `daily_cost_per_person`
DECIMAL(10,2) NULL DEFAULT NULL
AFTER `estimated_cost`;