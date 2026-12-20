-- =====================================================================
-- games_content.sql  (the five games from the "Philon games" PDF)
--
-- Run it ONCE, AFTER phase10_update.sql.  It is safe to run again, BUT each run
--   * deletes all the old/demo questions and every answer given to them,
--   * deletes any answer key you typed in (you would have to enter it again),
--   * closes any room that was open.
-- The wording of every item comes from the PDF. NO correct answers are included:
-- the host enters the answer key in the app (Host dashboard -> Answer key).
-- =====================================================================

USE birthdayquiz;

UPDATE rooms SET Status = 'closed' WHERE Status IN ('lobby', 'playing', 'results');
DELETE FROM sectionreviews;
DELETE FROM answers;
DELETE FROM questions;
DELETE FROM sections;
ALTER TABLE sections AUTO_INCREMENT = 1;
ALTER TABLE questions AUTO_INCREMENT = 1;


-- ---------- 1. Younger or Older ----------
INSERT INTO sections (Title, Instructions, SortOrder, Active, NeedsReview) VALUES ('Younger or Older', 'Is the birthday honoree younger or older than these inventions?', 1, 1, 0);
INSERT INTO questions (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points, StatedNumber) VALUES
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 1, 'choice', 'Handheld Calculator', 'Younger\nOlder', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 2, 'choice', 'MTV', 'Younger\nOlder', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 3, 'choice', 'World Wide Web', 'Younger\nOlder', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 4, 'choice', 'VCR', 'Younger\nOlder', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 5, 'choice', 'Space Shuttle', 'Younger\nOlder', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 6, 'choice', 'Sony Walkman', 'Younger\nOlder', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 7, 'choice', 'Email', 'Younger\nOlder', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 8, 'choice', 'DNA Fingerprint', 'Younger\nOlder', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 9, 'choice', 'Digital Camera', 'Younger\nOlder', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 10, 'choice', 'Artificial Human Heart', 'Younger\nOlder', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 11, 'choice', 'Micro Computer', 'Younger\nOlder', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 12, 'choice', 'Amazon', 'Younger\nOlder', NULL, 100, NULL);

-- ---------- 2. Ever or Never ----------
INSERT INTO sections (Title, Instructions, SortOrder, Active, NeedsReview) VALUES ('Ever or Never', 'Tick Yes or No if you think the birthday honoree has ever...', 2, 1, 0);
INSERT INTO questions (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points, StatedNumber) VALUES
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 13, 'choice', 'Sung karaoke', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 14, 'choice', 'Flown in a helicopter', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 15, 'choice', 'Been on stage in front of a crowd', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 16, 'choice', 'Broken a bone', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 17, 'choice', 'Locked their keys in their car', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 18, 'choice', 'Made a wish at a fountain', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 19, 'choice', 'Gotten a tattoo', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 20, 'choice', 'Missed a flight', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 21, 'choice', 'Met a celebrity', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 22, 'choice', 'Snuck into a movie theater', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 23, 'choice', 'Participated in a school play', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 24, 'choice', 'Had an online friend', 'Yes\nNo', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 25, 'choice', 'Got a speeding ticket', 'Yes\nNo', NULL, 100, NULL);

-- ---------- 3. This or That ----------
INSERT INTO sections (Title, Instructions, SortOrder, Active, NeedsReview) VALUES ('This or That', 'Try to guess what the birthday honoree would prefer', 3, 1, 0);
INSERT INTO questions (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points, StatedNumber) VALUES
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 26, 'choice', 'Early bird OR Night owl', 'Early bird\nNight owl', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 27, 'choice', 'Go Out OR Stay In', 'Go Out\nStay In', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 28, 'choice', 'Horror OR Romcom', 'Horror\nRomcom', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 29, 'choice', 'Movie OR TV Show', 'Movie\nTV Show', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 30, 'choice', 'Nature OR City', 'Nature\nCity', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 31, 'choice', 'Rain OR Snow', 'Rain\nSnow', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 32, 'choice', 'Sweet OR Savory', 'Sweet\nSavory', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 33, 'choice', 'Cruise OR Camping', 'Cruise\nCamping', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 34, 'choice', 'Sunrise OR Sunset', 'Sunrise\nSunset', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 35, 'choice', 'Cook food OR Take away', 'Cook food\nTake away', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 36, 'choice', 'Hawaii OR Paris', 'Hawaii\nParis', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 37, 'choice', 'Birthday OR Christmas', 'Birthday\nChristmas', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 38, 'choice', 'Buy It OR DIY It', 'Buy It\nDIY It', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 39, 'choice', 'Vacation OR Work', 'Vacation\nWork', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 40, 'choice', 'Train OR Airplane', 'Train\nAirplane', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 41, 'choice', 'Dog OR Cat', 'Dog\nCat', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 42, 'choice', 'Sing OR Dance', 'Sing\nDance', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 43, 'choice', 'Shop online OR In-store', 'Shop online\nIn-store', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 44, 'choice', 'Dreamer OR Realist', 'Dreamer\nRealist', NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 45, 'choice', 'Salad OR Sandwich', 'Salad\nSandwich', NULL, 100, NULL);

-- ---------- 4. Over or Under ----------
INSERT INTO sections (Title, Instructions, SortOrder, Active, NeedsReview) VALUES ('Over or Under', 'Is the real number OVER or UNDER the number in the statement?', 4, 1, 0);
INSERT INTO questions (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points, StatedNumber) VALUES
((SELECT SectionID FROM sections WHERE Title = 'Over or Under'), 46, 'choice', 'The birthday honoree has 2 siblings.', 'Under\nOver', NULL, 100, 2),
((SELECT SectionID FROM sections WHERE Title = 'Over or Under'), 47, 'choice', 'The birthday cake has 3 layers.', 'Under\nOver', NULL, 100, 3),
((SELECT SectionID FROM sections WHERE Title = 'Over or Under'), 48, 'choice', 'The birthday honoree has 2 pets.', 'Under\nOver', NULL, 100, 2),
((SELECT SectionID FROM sections WHERE Title = 'Over or Under'), 49, 'choice', 'The birthday honoree''s shoe size is 10.', 'Under\nOver', NULL, 100, 10),
((SELECT SectionID FROM sections WHERE Title = 'Over or Under'), 50, 'choice', 'The birthday honoree has had 2 different jobs till now.', 'Under\nOver', NULL, 100, 2),
((SELECT SectionID FROM sections WHERE Title = 'Over or Under'), 51, 'choice', 'The birthday honoree is turning 47 this year.', 'Under\nOver', NULL, 100, 47),
((SELECT SectionID FROM sections WHERE Title = 'Over or Under'), 52, 'choice', 'The birthday honoree has received 3 birthday cards.', 'Under\nOver', NULL, 100, 3),
((SELECT SectionID FROM sections WHERE Title = 'Over or Under'), 53, 'choice', 'The birthday honoree has owned 2 cars.', 'Under\nOver', NULL, 100, 2),
((SELECT SectionID FROM sections WHERE Title = 'Over or Under'), 54, 'choice', 'The birthday party venue is decorated with 20 balloons.', 'Under\nOver', NULL, 100, 20),
((SELECT SectionID FROM sections WHERE Title = 'Over or Under'), 55, 'choice', 'The birthday cake is decorated with 5 candles.', 'Under\nOver', NULL, 100, 5);

-- ---------- 5. Who Knows Best ----------
INSERT INTO sections (Title, Instructions, SortOrder, Active, NeedsReview) VALUES ('Who Knows Best', 'How well do you know the birthday honoree?', 5, 1, 1);
INSERT INTO questions (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points, StatedNumber) VALUES
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 56, 'text', 'Middle name', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 57, 'text', 'Place of birth', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 58, 'text', 'High school', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 59, 'text', 'Number of siblings', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 60, 'text', 'Parent''s name', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 61, 'text', 'Eye color', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 62, 'text', 'First job', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 63, 'text', 'Present they would love', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 64, 'text', 'Hobby', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 65, 'text', 'Favorite food', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 66, 'text', 'Favorite TV show', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 67, 'text', 'Favorite music genre', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 68, 'text', 'Dislikes', NULL, NULL, 100, NULL),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 69, 'text', 'Biggest pet peeve', NULL, NULL, 100, NULL);
