-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 11, 2026 at 07:26 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `wachemo_dss`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `role` varchar(50) DEFAULT 'Admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `username`, `full_name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'admin1', 'Dr. Samuel Mekonnen', 'samuel.mekonnen@wachemo.edu.et', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Super Admin', '2026-02-07 18:18:59'),
(2, 'registrar', 'Mrs. Tigist Alemayehu', 'tigist.alemayehu@wachemo.edu.et', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Registrar', '2026-02-07 18:18:59'),
(3, 'dssadmin', 'Mr. Daniel Bekele', 'daniel.bekele@wachemo.edu.et', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'DSS Admin', '2026-02-07 18:18:59');

-- --------------------------------------------------------

--
-- Table structure for table `allocation_results`
--

CREATE TABLE `allocation_results` (
  `allocation_id` int(11) NOT NULL,
  `student_id` varchar(20) DEFAULT NULL,
  `dept_id` int(11) DEFAULT NULL,
  `allocated_campus` varchar(50) DEFAULT NULL,
  `status` enum('Allocated','Confirmed','Rejected') DEFAULT 'Allocated',
  `allocation_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `log_id` int(11) NOT NULL,
  `table_name` varchar(50) DEFAULT NULL,
  `record_id` varchar(50) DEFAULT NULL,
  `action` varchar(20) DEFAULT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_data`)),
  `changed_by` varchar(50) DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `dept_id` int(11) NOT NULL,
  `dept_name` varchar(100) NOT NULL,
  `college` varchar(100) DEFAULT NULL,
  `campus` varchar(50) DEFAULT 'Main',
  `stream` enum('Natural','Social') NOT NULL,
  `capacity` int(11) DEFAULT 100,
  `current_filled` int(11) DEFAULT 0,
  `requires_coc` tinyint(1) DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`dept_id`, `dept_name`, `college`, `campus`, `stream`, `capacity`, `current_filled`, `requires_coc`, `description`, `created_at`) VALUES
(1, 'Computer Science', 'College of Engineering and Technology', 'Main', 'Natural', 120, 0, 0, 'Study of computing principles and software development', '2026-02-07 18:18:59'),
(2, 'Software Engineering', 'College of Engineering and Technology', 'Main', 'Natural', 100, 0, 0, 'Software design, development and maintenance', '2026-02-07 18:18:59'),
(3, 'Information Technology', 'College of Engineering and Technology', 'Main', 'Natural', 90, 0, 0, 'IT systems and infrastructure management', '2026-02-07 18:18:59'),
(4, 'Information Systems', 'College of Engineering and Technology', 'Main', 'Natural', 80, 0, 0, 'Business information systems analysis and design', '2026-02-07 18:18:59'),
(5, 'Civil Engineering', 'College of Engineering and Technology', 'Main', 'Natural', 100, 0, 0, 'Design and construction of infrastructure', '2026-02-07 18:18:59'),
(6, 'Construction Technology and Management', 'College of Engineering and Technology', 'Main', 'Natural', 85, 0, 0, 'Construction project management', '2026-02-07 18:18:59'),
(7, 'Geomatics Engineering', 'College of Engineering and Technology', 'Main', 'Natural', 70, 0, 0, 'Surveying and geospatial information', '2026-02-07 18:18:59'),
(8, 'Hydraulics and Water Resource Engineering', 'College of Engineering and Technology', 'Main', 'Natural', 75, 0, 0, 'Water resources management and engineering', '2026-02-07 18:18:59'),
(9, 'Architecture', 'College of Engineering and Technology', 'Main', 'Natural', 65, 0, 0, 'Building design and planning', '2026-02-07 18:18:59'),
(10, 'Electrical and Computer Engineering', 'College of Engineering and Technology', 'Main', 'Natural', 95, 0, 0, 'Electrical systems and computer hardware', '2026-02-07 18:18:59'),
(11, 'Mechanical Engineering', 'College of Engineering and Technology', 'Main', 'Natural', 90, 0, 0, 'Mechanical systems design and manufacturing', '2026-02-07 18:18:59'),
(12, 'Chemical Engineering', 'College of Engineering and Technology', 'Main', 'Natural', 70, 0, 0, 'Chemical processes and production', '2026-02-07 18:18:59'),
(13, 'Electro-Mechanical Engineering', 'College of Engineering and Technology', 'Main', 'Natural', 75, 0, 0, 'Combined electrical and mechanical systems', '2026-02-07 18:18:59'),
(14, 'Medicine', 'College of Medicine and Health Sciences', 'Main', 'Natural', 70, 0, 1, 'Medical doctor program', '2026-02-07 18:18:59'),
(15, 'Public Health', 'College of Medicine and Health Sciences', 'Main', 'Natural', 85, 0, 1, 'Community and public health studies', '2026-02-07 18:18:59'),
(16, 'Pharmacy', 'College of Medicine and Health Sciences', 'Main', 'Natural', 60, 0, 1, 'Pharmaceutical sciences and drug development', '2026-02-07 18:18:59'),
(17, 'Medical Laboratory Sciences', 'College of Medicine and Health Sciences', 'Main', 'Natural', 75, 0, 1, 'Clinical laboratory diagnostics', '2026-02-07 18:18:59'),
(18, 'Comprehensive Nursing', 'College of Medicine and Health Sciences', 'Main', 'Natural', 100, 0, 1, 'Nursing care and patient management', '2026-02-07 18:18:59'),
(19, 'Midwifery', 'College of Medicine and Health Sciences', 'Main', 'Natural', 65, 0, 1, 'Maternal and child healthcare', '2026-02-07 18:18:59'),
(20, 'Anesthesia', 'College of Medicine and Health Sciences', 'Main', 'Natural', 55, 0, 1, 'Anesthesiology and pain management', '2026-02-07 18:18:59'),
(21, 'Health Informatics', 'College of Medicine and Health Sciences', 'Main', 'Natural', 70, 0, 1, 'Healthcare information systems', '2026-02-07 18:18:59'),
(22, 'Accounting and Finance', 'College of Business and Economics', 'Main', 'Social', 120, 0, 0, 'Financial accounting and investment management', '2026-02-07 18:18:59'),
(23, 'Economics', 'College of Business and Economics', 'Main', 'Social', 100, 0, 0, 'Economic theory and policy analysis', '2026-02-07 18:18:59'),
(24, 'Management', 'College of Business and Economics', 'Main', 'Social', 110, 0, 0, 'Organizational and business management', '2026-02-07 18:18:59'),
(25, 'Marketing Management', 'College of Business and Economics', 'Main', 'Social', 95, 0, 0, 'Market research and product promotion', '2026-02-07 18:18:59'),
(26, 'Public Administration and Development Management', 'College of Business and Economics', 'Main', 'Social', 85, 0, 0, 'Public sector administration', '2026-02-07 18:18:59'),
(27, 'Tourism and Hotel Management', 'College of Business and Economics', 'Main', 'Social', 70, 0, 0, 'Tourism industry and hotel operations', '2026-02-07 18:18:59'),
(28, 'Mathematics', 'College of Natural and Computational Sciences', 'Main', 'Natural', 90, 0, 0, 'Pure and applied mathematics', '2026-02-07 18:18:59'),
(29, 'Physics', 'College of Natural and Computational Sciences', 'Main', 'Natural', 80, 0, 0, 'Physical sciences and principles', '2026-02-07 18:18:59'),
(30, 'Chemistry', 'College of Natural and Computational Sciences', 'Main', 'Natural', 85, 0, 0, 'Chemical sciences and analysis', '2026-02-07 18:18:59'),
(31, 'Biology', 'College of Natural and Computational Sciences', 'Main', 'Natural', 95, 0, 0, 'Biological sciences and organisms', '2026-02-07 18:18:59'),
(32, 'Statistics', 'College of Natural and Computational Sciences', 'Main', 'Natural', 75, 0, 0, 'Statistical analysis and data science', '2026-02-07 18:18:59'),
(33, 'Sport Science', 'College of Natural and Computational Sciences', 'Main', 'Natural', 65, 0, 0, 'Sports and exercise sciences', '2026-02-07 18:18:59'),
(34, 'Geology', 'College of Natural and Computational Sciences', 'Main', 'Natural', 70, 0, 0, 'Earth sciences and mineral resources', '2026-02-07 18:18:59'),
(35, 'Biotechnology', 'College of Natural and Computational Sciences', 'Main', 'Natural', 60, 0, 0, 'Biological technology applications', '2026-02-07 18:18:59'),
(36, 'Plant Science', 'College of Agricultural Sciences', 'Main', 'Natural', 85, 0, 0, 'Crop production and plant biology', '2026-02-07 18:18:59'),
(37, 'Animal Science', 'College of Agricultural Sciences', 'Main', 'Natural', 80, 0, 0, 'Livestock production and management', '2026-02-07 18:18:59'),
(38, 'Natural Resource Management', 'College of Agricultural Sciences', 'Main', 'Natural', 75, 0, 0, 'Environmental resource conservation', '2026-02-07 18:18:59'),
(39, 'Horticulture', 'College of Agricultural Sciences', 'Main', 'Natural', 70, 0, 0, 'Fruit, vegetable and ornamental plant cultivation', '2026-02-07 18:18:59'),
(40, 'Environmental Science', 'College of Agricultural Sciences', 'Main', 'Natural', 65, 0, 0, 'Environmental studies and conservation', '2026-02-07 18:18:59'),
(41, 'English Language and Literature', 'College of Social Sciences and Humanities', 'Main', 'Social', 90, 0, 0, 'English studies and literary analysis', '2026-02-07 18:18:59'),
(42, 'Geography and Environmental Studies', 'College of Social Sciences and Humanities', 'Main', 'Social', 80, 0, 0, 'Geographical and environmental research', '2026-02-07 18:18:59'),
(43, 'Hadiyissa Language and Literature', 'College of Social Sciences and Humanities', 'Main', 'Social', 60, 0, 0, 'Hadiyissa language and cultural studies', '2026-02-07 18:18:59'),
(44, 'Psychology', 'College of Social Sciences and Humanities', 'Main', 'Social', 85, 0, 0, 'Human behavior and mental processes', '2026-02-07 18:18:59'),
(45, 'Sociology', 'College of Social Sciences and Humanities', 'Main', 'Social', 75, 0, 0, 'Society and social relationships', '2026-02-07 18:18:59'),
(46, 'History and Heritage Management', 'College of Social Sciences and Humanities', 'Main', 'Social', 70, 0, 0, 'Historical studies and cultural heritage', '2026-02-07 18:18:59'),
(47, 'Kambatissa Language and Literature', 'College of Social Sciences and Humanities', 'Durame', 'Social', 50, 0, 0, 'Kambatissa language and cultural heritage studies', '2026-02-07 18:18:59'),
(48, 'Management', 'College of Business and Economics', 'Durame', 'Social', 80, 0, 0, 'Business and organizational management', '2026-02-07 18:18:59'),
(49, 'Accounting', 'College of Business and Economics', 'Durame', 'Social', 70, 0, 0, 'Financial accounting and bookkeeping', '2026-02-07 18:18:59'),
(50, 'Biology', 'College of Natural and Computational Sciences', 'Durame', 'Natural', 60, 0, 0, 'Biological sciences', '2026-02-07 18:18:59'),
(51, 'Chemistry', 'College of Natural and Computational Sciences', 'Durame', 'Natural', 55, 0, 0, 'Chemical sciences', '2026-02-07 18:18:59'),
(52, 'Mathematics', 'College of Natural and Computational Sciences', 'Durame', 'Natural', 65, 0, 0, 'Mathematical sciences', '2026-02-07 18:18:59'),
(53, 'Agriculture', 'College of Agriculture', 'Durame', 'Natural', 75, 0, 0, 'General agricultural sciences', '2026-02-07 18:18:59'),
(54, 'Animal Science', 'College of Agriculture', 'Durame', 'Natural', 65, 0, 0, 'Livestock and animal production', '2026-02-07 18:18:59');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `disability_status` varchar(50) DEFAULT 'None',
  `campus` varchar(50) DEFAULT 'Main',
  `stream` enum('Natural','Social') NOT NULL,
  `gpa` decimal(3,2) DEFAULT NULL,
  `entrance_score` int(11) DEFAULT NULL,
  `coc_score` int(11) DEFAULT NULL,
  `total_score` decimal(5,2) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `admission_year` year(4) DEFAULT 2024,
  `password_hash` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `full_name`, `gender`, `disability_status`, `campus`, `stream`, `gpa`, `entrance_score`, `coc_score`, `total_score`, `email`, `phone`, `date_of_birth`, `admission_year`, `password_hash`, `created_at`) VALUES
('WCU240001', 'Abebe Kebede', 'Male', 'None', 'Main', 'Natural', 3.80, 580, 28, 94.83, 'abebe.kebede@student.wachemo.edu.et', '+251911112233', NULL, '2024', '$2y$10$oV007ds1a8Ifq9veJtnsGe/DUZ3MvJ7lfJH4s.CwW5TwsDe1OsYGu', '2026-02-07 18:18:59'),
('WCU240002', 'Alemnesh Mekonnen', 'Female', 'None', 'Main', 'Natural', 3.90, 590, 29, NULL, 'alemnesh.mekonnen@student.wachemo.edu.et', '+251922223344', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240003', 'Tewodros Getachew', 'Male', 'None', 'Main', 'Natural', 3.50, 540, 26, NULL, 'tewodros.getachew@student.wachemo.edu.et', '+251933334455', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240004', 'Hirut Wolde', 'Female', 'Visual', 'Main', 'Natural', 3.70, 560, 27, NULL, 'hirut.wolde@student.wachemo.edu.et', '+251944445566', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240005', 'Dawit Assefa', 'Male', 'None', 'Main', 'Natural', 3.60, 550, 25, NULL, 'dawit.assefa@student.wachemo.edu.et', '+251955556677', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240006', 'Mekdes Tesfaye', 'Female', 'None', 'Main', 'Social', 3.40, 530, NULL, NULL, 'mekdes.tesfaye@student.wachemo.edu.et', '+251966667788', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240007', 'Solomon Tadesse', 'Male', 'Physical', 'Main', 'Social', 3.20, 510, NULL, NULL, 'solomon.tadesse@student.wachemo.edu.et', '+251977778899', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240008', 'Yordanos Bekele', 'Female', 'None', 'Main', 'Social', 3.90, 595, NULL, NULL, 'yordanos.bekele@student.wachemo.edu.et', '+251988889900', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240009', 'Getnet Abebe', 'Male', 'None', 'Main', 'Social', 3.30, 520, NULL, NULL, 'getnet.abebe@student.wachemo.edu.et', '+251999990011', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240010', 'Sara Mohammed', 'Female', 'None', 'Main', 'Social', 3.80, 570, NULL, NULL, 'sara.mohammed@student.wachemo.edu.et', '+251910101112', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240011', 'Kebede Hailu', 'Male', 'None', 'Durame', 'Natural', 3.60, 545, 26, NULL, 'kebede.hailu@student.wachemo.edu.et', '+251921212223', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240012', 'Muluwork Samuel', 'Female', 'None', 'Durame', 'Natural', 3.70, 555, 27, NULL, 'muluwork.samuel@student.wachemo.edu.et', '+251932323334', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240013', 'Assefa Lemma', 'Male', 'Hearing', 'Durame', 'Natural', 3.50, 535, 25, NULL, 'assefa.lemma@student.wachemo.edu.et', '+251943434445', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240014', 'Genet Tadesse', 'Female', 'None', 'Durame', 'Natural', 3.90, 585, 29, NULL, 'genet.tadesse@student.wachemo.edu.et', '+251954545556', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240015', 'Teshome Birhanu', 'Male', 'None', 'Durame', 'Natural', 3.40, 525, 24, NULL, 'teshome.birhanu@student.wachemo.edu.et', '+251965656667', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240016', 'Meklit Getahun', 'Female', 'None', 'Durame', 'Social', 3.80, 575, NULL, NULL, 'meklit.getahun@student.wachemo.edu.et', '+251976767778', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240017', 'Bereket Yohannes', 'Male', 'None', 'Durame', 'Social', 3.30, 515, NULL, NULL, 'bereket.yohannes@student.wachemo.edu.et', '+251987878889', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240018', 'Hana Solomon', 'Female', 'Visual', 'Durame', 'Social', 3.70, 565, NULL, NULL, 'hana.solomon@student.wachemo.edu.et', '+251998989990', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240019', 'Yohannes Assefa', 'Male', 'None', 'Durame', 'Social', 3.60, 540, NULL, NULL, 'yohannes.assefa@student.wachemo.edu.et', '+251909090901', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240020', 'Marta Girma', 'Female', 'None', 'Durame', 'Social', 3.50, 530, NULL, NULL, 'marta.girma@student.wachemo.edu.et', '+251920202112', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240021', 'Elias Alemayehu', 'Male', 'None', 'Main', 'Natural', 3.90, 590, 29, NULL, 'elias.alemayehu@student.wachemo.edu.et', '+251931313224', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240022', 'Rahel Mekonnen', 'Female', 'None', 'Main', 'Natural', 3.60, 550, 26, NULL, 'rahel.mekonnen@student.wachemo.edu.et', '+251942424335', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240023', 'Zelalem Getnet', 'Male', 'Physical', 'Main', 'Natural', 3.40, 520, 24, NULL, 'zelalem.getnet@student.wachemo.edu.et', '+251953535446', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240024', 'Birhanu Lemma', 'Male', 'None', 'Main', 'Natural', 3.70, 560, 27, NULL, 'birhanu.lemma@student.wachemo.edu.et', '+251964646557', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240025', 'Aster Teshome', 'Female', 'None', 'Main', 'Natural', 3.90, 590, 29, NULL, 'aster.teshome@student.wachemo.edu.et', '+251975757668', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240026', 'Girma Alemu', 'Male', 'Physical', 'Durame', 'Social', 3.50, 540, NULL, NULL, 'girma.alemu@student.wachemo.edu.et', '+251986868779', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240027', 'Eleni Tadesse', 'Female', 'None', 'Durame', 'Social', 3.80, 570, NULL, NULL, 'eleni.tadesse@student.wachemo.edu.et', '+251997979880', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240028', 'Hailemariam Getachew', 'Male', 'None', 'Main', 'Social', 3.60, 550, NULL, NULL, 'hailemariam.getachew@student.wachemo.edu.et', '+251908080991', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240029', 'Mihret Yohannes', 'Female', 'None', 'Main', 'Social', 3.40, 530, NULL, NULL, 'mihret.yohannes@student.wachemo.edu.et', '+251919191002', NULL, '2024', NULL, '2026-02-07 18:18:59'),
('WCU240030', 'Kassahun Bekele', 'Male', 'None', 'Durame', 'Social', 3.30, 520, NULL, NULL, 'kassahun.bekele@student.wachemo.edu.et', '+251920202113', NULL, '2024', NULL, '2026-02-07 18:18:59');

-- --------------------------------------------------------

--
-- Table structure for table `student_college_preferences`
--

CREATE TABLE `student_college_preferences` (
  `pref_id` int(11) NOT NULL,
  `student_id` varchar(20) DEFAULT NULL,
  `college` varchar(100) DEFAULT NULL,
  `campus` varchar(50) DEFAULT NULL,
  `preference_order` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_preferences`
--

CREATE TABLE `student_preferences` (
  `preference_id` int(11) NOT NULL,
  `student_id` varchar(20) DEFAULT NULL,
  `dept_id` int(11) DEFAULT NULL,
  `preference_order` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `allocation_results`
--
ALTER TABLE `allocation_results`
  ADD PRIMARY KEY (`allocation_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `dept_id` (`dept_id`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`log_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`dept_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`);

--
-- Indexes for table `student_college_preferences`
--
ALTER TABLE `student_college_preferences`
  ADD PRIMARY KEY (`pref_id`),
  ADD UNIQUE KEY `unique_student_preference` (`student_id`,`preference_order`);

--
-- Indexes for table `student_preferences`
--
ALTER TABLE `student_preferences`
  ADD PRIMARY KEY (`preference_id`),
  ADD UNIQUE KEY `unique_student_preference` (`student_id`,`preference_order`),
  ADD KEY `dept_id` (`dept_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `allocation_results`
--
ALTER TABLE `allocation_results`
  MODIFY `allocation_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `dept_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `student_college_preferences`
--
ALTER TABLE `student_college_preferences`
  MODIFY `pref_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_preferences`
--
ALTER TABLE `student_preferences`
  MODIFY `preference_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `allocation_results`
--
ALTER TABLE `allocation_results`
  ADD CONSTRAINT `allocation_results_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `allocation_results_ibfk_2` FOREIGN KEY (`dept_id`) REFERENCES `departments` (`dept_id`) ON DELETE CASCADE;

--
-- Constraints for table `student_college_preferences`
--
ALTER TABLE `student_college_preferences`
  ADD CONSTRAINT `student_college_preferences_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE;

--
-- Constraints for table `student_preferences`
--
ALTER TABLE `student_preferences`
  ADD CONSTRAINT `student_preferences_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_preferences_ibfk_2` FOREIGN KEY (`dept_id`) REFERENCES `departments` (`dept_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
