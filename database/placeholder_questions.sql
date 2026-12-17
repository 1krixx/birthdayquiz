-- =====================================================================
-- placeholder_questions.sql (demo questions only)
--
-- Run schema.sql first, then run this script in phpMyAdmin.
-- Safe to rerun: only previously inserted PLACEHOLDER questions are removed.
-- Demo questions are added after any existing questions, so Positions remain unique.
--
-- To remove the demo questions later, rerun this script after removing or
-- replacing the INSERT section below. The cleanup deletes only marked demo rows.
-- =====================================================================

USE birthdayquiz;

START TRANSACTION;

-- Remove answers and questions from a previous run of this demo seed only.
DELETE FROM answers
WHERE QuestionID IN (
    SELECT QuestionID
    FROM questions
    WHERE QuestionText LIKE 'PLACEHOLDER question %'
);

DELETE FROM questions
WHERE QuestionText LIKE 'PLACEHOLDER question %';

-- Remove the demo sections only if no remaining question uses them.
DELETE FROM sections
WHERE Title IN (
    'PLACEHOLDER Section 1: Warm-up',
    'PLACEHOLDER Section 2: Getting personal'
)
AND NOT EXISTS (
    SELECT 1
    FROM questions
    WHERE questions.SectionID = sections.SectionID
);

-- Recreate the demo sections if they are not already present.
INSERT INTO sections (Title)
SELECT 'PLACEHOLDER Section 1: Warm-up'
WHERE NOT EXISTS (
    SELECT 1 FROM sections WHERE Title = 'PLACEHOLDER Section 1: Warm-up'
);

INSERT INTO sections (Title)
SELECT 'PLACEHOLDER Section 2: Getting personal'
WHERE NOT EXISTS (
    SELECT 1 FROM sections WHERE Title = 'PLACEHOLDER Section 2: Getting personal'
);

-- Look up actual IDs instead of assuming they are 1 and 2.
SET @warmup_section = (
    SELECT SectionID FROM sections
    WHERE Title = 'PLACEHOLDER Section 1: Warm-up'
    ORDER BY SectionID LIMIT 1
);

SET @personal_section = (
    SELECT SectionID FROM sections
    WHERE Title = 'PLACEHOLDER Section 2: Getting personal'
    ORDER BY SectionID LIMIT 1
);

-- Append after existing questions so these rows do not collide with their Positions.
SET @first_position = (
    SELECT COALESCE(MAX(Position), 0) + 1 FROM questions
);

INSERT INTO questions
    (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points)
VALUES
    (@warmup_section, @first_position, 'choice',
     'PLACEHOLDER question 1: Which colour is the right answer in this demo? (Blue)',
     CONCAT('Red', CHAR(10), 'Blue', CHAR(10), 'Green', CHAR(10), 'Yellow'), '2', 100),
    (@warmup_section, @first_position + 1, 'choice',
     'PLACEHOLDER question 2: This is a true or false demo question. Pick True.',
     CONCAT('True', CHAR(10), 'False'), '1', 100),
    (@personal_section, @first_position + 2, 'text',
     'PLACEHOLDER question 3: Type any word to test typed answers.',
     '', '', 100),
    (@personal_section, @first_position + 3, 'choice',
     'PLACEHOLDER question 4: A demo question with three options. Pick the middle one.',
     CONCAT('Left', CHAR(10), 'Middle', CHAR(10), 'Right'), '2', 100);

COMMIT;
