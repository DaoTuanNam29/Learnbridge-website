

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

CREATE TABLE IF NOT EXISTS `user` (
  UserID       INT AUTO_INCREMENT PRIMARY KEY,
  Username     VARCHAR(30)  NOT NULL UNIQUE,
  PasswordHash VARCHAR(255) NOT NULL
);

INSERT IGNORE INTO `user` (Username, PasswordHash)
VALUES ('admin', '$2y$10$gpbQCo9BUr5l/txmvwHfeOef.PSFk0tIx2CNQ32cBjRXFntMReH/i');


CREATE TABLE jobs (
  JobRef                   VARCHAR(5)   NOT NULL PRIMARY KEY,
  JobTitle                 VARCHAR(100) NOT NULL,
  JobDescription           TEXT         NOT NULL,
  Salary                   VARCHAR(60)  NOT NULL,
  ReportsTo                VARCHAR(80)  NOT NULL,
  Responsibilities         TEXT         NOT NULL,
  EssentialQualifications  TEXT         NOT NULL,
  PreferableQualifications TEXT         NOT NULL
);

INSERT INTO jobs
  (JobRef, JobTitle, JobDescription, Salary, ReportsTo, Responsibilities, EssentialQualifications, PreferableQualifications)
VALUES
('WD101',
 'Front-End Web Developer',
 'Join the LearnTogether platform team and build the pages that students and teachers use every day: course catalogues, dashboards and lesson viewers. You will turn designs into fast, accessible and responsive web pages.',
 '$75,000 - $95,000 per year',
 'Head of Engineering',
 'Build responsive pages with HTML5, CSS3 and JavaScript\nWork with designers to turn mock-ups into working pages\nMake sure pages meet accessibility guidelines (WCAG)\nFix bugs and improve page speed\nTake part in code reviews with the team',
 'Bachelor degree in IT, Computer Science or a related field\nStrong HTML5 and CSS3 skills\nBasic knowledge of JavaScript and Git\nAble to work well in a team',
 'Experience with PHP and MySQL\nKnowledge of web accessibility\nInterest in education technology'),
('ID202',
 'Instructional Designer',
 'Design engaging online courses for learners of all ages. You will work with teachers and developers to plan lessons, quizzes and activities that are clear, inclusive and easy to follow on any device.',
 '$70,000 - $90,000 per year',
 'Head of Learning Design',
 'Plan course outlines, lessons and assessments\nWrite clear learning content and instructions\nWork with subject experts to check accuracy\nTest courses with real learners and improve them\nUse learner data to find lessons that need work',
 'Degree in Education, Instructional Design or a related field\nExcellent written communication\nUnderstanding of how people learn online\nAble to meet deadlines',
 'Experience with a learning management system (LMS)\nBasic HTML and CSS\nExperience creating videos or interactive activities'),
('SS303',
 'Student Support Specialist',
 'Be the friendly first point of contact for students and parents. You will answer questions, solve account and course problems, and pass on feedback to help us improve LearnTogether.',
 '$55,000 - $70,000 per year',
 'Customer Success Manager',
 'Answer student and parent questions by email, chat and phone\nSolve account, login and course access problems\nRecord common issues and report them to the product team\nWrite simple help guides for the support centre\nFollow privacy rules when handling personal information',
 'Strong communication and problem solving skills\nPatient, friendly and organised\nComfortable using web applications\nAble to work in shifts',
 'Experience in customer support or tutoring\nSecond language skills\nKnowledge of education technology');

DROP TABLE IF EXISTS about;
CREATE TABLE about (
  MemberID          INT AUTO_INCREMENT PRIMARY KEY,
  FullName          VARCHAR(60) NOT NULL,
  StudentID         VARCHAR(12) NOT NULL,
  Part1Contribution TEXT        NOT NULL,
  Part2Contribution TEXT        NOT NULL
);

INSERT INTO about (FullName, StudentID, Part1Contribution, Part2Contribution) VALUES
('[EDIT] Member 1 name', '[EDIT] ID',
 '[EDIT] What this member did in Project 1 (pages, CSS, planning, Jira, ...).',
 '[EDIT] Built the eoi table, apply.php and process_eoi.php with server-side validation and sanitising.'),
('[EDIT] Member 2 name', '[EDIT] ID',
 '[EDIT] What this member did in Project 1 (pages, CSS, planning, Jira, ...).',
 '[EDIT] Built the user table, login and logout, the protected manage.php page and this database.sql file.'),
('[EDIT] Member 3 name', '[EDIT] ID',
 '[EDIT] What this member did in Project 1 (pages, CSS, planning, Jira, ...).',
 '[EDIT] Converted the pages to PHP with shared includes, built jobs.php with search, and the about page.');