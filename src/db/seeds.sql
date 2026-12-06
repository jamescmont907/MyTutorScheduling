-- ======================================================================
-- Simple Finance - fake data for the 3 sample users from php/start.php
-- user_id 1 johndoe (admin), 2 janesmith (user), 3 charliebrown (guest)
--
-- Import AFTER schema.sql. Re-importing is safe: every finance table is
-- emptied first, so you won't get duplicates.
--
-- mysql -u root login_db < src/db/seeds.sql
-- ======================================================================

USE login_db;
DELETE FROM Tutor_Application;
DELETE FROM Tutor_Courses;
DELETE FROM Tutor_Availability;
DELETE FROM Appointments;
DELETE FROM Courses;
