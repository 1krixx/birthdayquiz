-- =====================================================================
-- schema.sql (complete Birthday Quiz database)
--
-- WARNING: This script deletes and recreates the birthdayquiz database.
-- Run it in phpMyAdmin with NO database selected. All existing data is lost.
--
-- For an existing Phase 7 database, run phase8_9_update.sql instead.
-- Add demo questions separately after installing the schema.
-- =====================================================================

DROP DATABASE IF EXISTS birthdayquiz;

CREATE DATABASE birthdayquiz;

USE birthdayquiz;


-- Hosts are administrators. Players do not have accounts.
CREATE TABLE admins
(
    AdminID Integer AUTO_INCREMENT PRIMARY KEY,
    Username Varchar(50) NOT NULL UNIQUE,
    PasswordHash Varchar(255) NOT NULL
);


-- One row for every game room.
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
    QuestionOpenedAt Datetime,
    RevealStep Integer NOT NULL DEFAULT 0,
    FOREIGN KEY (AdminID) REFERENCES admins(AdminID)
);


-- One row for every player who joins a room.
CREATE TABLE players
(
    PlayerID Integer AUTO_INCREMENT PRIMARY KEY,
    RoomID Integer NOT NULL,
    DisplayName Varchar(30) NOT NULL,
    PlayerToken Varchar(64) NOT NULL UNIQUE,
    Score Integer NOT NULL DEFAULT 0,
    JoinedAt Datetime NOT NULL,
    LastSeen Datetime NOT NULL,
    UNIQUE (RoomID, DisplayName),
    FOREIGN KEY (RoomID) REFERENCES rooms(RoomID)
);


-- The game is split into sections (rounds).
CREATE TABLE sections
(
    SectionID Integer AUTO_INCREMENT PRIMARY KEY,
    Title Varchar(100) NOT NULL
);


-- Questions are ordered by Position across the whole game.
-- QuestionType is currently "choice" or "text".
-- Options contains one choice option per line. For choice questions,
-- CorrectAnswer is the number of the correct option (starting at 1).
-- For text questions it contains an accepted answer, or pipe-separated alternatives.
CREATE TABLE questions
(
    QuestionID Integer AUTO_INCREMENT PRIMARY KEY,
    SectionID Integer NOT NULL,
    Position Integer NOT NULL UNIQUE,
    QuestionType Varchar(20) NOT NULL,
    QuestionText Varchar(500) NOT NULL,
    Options Text,
    CorrectAnswer Varchar(255),
    Points Integer NOT NULL DEFAULT 100,
    FOREIGN KEY (SectionID) REFERENCES sections(SectionID)
);


-- Each player may submit one answer per question.
CREATE TABLE answers
(
    AnswerID Integer AUTO_INCREMENT PRIMARY KEY,
    RoomID Integer NOT NULL,
    PlayerID Integer NOT NULL,
    QuestionID Integer NOT NULL,
    AnswerText Varchar(255) NOT NULL,
    AnsweredAt Datetime NOT NULL,
    IsCorrect Tinyint(1) NOT NULL DEFAULT 0,
    PointsAwarded Integer NOT NULL DEFAULT 0,
    UNIQUE (PlayerID, QuestionID),
    FOREIGN KEY (RoomID) REFERENCES rooms(RoomID),
    FOREIGN KEY (PlayerID) REFERENCES players(PlayerID),
    FOREIGN KEY (QuestionID) REFERENCES questions(QuestionID)
);
