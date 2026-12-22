-- =====================================================================
-- phase14_update.sql   (Phase 14: late joiners need the host's OK)
--
-- RUN THIS ONCE on your existing birthdayquiz database (XAMPP, and the same on Aiven).
-- It adds one column to the players table. Everything else (answer key, host account,
-- finished games) stays exactly as it is.
--   * If it says "Duplicate column name 'JoinStatus'", you already ran it. Nothing is wrong.
--   * Do NOT run schema.sql or online_setup.sql on a database you want to keep: they erase everything.
--
-- Run it BEFORE you put the new files online, otherwise the join page shows an error.
-- =====================================================================

USE birthdayquiz;

-- Every player that already exists is a normal player ("approved").
ALTER TABLE players ADD JoinStatus Varchar(10) NOT NULL DEFAULT 'approved';
