-- =====================================================================
-- phase8_9_update.sql
--
-- One-time migration for an existing Phase 7 Birthday Quiz database.
-- Keeps all existing accounts, rooms, players, questions, and answers.
-- Run in phpMyAdmin with no database selected.
--
-- For a new installation, use schema.sql instead.
-- Do not run this more than once: the columns must not already exist.
-- =====================================================================

USE birthdayquiz;

-- The host results screen uses this to track the podium reveal progress.
ALTER TABLE rooms
    ADD COLUMN RevealStep Integer NOT NULL DEFAULT 0;

-- Phase 8+ scoring stores the correctness and points earned with each answer.
-- Existing answer rows are preserved and receive the defaults (0).
ALTER TABLE answers
    ADD COLUMN IsCorrect Tinyint(1) NOT NULL DEFAULT 0,
    ADD COLUMN PointsAwarded Integer NOT NULL DEFAULT 0;
