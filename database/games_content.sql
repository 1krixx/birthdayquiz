-- =====================================================================
-- games_content.sql  (Phase 13: the games AND the answer key)
--
-- Run it ONCE, AFTER phase11_update.sql.  It is safe to run again, BUT each run
--   * deletes ALL the old questions and every answer given to them,
--   * puts the answer key below back (anything you changed in the app is replaced),
--   * closes any room that was open.
--
-- WHAT IS IN HERE (Phase 13: 29 questions)
--   This or That       19 items                                         NO KEY YET (enter it in the app)
--   Who Knows Best     10 items, MULTIPLE CHOICE                        key included,
--                                 except Biggest pet peeve               NO KEY YET (enter it in the app)
--   Younger or Older, Ever or Never and Over or Under are REMOVED completely.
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


-- ---------- 1. This or That ----------
INSERT INTO sections (Title, Instructions, SortOrder, Active, NeedsReview) VALUES ('This or That', 'Try to guess what the birthday honoree would prefer', 1, 1, 0);
INSERT INTO questions (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points, TimeLimit) VALUES
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 1, 'choice', 'Early bird OR Night owl', 'Early bird\nNight owl', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 2, 'choice', 'Go Out OR Stay In', 'Go Out\nStay In', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 3, 'choice', 'Horror OR Romcom', 'Horror\nRomcom', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 4, 'choice', 'Movie OR TV Show', 'Movie\nTV Show', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 5, 'choice', 'Nature OR City', 'Nature\nCity', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 6, 'choice', 'Rain OR Snow', 'Rain\nSnow', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 7, 'choice', 'Sweet OR Savory', 'Sweet\nSavory', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 8, 'choice', 'Cruise OR Camping', 'Cruise\nCamping', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 9, 'choice', 'Sunrise OR Sunset', 'Sunrise\nSunset', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 10, 'choice', 'Cook food OR Take away', 'Cook food\nTake away', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 11, 'choice', 'Hawaii OR Paris', 'Hawaii\nParis', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 12, 'choice', 'Buy It OR DIY It', 'Buy It\nDIY It', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 13, 'choice', 'Vacation OR Work', 'Vacation\nWork', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 14, 'choice', 'Train OR Airplane', 'Train\nAirplane', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 15, 'choice', 'Dog OR Cat', 'Dog\nCat', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 16, 'choice', 'Sing OR Dance', 'Sing\nDance', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 17, 'choice', 'Shop online OR In-store', 'Shop online\nIn-store', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 18, 'choice', 'Dreamer OR Realist', 'Dreamer\nRealist', NULL, 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'This or That'), 19, 'choice', 'Salad OR Sandwich', 'Salad\nSandwich', NULL, 1000, 20);

-- ---------- 2. Who Knows Best ----------
INSERT INTO sections (Title, Instructions, SortOrder, Active, NeedsReview) VALUES ('Who Knows Best', 'How well do you know the birthday honoree?', 2, 1, 0);
INSERT INTO questions (SectionID, Position, QuestionType, QuestionText, Options, CorrectAnswer, Points, TimeLimit) VALUES
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 20, 'choice', 'Middle name', 'Chris\nChristine\nChristina\nCecelia', '2', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 21, 'choice', 'First job', 'Daddy law office\nRepublic Bank\nSchool librarian\nTeacher', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 22, 'choice', 'Present they would love', 'Cruise ticket\nLamborghini\nWeekend alone in hotel, no work distractions\nBroadway show ticket', '3', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 23, 'choice', 'Hobby', 'Baking\nSewing\nDancing\nTravelling', '3', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 24, 'choice', 'Favorite food', 'Häagen-Dazs coffee ice cream\nHot bread\nStew pork\nBasmati rice', '1', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 25, 'choice', 'Favorite TV show', 'Murder, She Wrote\nLaw and Order\nGolden Girls\nElsbeth\nMonk', '2', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 26, 'choice', 'Favorite music genre', 'Soca\nDancehall (Old School)\nAlternative rock & soft rock\nReggae', '3', 1000, 20),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 27, 'choice', 'Biggest pet peeve', 'Persons who don''t say good morning/afternoon\nPersons who park on the road when there is a parking lot/space available\nNoisy chewing/eating\nLitterers\nMen who pee at the side of the road when a toilet is available', NULL, 1000, 25),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 28, 'choice', 'If Daniella won the lottery, what is the first thing she would buy? (Note: the lottery money could pay for every option together. Which one would she choose first?)', 'Pay off mortgage\nGo on vacation\nBuy new car\nBuy new wardrobe\nNew Kitchen & Master bathroom\nCharity (Foundation for needy students)', '1', 1000, 30),
((SELECT SectionID FROM sections WHERE Title = 'Who Knows Best'), 29, 'choice', 'What is Daniella''s signature dance move?', 'Macarena dance\nJerusalema dance\nCha Cha slide\nCents 5 cents 10 cents dollar dance (Dollar Wine)', '1', 1000, 20);
