SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS learnbridge CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE learnbridge;

-- 1. EOI table (status has 3 predefined values, default New)
CREATE TABLE IF NOT EXISTS eoi (
  EOInumber     INT AUTO_INCREMENT PRIMARY KEY,
  JobRef        VARCHAR(5)   NOT NULL,
  FirstName     VARCHAR(20)  NOT NULL,
  LastName      VARCHAR(20)  NOT NULL,
  DOB           DATE         NOT NULL,
  Gender        VARCHAR(10)  NOT NULL,
  StreetAddress VARCHAR(40)  NOT NULL,
  Suburb        VARCHAR(40)  NOT NULL,
  State         VARCHAR(3)   NOT NULL,
  Postcode      CHAR(4)      NOT NULL,
  Email         VARCHAR(100) NOT NULL,
  Phone         VARCHAR(12)  NOT NULL,
  Skills        VARCHAR(255) NOT NULL DEFAULT '',
  OtherSkills   TEXT,
  Status        ENUM('New','Current','Final') NOT NULL DEFAULT 'New'
);
-- If eoi was created earlier with Status VARCHAR, convert it:
ALTER TABLE eoi MODIFY Status ENUM('New','Current','Final') NOT NULL DEFAULT 'New';

-- 2. Jobs table (columns used by jobs.php / search.php)
CREATE TABLE IF NOT EXISTS jobs (
  position_no      INT          NOT NULL PRIMARY KEY,
  job_ref          VARCHAR(5)   NOT NULL UNIQUE,
  title            VARCHAR(100) NOT NULL,
  description      TEXT         NOT NULL,
  salary           VARCHAR(100) NOT NULL,
  reports_to       VARCHAR(100) NOT NULL,
  responsibilities TEXT         NOT NULL,  -- one item per line
  essential        TEXT         NOT NULL,  -- one item per line
  preferable       TEXT         NOT NULL   -- one item per line
);
-- Example row (replace with the real content from your Part 1 jobs page):
-- INSERT INTO jobs VALUES (1,'LB001','Front-End Developer','Description...','$80,000 - $95,000','Head of Engineering',
--   'Build UI\nFix bugs\nWrite tests','HTML, CSS\nTeamwork','JavaScript\nUX knowledge');

-- 3. User table for the manager login (admin account is created automatically by login.php)
CREATE TABLE IF NOT EXISTS `user` (
  UserID       INT AUTO_INCREMENT PRIMARY KEY,
  Username     VARCHAR(50)  NOT NULL UNIQUE,
  PasswordHash VARCHAR(255) NOT NULL
);

-- 4. About table (columns used by about.php)
CREATE TABLE IF NOT EXISTS about (
  member_no       INT          NOT NULL PRIMARY KEY,
  full_name       VARCHAR(100) NOT NULL,
  student_id      VARCHAR(20)  NOT NULL,
  contribution_p1 TEXT         NOT NULL,
  contribution_p2 TEXT         NOT NULL,
  quote_vi        VARCHAR(255) NOT NULL,
  quote_en        VARCHAR(255) NOT NULL,
  dream_job       VARCHAR(100) NOT NULL,
  hobby           VARCHAR(100) NOT NULL,
  hometown        VARCHAR(100) NOT NULL
);