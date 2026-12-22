-- =====================================================================
-- online_setup.sql  -  the WHOLE Birthday Quiz database for Aiven, in ONE file
--
-- HOW TO RUN IT (MySQL Workbench)
--   1. Connect to your Aiven database (see the steps in the chat message).
--   2. File -> Open SQL Script... -> choose this file.
--   3. Click the lightning bolt (Execute). Wait until the Output panel shows no red errors.
--   4. Check: run   SELECT COUNT(*) FROM questions;   It must say 29.
--
-- This makes its own database called  birthdayquiz  (Aiven's ready-made one, defaultdb, is not used).
-- If your Aiven user is not allowed to create a database, the first line will show an error:
-- then create "birthdayquiz" in the Aiven console (service -> Databases) and run this again.
--
-- It is safe to run again, BUT each run erases every table in this database and starts over
-- (players, rooms, saved answers, the answer key, wishes and guest book).
--
-- NOT INCLUDED: the answer key for the 19 "This or That" items and "Biggest pet peeve"
-- (they were blank). Enter them on the host Answer key page after the site is online.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS birthdayquiz;
USE birthdayquiz;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS players;
DROP TABLE IF EXISTS sections;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS answers;
DROP TABLE IF EXISTS sectionreviews;
DROP TABLE IF EXISTS wishes;
DROP TABLE IF EXISTS guestbook;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- PART 1: THE TABLES
-- ---------------------------------------------------------------------
-- The people who may host a game (the administrators). Players do NOT have accounts.
CREATE TABLE admins
(
AdminID Integer AUTO_INCREMENT PRIMARY KEY,
Username Varchar(50) NOT NULL UNIQUE,
PasswordHash Varchar(255) NOT NULL
);


-- One row for every game room
-- RoomCode  = the short code players type to join
-- Status    = lobby (waiting for players), playing, results (the winners' reveal),
--             finished (ended early) or closed
-- ExpiresAt = the code stops working at this time (15 minutes after it is made)
-- CurrentPosition, QuestionState, QuestionOpenedAt = where the game is up to (Phase 7)
--   QuestionState is ready, open (the timed question), closed (time is up) or revealed (the host showed the answer)
-- RevealStep = how far the winners' reveal has got (Phase 9)
CREATE TABLE rooms
(
RoomID Integer AUTO_INCREMENT PRIMARY KEY,
AdminID Integer NOT NULL,
RoomCode Varchar(6) NOT NULL UNIQUE,
Status Varchar(20) NOT NULL DEFAULT 'lobby',
CreatedAt Datetime NOT NULL,
ExpiresAt Datetime NOT NULL,
StartedAt Datetime,
CurrentPosition Integer NOT NULL DEFAULT 0,
QuestionState Varchar(20) NOT NULL DEFAULT 'ready',
QuestionOpenedAt Datetime(3),
SkippedFrom Integer NULL,
RevealStep Integer NOT NULL DEFAULT 0,
FOREIGN KEY (AdminID) REFERENCES admins(AdminID)
);


-- One row for every player who joins a room
-- PlayerToken = a long random secret, saved in the player's browser, so the server can
--               recognise the same player again (for example after a page refresh)
-- UNIQUE (RoomID, DisplayName) = two players in the SAME room cannot have the same name
-- JoinStatus: approved = a normal player. pending / declined = somebody who joined while the game was
-- already running (Phase 14) and is waiting for the host to accept or decline them.
CREATE TABLE players
(
PlayerID Integer AUTO_INCREMENT PRIMARY KEY,
RoomID Integer NOT NULL,
DisplayName Varchar(30) NOT NULL,
PlayerToken Varchar(64) NOT NULL UNIQUE,
JoinStatus Varchar(10) NOT NULL DEFAULT 'approved',
Score Integer NOT NULL DEFAULT 0,
JoinedAt Datetime NOT NULL,
LastSeen Datetime NOT NULL,
UNIQUE (RoomID, DisplayName),
FOREIGN KEY (RoomID) REFERENCES rooms(RoomID)
);


-- The game is split into sections (rounds)
-- Instructions = the line shown under the title, SortOrder = the order of the sections,
-- Active = 1 in the game / 0 skipped, NeedsReview = 1 if the host marks the typed answers
CREATE TABLE sections
(
SectionID Integer AUTO_INCREMENT PRIMARY KEY,
Title Varchar(100) NOT NULL,
Instructions Varchar(255),
SortOrder Integer NOT NULL DEFAULT 0,
Active Integer NOT NULL DEFAULT 1,
NeedsReview Integer NOT NULL DEFAULT 0
);


-- Every question. Position puts ALL the questions in order (1, 2, 3 ...) across the whole game.
-- QuestionType  = choice (the player taps one option) or text (the player types an answer)
-- Options       = for "choice" questions, ONE OPTION PER LINE (true/false is just two options)
-- CorrectAnswer = for "choice" the NUMBER of the right option (1 = the first line);
--                 for "text" the right text. May be left empty if there is no fixed answer.
-- Points        = the MOST the question can give (for an instant answer); TimeLimit = seconds allowed (Phase 11)
CREATE TABLE questions
(
QuestionID Integer AUTO_INCREMENT PRIMARY KEY,
SectionID Integer NOT NULL,
Position Integer NULL UNIQUE,
QuestionType Varchar(20) NOT NULL,
QuestionText Varchar(500) NOT NULL,
Options Text,
CorrectAnswer Varchar(255),
Points Integer NOT NULL DEFAULT 1000,
TimeLimit Integer NOT NULL DEFAULT 20,
StatedNumber Integer NULL,
ActualNumber Integer NULL,
AllowEqual Integer NOT NULL DEFAULT 0,
FOREIGN KEY (SectionID) REFERENCES sections(SectionID)
);


-- Every answer a player gives
-- UNIQUE (PlayerID, QuestionID) = the DATABASE itself refuses a second answer
-- from the same player to the same question
CREATE TABLE answers
(
AnswerID Integer AUTO_INCREMENT PRIMARY KEY,
RoomID Integer NOT NULL,
PlayerID Integer NOT NULL,
QuestionID Integer NOT NULL,
AnswerText Varchar(255) NOT NULL,
AnsweredAt Datetime(3) NOT NULL,
IsCorrect Integer NOT NULL DEFAULT 0,
PointsAwarded Integer NOT NULL DEFAULT 0,
ReviewStatus Varchar(10) NOT NULL DEFAULT 'auto',
UNIQUE (PlayerID, QuestionID),
FOREIGN KEY (RoomID) REFERENCES rooms(RoomID),
FOREIGN KEY (PlayerID) REFERENCES players(PlayerID),
FOREIGN KEY (QuestionID) REFERENCES questions(QuestionID)
);


-- When the host confirms a reviewed section, one row is saved here. That locks its scores.
CREATE TABLE sectionreviews
(
ReviewID Integer AUTO_INCREMENT PRIMARY KEY,
RoomID Integer NOT NULL,
SectionID Integer NOT NULL,
ConfirmedAt Datetime NOT NULL,
UNIQUE (RoomID, SectionID),
FOREIGN KEY (RoomID) REFERENCES rooms(RoomID),
FOREIGN KEY (SectionID) REFERENCES sections(SectionID)
);

-- WISHES FOR THE BIRTHDAY HONOREE (a written activity: never scored)
-- ON DELETE CASCADE = if a player leaves the lobby and their row is deleted, their wish goes too.
-- FormspreeSent = 1 if the copy was sent to Formspree, 0 if not (the database copy always exists).
CREATE TABLE wishes
(
WishID Integer AUTO_INCREMENT PRIMARY KEY,
RoomID Integer NOT NULL,
PlayerID Integer NOT NULL UNIQUE,
HopeEnjoy Varchar(255) NOT NULL DEFAULT '',
HopeLove Varchar(255) NOT NULL DEFAULT '',
HopeNever Varchar(255) NOT NULL DEFAULT '',
HopeAlways Varchar(255) NOT NULL DEFAULT '',
HopeRemember Varchar(255) NOT NULL DEFAULT '',
LoveFrom Varchar(60) NOT NULL DEFAULT '',
SubmittedAt Datetime NOT NULL,
FormspreeSent Integer NOT NULL DEFAULT 0,
FOREIGN KEY (RoomID) REFERENCES rooms(RoomID),
FOREIGN KEY (PlayerID) REFERENCES players(PlayerID) ON DELETE CASCADE
);

-- GUEST BOOK (a written activity: never scored)
CREATE TABLE guestbook
(
EntryID Integer AUTO_INCREMENT PRIMARY KEY,
RoomID Integer NOT NULL,
PlayerID Integer NOT NULL UNIQUE,
GuestName Varchar(60) NOT NULL DEFAULT '',
WhereFrom Text,
HowKnow Text,
RememberWhen Text,
BirthdayWishes Text,
Advice Text,
BestPart Text,
WaysToCelebrate Text,
SubmittedAt Datetime NOT NULL,
FormspreeSent Integer NOT NULL DEFAULT 0,
FOREIGN KEY (RoomID) REFERENCES rooms(RoomID),
FOREIGN KEY (PlayerID) REFERENCES players(PlayerID) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- PART 2: THE QUESTIONS AND THE ANSWER KEY
-- ---------------------------------------------------------------------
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
