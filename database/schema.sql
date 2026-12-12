-- =====================================================================
-- schema.sql  (Phase 1: the first three tables of the Birthday Quiz)
--
-- WARNING: the first line DELETES the old birthdayquiz database and everything in it.
-- Run this file in phpMyAdmin (SQL tab) with NO database selected.
--
-- More tables (sections, questions, answers) are added in later phases,
-- once the question rules are decided.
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
-- Status    = lobby (waiting for players), playing, finished or expired
-- ExpiresAt = the code stops working at this time (15 minutes after it is made)
CREATE TABLE rooms
(
RoomID Integer AUTO_INCREMENT PRIMARY KEY,
AdminID Integer NOT NULL,
RoomCode Varchar(6) NOT NULL UNIQUE,
Status Varchar(20) NOT NULL DEFAULT 'lobby',
CreatedAt Datetime NOT NULL,
ExpiresAt Datetime NOT NULL,
StartedAt Datetime,
FOREIGN KEY (AdminID) REFERENCES admins(AdminID)
);


-- One row for every player who joins a room
-- PlayerToken = a long random secret, saved in the player's browser, so the server can
--               recognise the same player again (for example after a page refresh)
-- UNIQUE (RoomID, DisplayName) = two players in the SAME room cannot have the same name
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
