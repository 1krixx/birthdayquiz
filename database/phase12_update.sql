-- =====================================================================
-- phase12_update.sql   (Phase 12: skip a question / skip ahead)
--
-- RUN THIS ONCE on EVERY database you use:
--   * your XAMPP database (phpMyAdmin -> birthdayquiz -> SQL tab)
--   * your online Aiven database (MySQL Workbench)
-- It adds one column that remembers which question the host skipped from.
--   * If it says "Duplicate column name 'SkippedFrom'", you already ran it. That is fine.
--   * It does NOT touch your questions, answer key or players.
-- (A brand new database made with the new schema.sql or online_setup.sql already has it.)
-- =====================================================================

USE birthdayquiz;

ALTER TABLE rooms ADD SkippedFrom Integer NULL;
