-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Apr 25, 2026 at 08:21 PM
-- Server version: 5.7.24
-- PHP Version: 8.3.1

CREATE DATABASE IF NOT EXISTS `comp1044_database`;
USE `comp1044_database`;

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
(7, 2, 'Lecturer', 'A001', 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 8.00, 'Happiness depends upon ourselves.'),
(11, 19, 'Lecturer', 'A001', 2.00, 2.00, 2.00, 2.00, 2.00, 2.00, 2.00, 2.00, 16.00, 'Freedom is what you do with what has been done to you.'),
(13, 7, 'Lecturer', 'A001', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'Barely come to class, 0 effort for school, not good at clash'),
(14, 8, 'Lecturer', 'A001', 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 8.00, 'He who opens a school door, closes a prison.\r\n'),
(17, 11, 'Lecturer', 'A001', 6.00, 6.00, 6.00, 6.00, 6.00, 6.00, 6.00, 6.00, 48.00, 'The greater the difficulty, the more glory in surmounting it.'),
(20, 14, 'Lecturer', 'A001', 9.00, 9.00, 9.00, 9.00, 9.00, 9.00, 9.00, 9.00, 72.00, 'The unexamined life is not worth living.'),
(23, 15, 'Lecturer', 'A001', 10.00, 10.00, 10.00, 15.00, 10.00, 15.00, 15.00, 15.00, 100.00, 'He who conquers himself is the mightiest warrior.'),
(24, 16, 'Lecturer', 'A001', 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 1.00, 8.00, 'Waste no more time arguing what a good man should be. Be one.'),
(27, 20, 'Lecturer', 'A001', 10.00, 10.00, 10.00, 0.00, 10.00, 7.00, 10.00, 10.00, 67.00, 'No man ever steps in the same river twice.'),
(28, 26, 'Lecturer', 'A002', 10.00, 10.00, 10.00, 15.00, 10.00, 10.00, 15.00, 15.00, 95.00, 'My SE groupmate, very chill also, pass'),
(29, 2, 'Supervisor', 'A005', 10.00, 10.00, 10.00, 10.00, 10.00, 10.00, 10.00, 10.00, 80.00, '“He who has a why to live can bear almost any how.” — Friedrich Nietzsche'),
(30, 7, 'Supervisor', 'A005', 10.00, 10.00, 10.00, 15.00, 10.00, 15.00, 15.00, 15.00, 100.00, '“Man is condemned to be free; because once thrown into the world, he is responsible for everything he does.” — Jean-Paul Sartre'),
(31, 11, 'Supervisor', 'A005', 10.00, 10.00, 10.00, 10.00, 10.00, 10.00, 0.00, 0.00, 60.00, '“Knowing yourself is the beginning of all wisdom.” — Aristotle'),
(32, 15, 'Supervisor', 'A005', 6.00, 7.00, 7.00, 6.00, 6.00, 7.00, 6.00, 7.00, 52.00, '\"67, 67, six seven\" - Benjamin Le Compte the great Six Seven'),
(33, 16, 'Supervisor', 'A005', 7.00, 7.00, 7.00, 7.00, 7.00, 7.00, 7.00, 7.00, 56.00, '“The impediment to action advances action. What stands in the way becomes the way.” — Marcus');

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
  `available` tinyint(1) NOT NULL DEFAULT '1',
  `import_from_csv` tinyint(1) NOT NULL DEFAULT '0',
  `import_file_name` varchar(255) DEFAULT NULL,
  `assessor_type` enum('Lecturer','Industry Supervisor') NOT NULL DEFAULT 'Lecturer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `assessor_profiles`
--

INSERT INTO `assessor_profiles` (`assessor_id`, `department`, `academic_title`, `specialisation`, `max_students`, `available`, `import_from_csv`, `import_file_name`, `assessor_type`) VALUES
('A001', 'School of Computer Science', 'Dr', 'Data Science, Machine Learning', 25, 1, 0, NULL, 'Lecturer'),
('A002', 'School of Computer Science', 'Ms', 'Software Engineering, Web Development', 10, 0, 0, NULL, 'Lecturer'),
('A003', 'School of Mathematical Sciences', 'Ms', 'Applied Mathematics, Statistics', 10, 1, 0, NULL, 'Lecturer'),
('A005', 'Cloud Solutions Architecture', 'Mr', 'Azure Cloud & Data Security', 30, 1, 0, NULL, 'Industry Supervisor'),
('A006', 'Search Quality & Operations', 'Mr', 'Machine Learning & Local Search', 30, 1, 0, NULL, 'Industry Supervisor'),
('C003', 'School of Computer Science', 'Mr', 'Database Systems, Web Development', 10, 1, 1, 'default_Assessor', 'Lecturer');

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
(2, '20679455', 'A001', 'A005', 'Microsoft', '2026-01-15', '2026-03-15'),
(7, '20705227', 'A001', 'A005', 'Samsung', '2026-04-01', '2026-07-01'),
(8, '20705238', 'A001', 'A005', 'Toyota', '2026-04-15', '2026-08-15'),
(11, '20708827', 'A001', 'A005', 'Apple', '2026-06-01', '2026-09-01'),
(14, '20711677', 'A001', 'A005', 'Amazon', '2026-07-10', '2026-09-10'),
(15, '20712542', 'A001', 'A005', 'Coca-Cola', '2026-08-01', '2026-11-01'),
(16, '20713963', 'A001', 'A005', 'Nike', '2026-08-15', '2026-12-15'),
(19, '20715200', 'A001', 'A005', 'Tesla', '2026-10-01', '2026-12-31'),
(20, '20715271', 'A001', 'A005', 'Apple', '2026-01-05', '2026-04-05'),
(21, '20716103', 'A002', 'A005', 'Microsoft', '2026-01-10', '2026-05-10'),
(25, '20782788', 'A002', 'A005', 'Nike', '2026-03-15', '2026-06-15'),
(26, '20791953', 'A002', 'A005', 'Samsung', '2026-04-01', '2026-08-01'),
(28, '20792685', 'A002', 'A005', 'Tesla', '2026-05-01', '2026-09-01'),
(31, '20796507', 'A002', 'A005', 'Google', '2026-06-15', '2026-10-15'),
(33, '20797574', 'A002', 'A005', 'Coca-Cola', '2026-07-10', '2026-10-10'),
(34, '20799618', 'A002', 'A005', 'Nike', '2026-08-01', '2026-12-01'),
(35, '20800646', 'A002', 'A005', 'Samsung', '2026-08-15', '2026-11-15'),
(37, '20803979', 'A002', 'A005', 'Tesla', '2026-09-10', '2026-12-10'),
(39, '20806313', 'A002', 'A005', 'Microsoft', '2026-01-20', '2026-04-20'),
(41, '20806629', 'A003', 'A005', 'Amazon', '2026-03-01', '2026-06-01'),
(44, '20809697', 'A003', 'A005', 'Samsung', '2026-04-15', '2026-07-15'),
(48, '20811803', 'A003', 'A005', 'Microsoft', '2026-06-15', '2026-09-15'),
(50, '20814150', 'A003', 'A005', 'Amazon', '2026-07-10', '2026-10-10'),
(62, '20703442', 'A003', 'A005', '777 company', '2026-04-26', '2026-05-06'),
(63, '20711344', 'A001', 'A005', 'Google', '2026-04-26', '2026-05-08');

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
('20679455', 'hfyma18@nottingham.edu.my', 'Mohamed Hany Mohamed Abdelaziz Abdelmaksoud', 'BSc1014', 3, 0, NULL),
('20703441', 'hfyjs12@nottingham.edu.my', 'Jia En Sai', 'BSc1017', 3, 1, 'default_import'),
('20703442', 'hfyrz8@nottingham.edu.my', 'Darren Koh', 'BSc1001', 1, 0, NULL),
('20705227', 'hfyrg3@nottingham.edu.my', 'Ryan Mustapha Ghulam Mustapha', 'BSc1012', 1, 0, NULL),
('20705238', 'hfyvt2@nottingham.edu.my', 'Valiant Zi Pin Tai', 'BSc1013', 2, 0, NULL),
('20708827', 'hfyrl4@nottingham.edu.my', 'Rachel Huey Yen Lee', 'BSc1010', 3, 0, NULL),
('20709091', 'efyyn8@nottingham.edu.my', 'Yun Xin', 'BSc1011', 1, 1, 'default_import'),
('20711344', 'hfyaw3@nottingham.edu.my', 'Aiko Yi Rou Wong', 'BSc1015', 1, 0, NULL),
('20711677', 'hfywh4@nottingham.edu.my', 'Wei Feng Hue', 'BSc1011', 2, 0, NULL),
('20712542', 'efysf1@nottingham.edu.my', 'Samia Farzana', 'BSc1013', 3, 0, NULL),
('20713963', 'hfysk9@nottingham.edu.my', 'Seann Ryu Hearn Kwan', 'BSc1016', 1, 0, NULL),
('20715200', 'hfyvl4@nottingham.edu.my', 'Venessa Li Ting Looi', 'BSc1007', 3, 0, NULL),
('20715271', 'hfytx1@nottingham.edu.my', 'Xen Xuen Tiew', 'BSc1011', 2, 0, NULL),
('20716103', 'hfyzl16@nottingham.edu.my', 'Zirui Liu', 'BSc1017', 1, 0, NULL),
('20722321', 'hfyck5@nottingham.edu.my', 'Clarissa Jia Yi Kiew', 'BSc1011', 3, 1, 'default_import'),
('20782788', 'hcyrd2@nottingham.edu.my', 'Ruining Ding', 'BSc1009', 3, 0, NULL),
('20791953', 'hcytc2@nottingham.edu.my', 'Tianli Chen', 'BSc1007', 2, 0, NULL),
('20792685', 'hcyml3@nottingham.edu.my', 'Mingcai Ling', 'BSc1009', 2, 0, NULL),
('20796056', 'hcyml4@nottingham.edu.my', 'Mingxu', 'BSc1011', 3, 1, 'default_import'),
('20796507', 'hcyyx2@nottingham.edu.my', 'Yifei Xie', 'MEng1004', 1, 0, NULL),
('20797574', 'hcyxz2@nottingham.edu.my', 'Xinyi Zhong', 'BSc1015', 1, 0, NULL),
('20799618', 'hcymq1@nottingham.edu.my', 'Muhammad Hamdaan Qureshi', 'BSc1008', 3, 0, NULL),
('20800646', 'hcysc4@nottingham.edu.my', 'Shiyu Cao', 'BSc1013', 3, 0, NULL),
('20803979', 'hcyzt5@nottingham.edu.my', 'Zhiling Tang', 'BSc1008', 2, 0, NULL),
('20805230', 'hcyyt3@nottingham.edu.my', 'Ying Qi', 'BSc1011', 2, 1, 'default_import'),
('20806313', 'hcyyg3@nottingham.edu.my', 'Yutao Gao', 'BSc1008', 2, 0, NULL),
('20806629', 'hcyqy1@nottingham.edu.my', 'Qianqian Yang', 'MEng1001', 1, 0, NULL),
('20809697', 'hcyzz4@nottingham.edu.my', 'Zexi Zhang', 'MEng1006', 3, 0, NULL),
('20811803', 'hcysk3@nottingham.edu.my', 'Shi Qi Koh', 'BSc1016', 1, 0, NULL),
('20814150', 'hcyqm1@nottingham.edu.my', 'Qoid Rafif Mohd Fadly', 'BSc1015', 3, 0, NULL);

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
(2, 2, NULL, 'hfywl12@nottingham.edu.my', '$2y$10$IauEUxdQxut3TyUxfYyWX.Yh4z74Jn1Wb60Y.P9FnpvfpwKHEceCi', 'Lai Wing Yan', 'admin'),
(3, 3, NULL, 'hcyjw4@nottingham.edu.my', '$2y$10$tDa7vLFv7Fp7Q9vGotkwIOibjDbl97r7/tEbj5w9FjEaFI2DXm9tW', 'Wong Jun Bin', 'admin'),
(4, NULL, 'A001', 'ChyeCheah.Tan@nottingham.edu.my', '$2y$10$b50CAwOWO.J8EBn7Vv4SreO2p2fBATKdO04jybXz2UwABfRHZ/7.O', 'Dr Tan Chye Cheah', 'assessor'),
(5, NULL, 'A002', 'hcxwm1@nottingham.edu.my', '$2y$10$qeDrbaXxM5bnC6Vqddpz7.JKoiKsdH2X90xGXuYlV1FwQF2MOay4W', 'Ms Kelly Tan Kai Ling', 'assessor'),
(6, NULL, 'A003', 'hcymt2@nottingham.edu.my', '$2y$10$fw//t2/Xox0wtzijCRe7AeyEqhWkDJ5GQ66ny.DiGckt2uogUCGf.', 'Ms Chinthanika Nelummali Jayani Iddamaloda', 'assessor'),
(8, NULL, 'A005', 'ahmad.zaki@microsoft.com', '$2y$10$yiiWDGg1U6Zdbwh6UrYXauFW9LQkvVPbREBY90apgWp5z8QRjEYtG', 'Ahmad Zaki Bin Idris', 'assessor'),
(9, NULL, 'A006', 'pravin.kumar@google.com', '$2y$10$crxuJ1zD7KjMrZXRGui8/OfJ05dw.lFanpjRVwH0hdzTIHhG3GciC', 'Pravin Kumar', 'assessor'),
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
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=189;

--
-- AUTO_INCREMENT for table `assessments`
--
ALTER TABLE `assessments`
  MODIFY `assessment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `internships`
--
ALTER TABLE `internships`
  MODIFY `internship_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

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

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
