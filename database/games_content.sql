-- =====================================================================
-- games_content.sql  (Phase 11: the updated games AND the answer key)
--
-- Run it ONCE, AFTER phase11_update.sql.  It is safe to run again, BUT each run
--   * deletes ALL the old questions and every answer given to them,
--   * puts the answer key below back (anything you changed in the app is replaced),
--   * closes any room that was open.
--
-- WHAT IS IN HERE
--   Younger or Older   10 items  (Space Shuttle and MTV removed)        key included
--   Ever or Never      11 items  (School play and Online friend removed) key included
--   This or That       20 items                                         NO KEY YET (enter it in the app)
--   Who Knows Best     10 items, now MULTIPLE CHOICE (2 new ones added) key included,
--                                 except Biggest pet peeve               NO KEY YET (enter it in the app)
--   Over or Under      REMOVED completely
--
-- The game will not start until every item has its answer. Host dashboard -> Answer key
-- shows exactly what is still missing.
--
-- PLACEHOLDER VALUES (change when the rules are final):
--   Points = 1000 for every question: the most a player can earn (for an instant answer).
--   TimeLimit = 20 seconds (30 for the lottery question, 25 for the pet peeve question).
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
INSERT INTO questions (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points, TimeLimit) VALUES
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 1, 'choice', 'Handheld Calculator', 'Younger\nOlder', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 2, 'choice', 'World Wide Web', 'Younger\nOlder', '2', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 3, 'choice', 'VCR', 'Younger\nOlder', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 4, 'choice', 'Sony Walkman', 'Younger\nOlder', '2', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 5, 'choice', 'Email', 'Younger\nOlder', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 6, 'choice', 'DNA Fingerprint', 'Younger\nOlder', '2', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 7, 'choice', 'Digital Camera', 'Younger\nOlder', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 8, 'choice', 'Artificial Human Heart', 'Younger\nOlder', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 9, 'choice', 'Micro Computer', 'Younger\nOlder', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Younger or Older'), 10, 'choice', 'Amazon', 'Younger\nOlder', '2', 1000, 20);

-- ---------- 2. Ever or Never ----------
INSERT INTO sections (Title, Instructions, SortOrder, Active, NeedsReview) VALUES ('Ever or Never', 'Tick Yes or No if you think the birthday honoree has ever...', 2, 1, 0);
INSERT INTO questions (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points, TimeLimit) VALUES
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 11, 'choice', 'Sung karaoke', 'Yes\nNo', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 12, 'choice', 'Flown in a helicopter', 'Yes\nNo', '2', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 13, 'choice', 'Been on stage in front of a crowd', 'Yes\nNo', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 14, 'choice', 'Broken a bone', 'Yes\nNo', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 15, 'choice', 'Locked their keys in their car', 'Yes\nNo', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 16, 'choice', 'Made a wish at a fountain', 'Yes\nNo', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 17, 'choice', 'Gotten a tattoo', 'Yes\nNo', '2', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 18, 'choice', 'Missed a flight', 'Yes\nNo', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 19, 'choice', 'Met a celebrity', 'Yes\nNo', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 20, 'choice', 'Snuck into a movie theater', 'Yes\nNo', '2', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Ever or Never'), 21, 'choice', 'Got a speeding ticket', 'Yes\nNo', '1', 1000, 20);

-- ---------- 3. This or That ----------
INSERT INTO sections (Title, Instructions, SortOrder, Active, NeedsReview) VALUES ('This or That', 'Try to guess what the birthday honoree would prefer', 3, 1, 0);
INSERT INTO questions (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points, TimeLimit) VALUES
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 22, 'choice', 'Early bird OR Night owl', 'Early bird\nNight owl', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 23, 'choice', 'Go Out OR Stay In', 'Go Out\nStay In', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 24, 'choice', 'Horror OR Romcom', 'Horror\nRomcom', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 25, 'choice', 'Movie OR TV Show', 'Movie\nTV Show', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 26, 'choice', 'Nature OR City', 'Nature\nCity', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 27, 'choice', 'Rain OR Snow', 'Rain\nSnow', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 28, 'choice', 'Sweet OR Savory', 'Sweet\nSavory', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 29, 'choice', 'Cruise OR Camping', 'Cruise\nCamping', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 30, 'choice', 'Sunrise OR Sunset', 'Sunrise\nSunset', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 31, 'choice', 'Cook food OR Take away', 'Cook food\nTake away', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 32, 'choice', 'Hawaii OR Paris', 'Hawaii\nParis', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 33, 'choice', 'Birthday OR Christmas', 'Birthday\nChristmas', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 34, 'choice', 'Buy It OR DIY It', 'Buy It\nDIY It', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 35, 'choice', 'Vacation OR Work', 'Vacation\nWork', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 36, 'choice', 'Train OR Airplane', 'Train\nAirplane', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 37, 'choice', 'Dog OR Cat', 'Dog\nCat', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 38, 'choice', 'Sing OR Dance', 'Sing\nDance', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 39, 'choice', 'Shop online OR In-store', 'Shop online\nIn-store', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 40, 'choice', 'Dreamer OR Realist', 'Dreamer\nRealist', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 41, 'choice', 'Salad OR Sandwich', 'Salad\nSandwich', NULL, 1000, 20);

-- ---------- 4. Who Knows Best ----------
INSERT INTO sections (Title, Instructions, SortOrder, Active, NeedsReview) VALUES ('Who Knows Best', 'How well do you know the birthday honoree?', 4, 1, 0);
INSERT INTO questions (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points, TimeLimit) VALUES
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 42, 'choice', 'Middle name', 'Chris\nChristine\nChristina\nCecelia', '2', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 43, 'choice', 'First job', 'Daddy law office\nRepublic Bank\nSchool librarian\nTeacher', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 44, 'choice', 'Present they would love', 'Cruise ticket\nLamborghini\nWeekend alone in hotel, no work distractions\nBroadway show ticket', '3', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 45, 'choice', 'Hobby', 'Baking\nSewing\nDancing\nTravelling', '3', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 46, 'choice', 'Favorite food', 'Häagen-Dazs coffee ice cream\nHot bread\nStew pork\nBasmati rice', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 47, 'choice', 'Favorite TV show', 'Murder, She Wrote\nLaw and Order\nGolden Girls\nElsbeth\nMonk', '2', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 48, 'choice', 'Favorite music genre', 'Soca\nDancehall (Old School)\nAlternative rock & soft rock\nReggae', '3', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 49, 'choice', 'Biggest pet peeve', 'Persons who don''t say good morning/afternoon\nPersons who park on the road when there is a parking lot/space available\nNoisy chewing/eating\nLitterers\nMen who pee at the side of the road when a toilet is available', NULL, 1000, 25),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 50, 'choice', 'If Daniella won the lottery, what is the first thing she would buy? (Note: the lottery money could pay for every option together. Which one would she choose first?)', 'Pay off mortgage\nGo on vacation\nBuy new car\nBuy new wardrobe\nNew Kitchen & Master bathroom\nCharity (Foundation for needy students)', '1', 1000, 30),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 51, 'choice', 'What is Daniella''s signature dance move?', 'Macarena dance\nJerusalema dance\nCha Cha slide\nCents 5 cents 10 cents dollar dance (Dollar Wine)', '1', 1000, 20);
