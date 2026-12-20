-- =====================================================================
-- phase10_update.sql   (Phase 10: the real games, answer key, host review, written activities)
--
-- RUN THIS ONCE on your existing birthdayquiz database (phpMyAdmin -> click birthdayquiz -> SQL tab).
-- It only ADDS things. Nothing is deleted.
--   * If it says "Duplicate column name", you already ran it. Do not run it again.
--   * Do NOT run schema.sql on a database you want to keep: schema.sql wipes everything.
--
-- After this, run games_content.sql ONCE to load the five games from the PDF.
-- =====================================================================

USE birthdayquiz;

-- SECTIONS get: instructions (the line under the title), a sort order (the host can change it),
-- Active (1 = in the game, 0 = skipped) and NeedsReview (1 = the host marks typed answers).
ALTER TABLE sections
  ADD Instructions Varchar(255),
  ADD SortOrder Integer NOT NULL DEFAULT 0,
  ADD Active Integer NOT NULL DEFAULT 1,
  ADD NeedsReview Integer NOT NULL DEFAULT 0;

-- QUESTIONS get: StatedNumber and ActualNumber (for Over or Under) and AllowEqual
-- (1 = add a third "Exactly equal" button). Position may now be empty: a skipped section's
-- questions have no Position, so the game never reaches them.
ALTER TABLE questions
  MODIFY Position Integer NULL,
  ADD StatedNumber Integer NULL,
  ADD ActualNumber Integer NULL,
  ADD AllowEqual Integer NOT NULL DEFAULT 0;

-- ANSWERS get: ReviewStatus = auto (scored by the computer), pending (waiting for the host),
-- correct or incorrect (marked by the host).
ALTER TABLE answers
  ADD ReviewStatus Varchar(10) NOT NULL DEFAULT 'auto';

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
