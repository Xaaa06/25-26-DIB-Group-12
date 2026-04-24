-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Apr 24, 2026 at 10:59 AM
-- Server version: 5.7.24
-- PHP Version: 8.3.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `comp1044_database`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `actor_assessor_id` varchar(20) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` varchar(50) DEFAULT NULL,
  `description` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`log_id`, `user_id`, `actor_assessor_id`, `action`, `entity_type`, `entity_id`, `description`, `created_at`) VALUES
(1, 3, NULL, 'Added student', 'student', '49838232', 'Added student 49838232 - ok', '2026-04-24 09:45:17'),
(2, 3, NULL, 'Assigned student', 'student', '49838232', 'Assigned student 49838232 - ok to supervisors Mr Lim Wei Jian and Pravin Kumar', '2026-04-24 09:57:10'),
(3, 3, NULL, 'Imported assessors CSV', 'assessor', NULL, 'Imported 3 assessors from Assessor_Test_2.csv, 0 rows skipped', '2026-04-24 10:01:16'),
(4, 3, NULL, 'Imported students CSV', 'student', NULL, 'Imported 10 students from Student_Test_2.csv, 0 rows skipped', '2026-04-24 10:01:36'),
(5, 3, NULL, 'Assigned student', 'student', '2080AF07', 'Assigned student 2080AF07 - Amanda Ng to supervisors Dr Ahmad Faiz bin Rahman and Ahmad Zaki Bin Idris', '2026-04-24 10:03:28'),
(6, 3, NULL, 'Assigned student', 'student', '2080AF08', 'Assigned student 2080AF08 - Danish Ismail to supervisors Dr Ahmad Faiz bin Rahman and Ahmad Zaki Bin Idris', '2026-04-24 10:04:16'),
(7, 3, NULL, 'Assigned student', 'student', '2080AF09', 'Assigned student 2080AF09 - Elaine Wong to supervisors Dr Ahmad Faiz bin Rahman and Ahmad Zaki Bin Idris', '2026-04-24 10:04:16'),
(8, 3, NULL, 'Assigned student', 'student', '2080AF02', 'Assigned student 2080AF02 - Jonathan Lim to supervisors Dr Ahmad Faiz bin Rahman and Ahmad Zaki Bin Idris', '2026-04-24 10:04:16'),
(9, 3, NULL, 'Deleted assessor', 'assessor', 'C011', 'Deleted assessor C011 - Dr Sarah Lee Mei Xin', '2026-04-24 10:05:00'),
(10, 3, NULL, 'Deleted assessor', 'assessor', 'C012', 'Deleted assessor C012 - Dr Ravi Kumar Menon', '2026-04-24 10:05:00'),
(11, 3, NULL, 'Deleted assessor', 'assessor', 'C013', 'Deleted assessor C013 - Ms Chloe Tan Yi Wen', '2026-04-24 10:05:00'),
(12, 3, NULL, 'Deleted student', 'student', '2080AF01', 'Deleted student 2080AF01 - Melissa Koh', '2026-04-24 10:05:29'),
(13, 3, NULL, 'Deleted student', 'student', '2080AF02', 'Deleted student 2080AF02 - Jonathan Lim', '2026-04-24 10:05:29'),
(14, 3, NULL, 'Deleted student', 'student', '2080AF03', 'Deleted student 2080AF03 - Nadia Aziz', '2026-04-24 10:05:29'),
(15, 3, NULL, 'Deleted student', 'student', '2080AF04', 'Deleted student 2080AF04 - Kevin Chew', '2026-04-24 10:05:29'),
(16, 3, NULL, 'Deleted student', 'student', '2080AF05', 'Deleted student 2080AF05 - Sofia Rahim', '2026-04-24 10:05:29'),
(17, 3, NULL, 'Deleted student', 'student', '2080AF06', 'Deleted student 2080AF06 - Ryan Tan', '2026-04-24 10:05:29'),
(18, 3, NULL, 'Deleted student', 'student', '2080AF07', 'Deleted student 2080AF07 - Amanda Ng', '2026-04-24 10:05:29'),
(19, 3, NULL, 'Deleted student', 'student', '2080AF08', 'Deleted student 2080AF08 - Danish Ismail', '2026-04-24 10:05:29'),
(20, 3, NULL, 'Deleted student', 'student', '2080AF09', 'Deleted student 2080AF09 - Elaine Wong', '2026-04-24 10:05:29'),
(21, 3, NULL, 'Deleted student', 'student', '2080AF10', 'Deleted student 2080AF10 - Marcus Ong', '2026-04-24 10:05:29'),
(25, NULL, 'A001', 'Submitted assessment marks', 'assessment', '20715271', 'Submitted marks for student 20715271 - Xen Xuen Tiew with total score 100', '2026-04-24 10:32:41'),
(26, NULL, 'A002', 'Submitted assessment marks', 'assessment', '20791953', 'Submitted marks for student 20791953 - Tianli Chen with total score 95', '2026-04-24 10:36:48'),
(27, NULL, 'A002', 'Changed own password', 'user', '5', 'Changed own password', '2026-04-24 10:42:31');

-- --------------------------------------------------------

--
-- Table structure for table `assessments`
--

CREATE TABLE `assessments` (
  `assessment_id` int(11) NOT NULL,
  `internship_id` int(11) NOT NULL,
  `assessor_role` enum('Lecturer','Supervisor') NOT NULL DEFAULT 'Lecturer',
  `assessor_id` varchar(20) DEFAULT NULL,
  `undertaking_tasks` decimal(4,2) NOT NULL,
  `health_safety` decimal(4,2) NOT NULL,
  `theory_use` decimal(4,2) NOT NULL,
  `report_presentation` decimal(4,2) NOT NULL,
  `language_clarity` decimal(4,2) NOT NULL,
  `lifelong_learning` decimal(4,2) NOT NULL,
  `project_management` decimal(4,2) NOT NULL,
  `time_management` decimal(4,2) NOT NULL,
  `final_score` decimal(5,2) NOT NULL,
  `comments` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `assessments`
--

INSERT INTO `assessments` (`assessment_id`, `internship_id`, `assessor_role`, `assessor_id`, `undertaking_tasks`, `health_safety`, `theory_use`, `report_presentation`, `language_clarity`, `lifelong_learning`, `project_management`, `time_management`, `final_score`, `comments`) VALUES
(6, 1, 'Lecturer', 'A001', 5.00, 5.00, 5.00, 5.00, 5.00, 5.00, 5.00, 5.00, 40.00, '55'),
(7, 2, 'Lecturer', 'A001', 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 8.00, '1'),
(8, 3, 'Lecturer', 'A001', 90.00, 92.50, 88.75, 91.00, 89.50, 93.00, 87.50, 90.25, 90.81, 'An excellent performance was observed throughout the internship duration. The student consistently applied theoretical knowledge effectively in practical situations and maintained high standards in communication and reporting. Strong analytical skills, leadership potential, and efficient time management were evident. The student contributed meaningfully to projects and exceeded expectations in professional conduct.'),
(9, 4, 'Lecturer', 'A001', 74.50, 76.00, 72.25, 78.00, 75.00, 79.50, 73.75, 77.00, 75.00, 'The student showed satisfactory competency in fulfilling assigned responsibilities and maintained appropriate workplace behavior. Tasks were completed with reasonable understanding and attention to detail. Communication skills were clear, and collaboration with colleagues was positive. Continued development in analytical depth and independent problem solving is encouraged for future professional growth.'),
(10, 5, 'Lecturer', 'A001', 88.00, 85.75, 84.50, 89.25, 87.00, 90.00, 86.25, 88.50, 87.91, 'The student demonstrated high commitment and strong capability in executing internship responsibilities. Work quality was consistent, with effective application of theoretical knowledge to real-world scenarios. Communication, presentation, and organizational skills were well developed. The student exhibited professionalism, initiative, and a proactive approach toward learning and continuous improvement.'),
(11, 19, 'Lecturer', 'A001', 2.00, 2.00, 2.00, 2.00, 2.00, 2.00, 2.00, 2.00, 16.00, '2'),
(12, 6, 'Lecturer', 'A001', 8.00, 8.00, 8.00, 13.00, 8.00, 13.00, 13.00, 13.00, 84.00, 'try'),
(13, 7, 'Lecturer', 'A001', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'Barely come to class, 0 effort for school, not good at clash'),
(14, 8, 'Lecturer', 'A001', 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 8.00, '1\r\n'),
(15, 9, 'Lecturer', 'A001', 3.00, 3.00, 3.00, 3.00, 3.00, 3.00, 3.00, 3.00, 24.00, '3'),
(16, 10, 'Lecturer', 'A001', 4.00, 4.00, 4.00, 4.00, 4.00, 4.00, 4.00, 4.00, 32.00, '4\r\n'),
(17, 11, 'Lecturer', 'A001', 6.00, 6.00, 6.00, 6.00, 6.00, 6.00, 6.00, 6.00, 48.00, '6\r\n'),
(18, 12, 'Lecturer', 'A001', 7.00, 7.00, 7.00, 7.00, 7.00, 7.00, 7.00, 7.00, 56.00, '7\r\n'),
(19, 13, 'Lecturer', 'A001', 9.00, 9.00, 9.00, 9.00, 9.00, 9.00, 9.00, 9.00, 72.00, '9'),
(20, 14, 'Lecturer', 'A001', 9.00, 9.00, 9.00, 9.00, 9.00, 9.00, 9.00, 9.00, 72.00, '9\r\n9\r\n9\r\n9\r\n9\r\n9'),
(21, 54, 'Supervisor', 'A005', 10.00, 10.00, 10.00, 10.00, 10.00, 15.00, 15.00, 15.00, 95.00, 'test1'),
(22, 54, 'Lecturer', 'A001', 10.00, 10.00, 10.00, 15.00, 10.00, 0.00, 0.00, 0.00, 55.00, 'test2'),
(23, 15, 'Lecturer', 'A001', 10.00, 10.00, 10.00, 15.00, 10.00, 15.00, 15.00, 15.00, 100.00, 'history'),
(24, 16, 'Lecturer', 'A001', 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 8.00, 'history2'),
(25, 17, 'Lecturer', 'A001', 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 8.00, 'history2'),
(26, 18, 'Lecturer', 'A001', 0.01, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 7.01, 'history3'),
(27, 20, 'Lecturer', 'A001', 10.00, 10.00, 10.00, 15.00, 10.00, 15.00, 15.00, 15.00, 100.00, 'Bro is chill'),
(28, 26, 'Lecturer', 'A002', 10.00, 10.00, 10.00, 15.00, 10.00, 10.00, 15.00, 15.00, 95.00, 'My SE groupmate, very chill also, pass');

-- --------------------------------------------------------

--
-- Table structure for table `assessor_profiles`
--

CREATE TABLE `assessor_profiles` (
  `assessor_id` varchar(20) NOT NULL,
  `department` varchar(150) NOT NULL,
  `academic_title` varchar(50) DEFAULT NULL,
  `specialisation` varchar(255) DEFAULT NULL,
  `max_students` int(11) NOT NULL DEFAULT '10',
  `current_students` int(11) NOT NULL DEFAULT '0',
  `available` tinyint(1) NOT NULL DEFAULT '1',
  `import_from_csv` tinyint(1) NOT NULL DEFAULT '0',
  `import_file_name` varchar(255) DEFAULT NULL,
  `assessor_type` enum('Lecturer','Industry Supervisor') NOT NULL DEFAULT 'Lecturer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `assessor_profiles`
--

INSERT INTO `assessor_profiles` (`assessor_id`, `department`, `academic_title`, `specialisation`, `max_students`, `current_students`, `available`, `import_from_csv`, `import_file_name`, `assessor_type`) VALUES
('A001', 'School of Computer Science', 'Dr', 'Data Science, Machine Learning', 10, 0, 1, 0, NULL, 'Lecturer'),
('A002', 'School of Computer Science', 'Ms', 'Software Engineering, Web Development', 10, 0, 1, 0, NULL, 'Lecturer'),
('A003', 'School of Mathematical Sciences', 'Ms', 'Applied Mathematics, Statistics', 10, 0, 1, 0, NULL, 'Lecturer'),
('A004', 'iOS Engineering Unit', 'Ms', 'Swift & Mobile Ecosystems', 10, 0, 1, 0, NULL, 'Industry Supervisor'),
('A005', 'Cloud Solutions Architecture', 'Mr', 'Azure Cloud & Data Security', 10, 0, 1, 0, NULL, 'Industry Supervisor'),
('A006', 'Search Quality & Operations', 'Mr', 'Machine Learning & Local Search', 10, 0, 1, 0, NULL, 'Industry Supervisor'),
('B001', 'School of Computer Science', 'Dr', 'Data Science, Machine Learning', 10, 0, 1, 1, 'try1_assessor', 'Lecturer'),
('B002', 'School of Computer Science', 'Ms', 'Software Engineering, Web Development', 10, 0, 1, 1, 'try1_assessor', 'Lecturer'),
('B003', 'School of Mathematical Sciences', 'Prof', 'Applied Mathematics, Statistics', 8, 0, 0, 1, 'try1_assessor', 'Lecturer'),
('C001', 'School of Computer Science', 'Dr', 'Artificial Intelligence, Data Mining', 10, 0, 1, 1, 'Assessor', 'Lecturer'),
('C002', 'School of Computer Science', 'Dr', 'Software Engineering, Human Computer Interaction', 10, 0, 1, 1, 'Assessor', 'Lecturer'),
('C003', 'School of Computer Science', 'Mr', 'Database Systems, Web Development', 10, 0, 1, 1, 'Assessor', 'Lecturer');

-- --------------------------------------------------------

--
-- Table structure for table `internships`
--

CREATE TABLE `internships` (
  `internship_id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `lecturer_id` varchar(20) DEFAULT NULL,
  `supervisor_id` varchar(20) DEFAULT NULL,
  `company_name` varchar(150) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `internships`
--

INSERT INTO `internships` (`internship_id`, `student_id`, `lecturer_id`, `supervisor_id`, `company_name`, `start_date`, `end_date`) VALUES
(1, '20676720', 'A001', NULL, 'Apple', '2026-01-01', '2026-04-01'),
(2, '20679455', 'A001', NULL, 'Microsoft', '2026-01-15', '2026-03-15'),
(3, '20690412', 'A001', NULL, 'Google', '2026-02-01', '2026-06-01'),
(4, '20690663', 'A001', NULL, 'Amazon', '2026-02-15', '2026-05-15'),
(5, '20701943', 'A001', NULL, 'Coca-Cola', '2026-03-01', '2026-07-01'),
(6, '20703441', 'A001', NULL, 'Nike', '2026-03-10', '2026-06-10'),
(7, '20705227', 'A001', NULL, 'Samsung', '2026-04-01', '2026-07-01'),
(8, '20705238', 'A001', NULL, 'Toyota', '2026-04-15', '2026-08-15'),
(9, '20705302', 'A001', NULL, 'McDonald\'s', '2026-05-01', '2026-08-01'),
(10, '20705375', 'A001', NULL, 'Tesla', '2026-05-10', '2026-09-10'),
(11, '20708827', 'A001', NULL, 'Apple', '2026-06-01', '2026-09-01'),
(12, '20710895', 'A001', NULL, 'Microsoft', '2026-06-15', '2026-10-15'),
(13, '20711344', 'A001', NULL, 'Google', '2026-07-01', '2026-10-01'),
(14, '20711677', 'A001', NULL, 'Amazon', '2026-07-10', '2026-09-10'),
(15, '20712542', 'A001', NULL, 'Coca-Cola', '2026-08-01', '2026-11-01'),
(16, '20713963', 'A001', NULL, 'Nike', '2026-08-15', '2026-12-15'),
(17, '20714943', 'A001', NULL, 'Samsung', '2026-09-01', '2026-12-01'),
(18, '20715075', 'A001', NULL, 'Toyota', '2026-09-10', '2026-12-10'),
(19, '20715200', 'A001', NULL, 'Tesla', '2026-10-01', '2026-12-31'),
(20, '20715271', 'A001', NULL, 'Apple', '2026-01-05', '2026-04-05'),
(21, '20716103', 'A002', NULL, 'Microsoft', '2026-01-10', '2026-05-10'),
(22, '20717402', 'A002', NULL, 'Google', '2026-02-01', '2026-06-01'),
(23, '20749006', 'A002', NULL, 'Amazon', '2026-02-15', '2026-05-15'),
(24, '20780335', 'A002', NULL, 'Coca-Cola', '2026-03-01', '2026-07-01'),
(25, '20782788', 'A002', NULL, 'Nike', '2026-03-15', '2026-06-15'),
(26, '20791953', 'A002', NULL, 'Samsung', '2026-04-01', '2026-08-01'),
(27, '20792131', 'A002', NULL, 'Toyota', '2026-04-15', '2026-07-15'),
(28, '20792685', 'A002', NULL, 'Tesla', '2026-05-01', '2026-09-01'),
(29, '20793088', 'A002', NULL, 'Apple', '2026-05-10', '2026-08-10'),
(30, '20795326', 'A002', NULL, 'Microsoft', '2026-06-01', '2026-09-01'),
(31, '20796507', 'A002', NULL, 'Google', '2026-06-15', '2026-10-15'),
(32, '20797433', 'A002', NULL, 'Amazon', '2026-07-01', '2026-11-01'),
(33, '20797574', 'A002', NULL, 'Coca-Cola', '2026-07-10', '2026-10-10'),
(34, '20799618', 'A002', NULL, 'Nike', '2026-08-01', '2026-12-01'),
(35, '20800646', 'A002', NULL, 'Samsung', '2026-08-15', '2026-11-15'),
(36, '20801522', 'A002', NULL, 'Toyota', '2026-09-01', '2026-12-01'),
(37, '20803979', 'A002', NULL, 'Tesla', '2026-09-10', '2026-12-10'),
(38, '20806299', 'A002', NULL, 'Apple', '2026-10-01', '2026-12-31'),
(39, '20806313', 'A002', NULL, 'Microsoft', '2026-01-20', '2026-04-20'),
(40, '20806377', 'A002', NULL, 'Google', '2026-02-10', '2026-06-10'),
(41, '20806629', 'A003', NULL, 'Amazon', '2026-03-01', '2026-06-01'),
(42, '20806655', 'A003', NULL, 'Coca-Cola', '2026-03-15', '2026-07-15'),
(43, '20807491', 'A003', NULL, 'Nike', '2026-04-01', '2026-08-01'),
(44, '20809697', 'A003', NULL, 'Samsung', '2026-04-15', '2026-07-15'),
(45, '20809748', 'A003', NULL, 'Toyota', '2026-05-01', '2026-09-01'),
(46, '20809859', 'A003', NULL, 'Tesla', '2026-05-15', '2026-08-15'),
(47, '20811743', 'A003', NULL, 'Apple', '2026-06-01', '2026-10-01'),
(48, '20811803', 'A003', NULL, 'Microsoft', '2026-06-15', '2026-09-15'),
(49, '20812516', 'A003', NULL, 'Google', '2026-07-01', '2026-11-01'),
(50, '20814150', 'A003', NULL, 'Amazon', '2026-07-10', '2026-10-10'),
(54, '20805040', 'A001', 'A005', 'test1', '2026-04-22', '2026-05-01'),
(55, '20794457', 'C003', 'A006', 'zzzz', '2026-04-08', '2026-04-25'),
(56, '49838232', 'C003', 'A006', 'notOK', '2026-04-24', '2026-04-30');

-- --------------------------------------------------------

--
-- Table structure for table `programmes`
--

CREATE TABLE `programmes` (
  `programme_id` varchar(10) NOT NULL,
  `programme_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `programmes`
--

INSERT INTO `programmes` (`programme_id`, `programme_name`) VALUES
('BA1001', 'Education (TESOL)'),
('BA1002', 'English Language and Literature'),
('BA1003', 'English with Creative Writing'),
('BA1004', 'International Communication Studies'),
('BA1005', 'International Communications Studies with English Language and Literature'),
('BA1006', 'International Communications Studies with Film and Television Studies'),
('BA1007', 'International Communications Studies with Performing Arts'),
('BA1008', 'International Relations'),
('BA1009', 'International Relations with French'),
('BA1010', 'International Relations with Spanish'),
('BEd1001', 'TESOL'),
('BPharm1001', 'Pharmacy'),
('BSc1001', 'Business Economics and Finance'),
('BSc1002', 'Finance, Accounting and Management'),
('BSc1003', 'Finance, Management and Business Analytics'),
('BSc1004', 'International Business Management'),
('BSc1005', 'Economics'),
('BSc1006', 'Economics and International Economics'),
('BSc1007', 'Biotechnology'),
('BSc1008', 'Environmental Science'),
('BSc1009', 'Nutrition'),
('BSc1010', 'Computer Science'),
('BSc1011', 'Computer Science with Artificial Intelligence'),
('BSc1012', 'Mathematics and Data Science'),
('BSc1013', 'Biomedical Science'),
('BSc1014', 'Pharmaceutical and Health Sciences'),
('BSc1015', 'Applied Psychology and Management'),
('BSc1016', 'Psychology'),
('BSc1017', 'Psychology and Cognitive Neuroscience'),
('MEng1001', 'Chemical Engineering'),
('MEng1002', 'Chemical Engineering with Environmental Engineering'),
('MEng1003', 'Civil Engineering'),
('MEng1004', 'Electrical and Electronic Engineering'),
('MEng1005', 'Mechatronic Engineering'),
('MEng1006', 'Mechanical Engineering'),
('MPharm1001', 'Pharmacy');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(10) NOT NULL,
  `current_year` int(11) NOT NULL,
  `import_from_csv` tinyint(1) NOT NULL DEFAULT '0',
  `import_file_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `email`, `student_name`, `programme_id`, `current_year`, `import_from_csv`, `import_file_name`) VALUES
('10101010', 'aaa111@nottingham.edu.my', 'Darren Koh', 'BSc1011', 1, 1, 'try1_import'),
('10101011', 'aaa222@nottingham.edu.my', 'Willis Tan', 'BSc1012', 2, 1, 'try1_import'),
('10101100', 'aaa333@nottingham.edu.my', 'Bhub Bouldering', 'BSc1013', 3, 1, 'try1_import'),
('10101110', 'aaa555@nottingham.edu.my', 'Donald Trump', 'BSc1015', 5, 1, 'try1_import'),
('20609637', 'hfysg5@nottingham.edu.my', 'Siyu', 'BSc1011', 3, 0, NULL),
('20675394', 'hfykm5@nottingham.edu.my', 'Kamila', 'BSc1011', 2, 0, NULL),
('20676720', 'hfyjl36@nottingham.edu.my', 'Jialue Liao', 'BSc1012', 2, 0, NULL),
('20679455', 'hfyma18@nottingham.edu.my', 'Mohamed Hany Mohamed Abdelaziz Abdelmaksoud', 'BSc1014', 3, 0, NULL),
('20683692', 'hfyym6@nottingham.edu.my', 'Youssef Walid Eid Abdelrahim', 'BSc1011', 3, 0, NULL),
('20690412', 'efyma48@nottingham.edu.my', 'Mariah Azmir Faizal', 'BSc1008', 2, 0, NULL),
('20690663', 'hfyec6@nottingham.edu.my', 'Cheong Ethan', 'BSc1007', 2, 0, NULL),
('20700617', 'hfyzg1@nottingham.edu.my', 'Zhe', 'BSc1011', 3, 0, NULL),
('20701943', 'hfyjy12@nottingham.edu.my', 'Jun Zhe Yeong', 'BSc1012', 2, 0, NULL),
('20703441', 'hfyjs12@nottingham.edu.my', 'Jia En Sai', 'BSc1017', 3, 0, NULL),
('20705227', 'hfyrg3@nottingham.edu.my', 'Ryan Mustapha Ghulam Mustapha', 'BSc1012', 1, 0, NULL),
('20705238', 'hfyvt2@nottingham.edu.my', 'Valiant Zi Pin Tai', 'BSc1013', 2, 0, NULL),
('20705302', 'hfyhs5@nottingham.edu.my', 'Hin Joong Soo', 'BSc1015', 1, 0, NULL),
('20705375', 'efyhh14@nottingham.edu.my', 'Husam Feras Hosam Boshnaq', 'BSc1014', 1, 0, NULL),
('20706107', 'hfysy8@nottingham.edu.my', 'Shunxi', 'BSc1011', 3, 0, NULL),
('20708501', 'hfyyo2@nottingham.edu.my', 'You Sheng, Ciaran', 'BSc1011', 3, 0, NULL),
('20708827', 'hfyrl4@nottingham.edu.my', 'Rachel Huey Yen Lee', 'BSc1010', 3, 0, NULL),
('20709091', 'efyyn8@nottingham.edu.my', 'Yun Xin', 'BSc1011', 1, 0, NULL),
('20709815', 'efylq1@nottingham.edu.my', 'Lang', 'BSc1011', 2, 0, NULL),
('20709820', 'hfyjs13@nottingham.edu.my', 'Junta', 'BSc1011', 4, 0, NULL),
('20710895', 'hfyjt17@nottingham.edu.my', 'Jian Yun Tan', 'BSc1016', 2, 0, NULL),
('20711344', 'hfyaw3@nottingham.edu.my', 'Aiko Yi Rou Wong', 'BSc1015', 1, 0, NULL),
('20711677', 'hfywh4@nottingham.edu.my', 'Wei Feng Hue', 'BSc1011', 2, 0, NULL),
('20712533', 'hfyyl16@nottingham.edu.my', 'Yoonjae', 'BSc1011', 4, 0, NULL),
('20712542', 'efysf1@nottingham.edu.my', 'Samia Farzana', 'BSc1013', 3, 0, NULL),
('20713102', 'hfyjj4@nottingham.edu.my', 'Jun Jiet', 'BSc1011', 2, 0, NULL),
('20713226', 'hfyll10@nottingham.edu.my', 'Li You', 'BSc1011', 3, 0, NULL),
('20713495', 'hfyls4@nottingham.edu.my', 'Lei', 'BSc1011', 3, 0, NULL),
('20713862', 'hfyzw6@nottingham.edu.my', 'Zikai', 'BSc1011', 3, 0, NULL),
('20713959', 'hfymm21@nottingham.edu.my', 'Meenakshi', 'BSc1011', 1, 0, NULL),
('20713963', 'hfysk9@nottingham.edu.my', 'Seann Ryu Hearn Kwan', 'BSc1016', 1, 0, NULL),
('20714943', 'hfylf1@nottingham.edu.my', 'Linjie Fu', 'BSc1011', 1, 0, NULL),
('20715075', 'efyjt32@nottingham.edu.my', 'Jiexun Tang', 'BSc1009', 3, 0, NULL),
('20715078', 'hfymm22@nottingham.edu.my', 'Muhammad Faysal', 'BSc1011', 1, 0, NULL),
('20715200', 'hfyvl4@nottingham.edu.my', 'Venessa Li Ting Looi', 'BSc1007', 3, 0, NULL),
('20715271', 'hfytx1@nottingham.edu.my', 'Xen Xuen Tiew', 'BSc1011', 2, 0, NULL),
('20715364', 'hfywl12@nottingham.edu.my', 'Wing Yan', 'BSc1011', 4, 0, NULL),
('20716103', 'hfyzl16@nottingham.edu.my', 'Zirui Liu', 'BSc1017', 1, 0, NULL),
('20716333', 'hfygy1@nottingham.edu.my', 'Grace Shuang', 'BSc1011', 2, 0, NULL),
('20717402', 'hfyhr3@nottingham.edu.my', 'Harshicka Rajalingam', 'BSc1010', 1, 0, NULL),
('20717493', 'hfykc15@nottingham.edu.my', 'Kang Wei', 'BSc1011', 3, 0, NULL),
('20718823', 'hcymw2@nottingham.edu.my', 'Menghuan', 'BSc1011', 4, 0, NULL),
('20722321', 'hfyck5@nottingham.edu.my', 'Clarissa Jia Yi Kiew', 'BSc1011', 3, 0, NULL),
('20723833', 'hfyiy1@nottingham.edu.my', 'Ian Yu Sheng', 'BSc1011', 4, 0, NULL),
('20723858', 'hfykk7@nottingham.edu.my', 'Kiara Leshan', 'BSc1011', 4, 0, NULL),
('20749006', 'hcycz1@nottingham.edu.my', 'Chenhaoxi Zhou', 'MEng1005', 2, 0, NULL),
('20780335', 'hcyfd1@nottingham.edu.my', 'Fathima Sakinah Dil Fairaz', 'BSc1017', 2, 0, NULL),
('20782788', 'hcyrd2@nottingham.edu.my', 'Ruining Ding', 'BSc1009', 3, 0, NULL),
('20791953', 'hcytc2@nottingham.edu.my', 'Tianli Chen', 'BSc1007', 2, 0, NULL),
('20791965', 'hcycz2@nottingham.edu.my', 'Chaoyuan', 'BSc1011', 2, 0, NULL),
('20792131', 'hcyhz1@nottingham.edu.my', 'Hengyi Zhao', 'BSc1016', 1, 0, NULL),
('20792685', 'hcyml3@nottingham.edu.my', 'Mingcai Ling', 'BSc1009', 2, 0, NULL),
('20793088', 'hcycd1@nottingham.edu.my', 'Changhui Deng', 'BSc1007', 1, 0, NULL),
('20793790', 'hcywh5@nottingham.edu.my', 'Wu Han', 'BSc1011', 4, 0, NULL),
('20793978', 'hcytl3@nottingham.edu.my', 'Terence Kian Seng', 'BSc1011', 2, 0, NULL),
('20794457', 'hcyai1@nottingham.edu.my', 'Ali Ibrahim Ibrahim Mohamed', 'BSc1011', 2, 0, NULL),
('20795326', 'hcyjw3@nottingham.edu.my', 'Jinbo Wang', 'MEng1002', 3, 0, NULL),
('20796056', 'hcyml4@nottingham.edu.my', 'Mingxu', 'BSc1011', 3, 0, NULL),
('20796507', 'hcyyx2@nottingham.edu.my', 'Yifei Xie', 'MEng1004', 1, 0, NULL),
('20797433', 'hcykz2@nottingham.edu.my', 'Kaining Zuo', 'BSc1014', 1, 0, NULL),
('20797468', 'hcygl2@nottingham.edu.my', 'Guangbing', 'BSc1011', 4, 0, NULL),
('20797569', 'hcylc3@nottingham.edu.my', 'Lang', 'BSc1011', 2, 0, NULL),
('20797574', 'hcyxz2@nottingham.edu.my', 'Xinyi Zhong', 'BSc1015', 1, 0, NULL),
('20799262', 'hcynz1@nottingham.edu.my', 'Nanxi', 'BSc1011', 3, 0, NULL),
('20799618', 'hcymq1@nottingham.edu.my', 'Muhammad Hamdaan Qureshi', 'BSc1008', 3, 0, NULL),
('20800273', 'hcyjw4@nottingham.edu.my', 'Jun Bin', 'BSc1011', 3, 0, NULL),
('20800646', 'hcysc4@nottingham.edu.my', 'Shiyu Cao', 'BSc1013', 3, 0, NULL),
('20801522', 'edyhn2@nottingham.edu.my', 'Hao Yin Ng', 'BSc1007', 1, 0, NULL),
('20801771', 'hcyha1@nottingham.edu.my', 'Huda', 'BSc1011', 3, 0, NULL),
('20802060', 'hcyat2@nottingham.edu.my', 'Atsuhiro', 'BSc1011', 3, 0, NULL),
('20803923', 'hcycl7@nottingham.edu.my', 'Chenyu', 'BSc1011', 1, 0, NULL),
('20803979', 'hcyzt5@nottingham.edu.my', 'Zhiling Tang', 'BSc1008', 2, 0, NULL),
('20804611', 'hcysw2@nottingham.edu.my', 'Sixuan', 'BSc1011', 1, 0, NULL),
('20804966', 'hcysr4@nottingham.edu.my', 'Samay', 'BSc1011', 2, 0, NULL),
('20805040', 'hcyaa11@nottingham.edu.my', 'Aazzu', 'BSc1011', 2, 0, NULL),
('20805230', 'hcyyt3@nottingham.edu.my', 'Ying Qi', 'BSc1011', 2, 0, NULL),
('20805281', 'hcycl8@nottingham.edu.my', 'Chen Yi', 'BSc1011', 2, 0, NULL),
('20806299', 'hcydk2@nottingham.edu.my', 'Daniyal Khan', 'MEng1003', 3, 0, NULL),
('20806311', 'hcyyz2@nottingham.edu.my', 'Yangting', 'BSc1011', 1, 0, NULL),
('20806313', 'hcyyg3@nottingham.edu.my', 'Yutao Gao', 'BSc1008', 2, 0, NULL),
('20806316', 'hcyhz3@nottingham.edu.my', 'Hanrui', 'BSc1011', 4, 0, NULL),
('20806377', 'hcykm1@nottingham.edu.my', 'Khalid Yousef Mohamad Shaker', 'BSc1008', 2, 0, NULL),
('20806478', 'hcyjy6@nottingham.edu.my', 'Jiachang', 'BSc1011', 1, 0, NULL),
('20806629', 'hcyqy1@nottingham.edu.my', 'Qianqian Yang', 'MEng1001', 1, 0, NULL),
('20806655', 'hcyjl11@nottingham.edu.my', 'Junhao Li', 'BSc1012', 2, 0, NULL),
('20807243', 'hcyjm2@nottingham.edu.my', 'Jacques', 'BSc1011', 1, 0, NULL),
('20807491', 'hcyhs4@nottingham.edu.my', 'Hong Bin Soon', 'BSc1016', 1, 0, NULL),
('20807535', 'hcyre1@nottingham.edu.my', 'Richard', 'BSc1011', 2, 0, NULL),
('20807958', 'hcyxl7@nottingham.edu.my', 'Xitai', 'BSc1011', 2, 0, NULL),
('20808475', 'hcycy1@nottingham.edu.my', 'Canshuo', 'BSc1011', 2, 0, NULL),
('20808713', 'hcylz1@nottingham.edu.my', 'Lei', 'BSc1011', 3, 0, NULL),
('20808856', 'hcyms6@nottingham.edu.my', 'Muhammad Rafay', 'BSc1011', 4, 0, NULL),
('20809697', 'hcyzz4@nottingham.edu.my', 'Zexi Zhang', 'MEng1006', 3, 0, NULL),
('20809748', 'hcyzh1@nottingham.edu.my', 'Zhuohang He', 'BSc1010', 3, 0, NULL),
('20809859', 'hcyka4@nottingham.edu.my', 'Khizer Asim', 'BSc1010', 2, 0, NULL),
('20810450', 'hcyyh3@nottingham.edu.my', 'Yuqing', 'BSc1011', 1, 0, NULL),
('20811743', 'hcyjc13@nottingham.edu.my', 'Jie Hui Chan', 'BSc1009', 2, 0, NULL),
('20811803', 'hcysk3@nottingham.edu.my', 'Shi Qi Koh', 'BSc1016', 1, 0, NULL),
('20812516', 'hcylp2@nottingham.edu.my', 'Lakshme Poo Balan', 'BSc1014', 3, 0, NULL),
('20814150', 'hcyqm1@nottingham.edu.my', 'Qoid Rafif Mohd Fadly', 'BSc1015', 3, 0, NULL),
('49838232', 'wongjb66@gmail.com', 'ok', 'MPharm1001', 1, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `assessor_id` varchar(20) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','assessor') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_id`, `assessor_id`, `email`, `password`, `full_name`, `role`) VALUES
(1, 1, NULL, 'hfywl11@nottingham.edu.my', '$2y$10$MIAQaDxzwEZHM6s62dOOAO6LqJIOfRqNjiJgDaTlAe1fsHK5qtFrO', 'Loo Weiqi', 'admin'),
(2, 2, NULL, 'hfywl12@nottingham.edu.my', 'hfywl12@nottingham.edu.my', 'Lai Wing Yan', 'admin'),
(3, 3, NULL, 'hcyjw4@nottingham.edu.my', '$2y$10$tDa7vLFv7Fp7Q9vGotkwIOibjDbl97r7/tEbj5w9FjEaFI2DXm9tW', 'Wong Jun Bin', 'admin'),
(4, NULL, 'A001', 'ChyeCheah.Tan@nottingham.edu.my', '$2y$10$b50CAwOWO.J8EBn7Vv4SreO2p2fBATKdO04jybXz2UwABfRHZ/7.O', 'Dr Tan Chye Cheah', 'assessor'),
(5, NULL, 'A002', 'hcxwm1@nottingham.edu.my', '$2y$10$qeDrbaXxM5bnC6Vqddpz7.JKoiKsdH2X90xGXuYlV1FwQF2MOay4W', 'Ms Kelly Tan Kai Ling', 'assessor'),
(6, NULL, 'A003', 'hcymt2@nottingham.edu.my', 'hcymt2@nottingham.edu.my', 'Ms Chinthanika Nelummali Jayani Iddamaloda', 'assessor'),
(7, NULL, 'A004', 'meiqi.lee@apple.com', 'meiqi.lee@apple.com', 'Lee Mei Qi', 'assessor'),
(8, NULL, 'A005', 'ahmad.zaki@microsoft.com', '$2y$10$yiiWDGg1U6Zdbwh6UrYXauFW9LQkvVPbREBY90apgWp5z8QRjEYtG', 'Ahmad Zaki Bin Idris', 'assessor'),
(9, NULL, 'A006', 'pravin.kumar@google.com', 'pravin.kumar@google.com', 'Pravin Kumar', 'assessor'),
(11, NULL, 'B001', 'john.tan@example.com', '$2y$10$I4o4ZsET2rl7C/8tEnKBQOb2fkgNF5EsRe3oJtYdUSv3hFWVFfR0m', 'Dr John Tan', 'assessor'),
(12, NULL, 'B002', 'alicia.wong@example.com', '$2y$10$95qWlmZSfB5L4QH7UbrIJe.jX2n/nMhIXXbIXzwJk9KFgIfNjagQ2', 'Ms Alicia Wong', 'assessor'),
(13, NULL, 'B003', 'lim.weijian@example.com', '$2y$10$wDuyXzQrLPMySQVtYyg9xeBhvRjv7OPfB0a5tIqhumUXSZhOrehkW', 'Prof Lim Wei Jian', 'assessor'),
(16, NULL, 'C001', 'ahmad.faiz@nottingham.edu.my', '$2y$10$Tmjn33v0uYS3f9e/iOaQFuZaCoTzOybzubhLNwKp3MurrxFv4soyS', 'Dr Ahmad Faiz bin Rahman', 'assessor'),
(17, NULL, 'C002', 'nur.aina@nottingham.edu.my', '$2y$10$TLsEP53Ps1Hbb0g1e/Zb5uvUJjASAGyKThxTP7gbSwPvmzVLOG3QO', 'Dr Nur Aina Binti Salleh', 'assessor'),
(18, NULL, 'C003', 'wei.jian@nottingham.edu.my', '$2y$10$qHy5zoPsMw5rGxudxvzlMe/r06/aTKJAFWvQPVsL.14SoEBxh3ndC', 'Mr Lim Wei Jian', 'assessor');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `fk_activity_logs_user` (`user_id`),
  ADD KEY `idx_activity_logs_actor_assessor` (`actor_assessor_id`);

--
-- Indexes for table `assessments`
--
ALTER TABLE `assessments`
  ADD PRIMARY KEY (`assessment_id`),
  ADD KEY `internship_id` (`internship_id`),
  ADD KEY `fk_assessments_assessor` (`assessor_id`);

--
-- Indexes for table `assessor_profiles`
--
ALTER TABLE `assessor_profiles`
  ADD PRIMARY KEY (`assessor_id`);

--
-- Indexes for table `internships`
--
ALTER TABLE `internships`
  ADD PRIMARY KEY (`internship_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `fk_internships_lecturer` (`lecturer_id`),
  ADD KEY `fk_internships_supervisor` (`supervisor_id`);

--
-- Indexes for table `programmes`
--
ALTER TABLE `programmes`
  ADD PRIMARY KEY (`programme_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `programme_id` (`programme_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `assessor_id` (`assessor_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `assessments`
--
ALTER TABLE `assessments`
  MODIFY `assessment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `internships`
--
ALTER TABLE `internships`
  MODIFY `internship_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `assessments`
--
ALTER TABLE `assessments`
  ADD CONSTRAINT `assessments_ibfk_1` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_assessments_assessor` FOREIGN KEY (`assessor_id`) REFERENCES `assessor_profiles` (`assessor_id`) ON DELETE SET NULL;

--
-- Constraints for table `assessor_profiles`
--
ALTER TABLE `assessor_profiles`
  ADD CONSTRAINT `assessor_profiles_ibfk_1` FOREIGN KEY (`assessor_id`) REFERENCES `users` (`assessor_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `internships`
--
ALTER TABLE `internships`
  ADD CONSTRAINT `fk_internships_lecturer` FOREIGN KEY (`lecturer_id`) REFERENCES `assessor_profiles` (`assessor_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_internships_supervisor` FOREIGN KEY (`supervisor_id`) REFERENCES `assessor_profiles` (`assessor_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `internships_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`programme_id`) REFERENCES `programmes` (`programme_id`);
COMMIT;

ALTER TABLE `assessments` MODIFY COLUMN `assessor_id` VARCHAR(20) NULL;

ALTER TABLE `assessments` DROP FOREIGN KEY `fk_assessments_assessor`;
ALTER TABLE `assessments` ADD CONSTRAINT `fk_assessments_assessor` 
FOREIGN KEY (`assessor_id`) REFERENCES `assessor_profiles` (`assessor_id`) 
ON DELETE SET NULL;

ALTER TABLE `internships` DROP FOREIGN KEY `internships_ibfk_2`;
ALTER TABLE `internships` DROP COLUMN `assessor_id`;

COMMIT;

-- Update supervisor assignments for existing internships
UPDATE internships SET supervisor_id = 'A004' WHERE internship_id BETWEEN 1 AND 10;
UPDATE internships SET supervisor_id = 'A005' WHERE internship_id BETWEEN 11 AND 20;
UPDATE internships SET supervisor_id = 'A006' WHERE internship_id BETWEEN 21 AND 30;
UPDATE internships SET supervisor_id = 'A004' WHERE internship_id BETWEEN 31 AND 40;
UPDATE internships SET supervisor_id = 'A005' WHERE internship_id BETWEEN 41 AND 50;

UPDATE assessments SET 
    undertaking_tasks = undertaking_tasks / 10,
    health_safety = health_safety / 10,
    theory_use = theory_use / 10,
    report_presentation = report_presentation / 10,
    language_clarity = language_clarity / 10,
    lifelong_learning = lifelong_learning / 10,
    project_management = project_management / 10,
    time_management = time_management / 10
WHERE undertaking_tasks > 10 OR health_safety > 10 OR theory_use > 10 
   OR report_presentation > 15 OR language_clarity > 10 
   OR lifelong_learning > 15 OR project_management > 15 OR time_management > 15;

UPDATE assessments SET final_score = (
    (undertaking_tasks / 10 * 0.10) +
    (health_safety / 10 * 0.10) +
    (theory_use / 10 * 0.10) +
    (report_presentation / 15 * 0.15) +
    (language_clarity / 10 * 0.10) +
    (lifelong_learning / 15 * 0.15) +
    (project_management / 15 * 0.15) +
    (time_management / 15 * 0.15)
) * 100;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
