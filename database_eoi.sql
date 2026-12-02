SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS learnbridge CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE learnbridge;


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

ALTER TABLE eoi MODIFY Status ENUM('New','Current','Final') NOT NULL DEFAULT 'New';


CREATE TABLE IF NOT EXISTS jobs (
  position_no      INT          NOT NULL PRIMARY KEY,
  job_ref          VARCHAR(5)   NOT NULL UNIQUE,
  title            VARCHAR(100) NOT NULL,
  description      TEXT         NOT NULL,
  salary           VARCHAR(100) NOT NULL,
  reports_to       VARCHAR(100) NOT NULL,
  responsibilities TEXT         NOT NULL,  
  essential        TEXT         NOT NULL,  
  preferable       TEXT         NOT NULL   
);

CREATE TABLE IF NOT EXISTS `user` (
  UserID       INT AUTO_INCREMENT PRIMARY KEY,
  Username     VARCHAR(50)  NOT NULL UNIQUE,
  PasswordHash VARCHAR(255) NOT NULL
);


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