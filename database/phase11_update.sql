-- =====================================================================
-- phase11_update.sql   (Phase 11: timed questions and speed points)
--
-- RUN THIS ONCE on your existing birthdayquiz database (phpMyAdmin -> birthdayquiz -> SQL tab).
-- It only changes things so the game can time a question to a fraction of a second.
--   * If it says "Duplicate column name 'TimeLimit'", you already ran it. Do not run it again.
--   * Do NOT run schema.sql on a database you want to keep: schema.sql wipes everything.
--
-- After this, run games_content.sql ONCE to load the updated questions AND the answer key.
-- =====================================================================

USE birthdayquiz;

-- Times with 3 decimals (milliseconds). Needed so "who answered first" is fair.
ALTER TABLE rooms MODIFY QuestionOpenedAt Datetime(3) NULL;
ALTER TABLE answers MODIFY AnsweredAt Datetime(3) NOT NULL;

-- Every question gets its own time limit, in seconds (the default is 20).
ALTER TABLE questions ADD TimeLimit Integer NOT NULL DEFAULT 20;

-- The old "leaderboard" step is now called "revealed" (the host reveals the answer, and the
-- leaderboard appears with it). This changes any room that was stuck on the old name.
UPDATE rooms SET QuestionState = 'revealed' WHERE QuestionState = 'leaderboard';
