-- =====================================================================
-- schema.sql  (the whole Birthday Quiz database, Phase 10 version)
--
-- WARNING: the first line DELETES the old birthdayquiz database and everything in it.
-- Run this file in phpMyAdmin (SQL tab) with NO database selected.
--
-- Run games_content.sql afterwards to load the five games from the PDF.
-- =====================================================================

DROP DATABASE IF EXISTS birthdayquiz;

CREATE DATABASE birthdayquiz;

USE birthdayquiz;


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
