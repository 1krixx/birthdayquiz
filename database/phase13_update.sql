-- =====================================================================
-- phase13_update.sql   (Phase 13: remove "Younger or Older" and "Ever or Never")
--
-- RUN THIS ONCE on a database you already have (XAMPP, and the same on Aiven).
-- It KEEPS everything else: your answer key for "This or That" and "Who Knows Best",
-- your host account, and the wishes and guest book from finished games.
--
--   * It removes the two sections, their questions, their saved answers, and renumbers the rest
--     so the game goes 1 to 29.
--   * It closes any room that is still open (lobby / playing / results), because the question
--     numbers change. Finished rooms are left alone.
--   * If you run it a second time nothing bad happens: there is nothing left to remove, and the
--     numbers are put in order again.
--
-- Do NOT run schema.sql or online_setup.sql on a database you want to keep: they erase everything.
--
-- Afterwards run this to check:   SELECT COUNT(*) FROM questions;     (it must say 29)
-- =====================================================================

USE birthdayquiz;

-- MySQL Workbench has a "safe updates" setting that refuses changes without a key in the WHERE.
-- We switch it off for this script and back on at the end.
SET SQL_SAFE_UPDATES = 0;

-- 1. Close open rooms (the question numbers are about to change).
UPDATE rooms SET Status = 'closed' WHERE Status IN ('lobby', 'playing', 'results');

-- 2. Remove the two sections. Order matters: answers first, then questions, then the sections.
DELETE FROM answers
WHERE QuestionID IN (SELECT QuestionID FROM questions
                     WHERE SectionID IN (SELECT SectionID FROM sections
                                         WHERE Title IN ('Younger or Older', 'Ever or Never')));

DELETE FROM sectionreviews
WHERE SectionID IN (SELECT SectionID FROM sections WHERE Title IN ('Younger or Older', 'Ever or Never'));

DELETE FROM questions
WHERE SectionID IN (SELECT SectionID FROM sections WHERE Title IN ('Younger or Older', 'Ever or Never'));

DELETE FROM sections WHERE Title IN ('Younger or Older', 'Ever or Never');

-- 3. Renumber the questions 1, 2, 3 ... (keeping their order).
--    First move every number far away (so two questions never have the same number for a moment),
--    then number them again from 1.
UPDATE questions SET Position = Position + 1000 WHERE Position IS NOT NULL;
SET @n = 0;
UPDATE questions SET Position = (@n := @n + 1) WHERE Position IS NOT NULL ORDER BY Position;

-- 4. Renumber the sections the same way (This or That = 1, Who Knows Best = 2).
SET @s = 0;
UPDATE sections SET SortOrder = (@s := @s + 1) ORDER BY SortOrder, SectionID;

SET SQL_SAFE_UPDATES = 1;

-- Check: these should show 2 sections and 29 questions.
SELECT Title, SortOrder FROM sections ORDER BY SortOrder;
SELECT COUNT(*) AS Questions, MIN(Position) AS FirstPosition, MAX(Position) AS LastPosition FROM questions;
