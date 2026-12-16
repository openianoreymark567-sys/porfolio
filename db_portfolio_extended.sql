-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2026 at 02:32 AM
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
-- Database: `db_portfolio_extended`
--

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read','replied') NOT NULL DEFAULT 'unread',
  `admin_reply` text DEFAULT NULL,
  `replied_at` timestamp NULL DEFAULT NULL,
  `replied_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_aboutus`
--

CREATE TABLE `tbl_aboutus` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `fullname` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone_num` varchar(20) NOT NULL,
  `address` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `tagline` varchar(255) NOT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `cv_file` varchar(255) DEFAULT NULL,
  `linkedin_url` varchar(500) DEFAULT NULL,
  `github_url` varchar(500) DEFAULT NULL,
  `google_scholar_url` varchar(500) DEFAULT NULL,
  `year_experience` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_aboutus`
--

INSERT INTO `tbl_aboutus` (`id`, `user_id`, `fullname`, `email`, `phone_num`, `address`, `description`, `tagline`, `featured_image`, `cv_file`, `linkedin_url`, `github_url`, `google_scholar_url`, `year_experience`, `created_at`, `updated_at`) VALUES
(1, 1, 'Your name', 'cccc@gmail.com', '', '', '', 'Software Developer, Graphic Designer, Researcher, Data Analyst', 'uploads/images/profile_6b18ae9f0a536.jpg', 'uploads/documents/cv_6a539d4295b2d.pdf', '', '', '', 10, '2026-07-08 15:14:33', '2026-12-09 01:28:37');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_achievements`
--

CREATE TABLE `tbl_achievements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `achievement_date` date DEFAULT NULL,
  `icon_class` varchar(255) DEFAULT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `achievement_type` enum('award','milestone','recognition','other') DEFAULT 'other',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_achievements`
--

INSERT INTO `tbl_achievements` (`id`, `user_id`, `title`, `description`, `achievement_date`, `icon_class`, `featured_image`, `achievement_type`, `created_at`, `updated_at`) VALUES
(1, 1, 'Catchphrase Competition for the 50th year of ASEAN-Japan Friendship and Cooperation (1st runner-up)', '', '2022-12-15', 'fas fa-trophy', NULL, 'award', '2026-07-08 15:14:33', '2026-07-09 21:22:55'),
(2, 1, 'Logo Design Competition for the 50th year of ASEAN-Japan Friendship and Cooperation (2nd runner-up)', '', '2024-06-01', 'fas fa-trophy', NULL, 'award', '2026-07-08 15:14:33', '2026-07-09 21:23:49'),
(3, 1, 'Awarded as the Outstanding On-the-Job Trainee ', '', '2014-04-14', 'fas fa-trophy', NULL, 'recognition', '2026-07-09 21:23:25', '2026-07-12 07:52:23');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_activity_log`
--

CREATE TABLE `tbl_activity_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_activity_log`
--

INSERT INTO `tbl_activity_log` (`id`, `user_id`, `action`, `description`, `ip_address`, `created_at`) VALUES
(1, 1, 'login', 'Admin logged in successfully', NULL, '2026-07-08 15:14:33'),
(2, 1, 'update_profile', 'Profile information updated', NULL, '2026-07-08 15:14:33'),
(3, 1, 'add_project', 'New project added: E-Commerce Platform', NULL, '2026-07-08 15:14:33'),
(8, 1, 'login', 'User logged in successfully', '::1', NULL),
(9, 1, 'login', 'User logged in successfully', '::1', NULL),
(10, 1, 'login', 'User logged in successfully', '::1', NULL),
(11, 1, 'login', 'User logged in successfully', '::1', NULL),
(12, 1, 'logout', 'User logged out', '::1', NULL),
(13, 1, 'login', 'User logged in successfully', '::1', NULL),
(14, 1, 'logout', 'User logged out', '::1', NULL),
(15, 1, 'login', 'User logged in successfully', '::1', NULL),
(16, 1, 'logout', 'User logged out', '::1', NULL),
(17, 1, 'login', 'User logged in successfully', '::1', NULL),
(18, 1, 'logout', 'User logged out', '::1', NULL),
(19, 1, 'login', 'User logged in successfully', '::1', NULL),
(20, 1, 'logout', 'User logged out', '::1', NULL),
(21, 1, 'login', 'User logged in successfully', '::1', NULL),
(22, 1, 'logout', 'User logged out', '::1', NULL),
(23, 1, 'login', 'User logged in successfully', '::1', NULL),
(24, 1, 'login', 'User logged in successfully', '::1', NULL),
(25, 1, 'login', 'User logged in successfully', '::1', NULL),
(26, 1, 'logout', 'User logged out', '::1', NULL),
(27, 1, 'login', 'User logged in successfully', '::1', NULL),
(28, 1, 'logout', 'User logged out', '::1', NULL),
(29, 1, 'login', 'User logged in successfully', '::1', NULL),
(30, 1, 'login', 'User logged in successfully', '::1', NULL),
(31, 1, 'logout', 'User logged out', '::1', NULL),
(32, 1, 'login', 'User logged in successfully', '::1', NULL),
(33, 1, 'logout', 'User logged out', '::1', NULL),
(34, 1, 'login', 'User logged in successfully', '::1', NULL),
(35, 1, 'login', 'User logged in successfully', '::1', NULL),
(36, 1, 'login', 'User logged in successfully', '::1', NULL),
(41, 1, 'login_failed', 'Failed sign-in attempt for \"choopaxcreative@gmail.com\"', '::1', '2026-12-02 04:47:18'),
(42, 1, 'login', 'Signed in from ::1', '::1', '2026-12-02 04:47:26'),
(43, 1, 'logout', 'Signed out', '::1', '2026-12-02 05:02:58'),
(44, 1, 'login', 'Signed in from ::1', '::1', '2026-12-02 05:03:13'),
(45, 1, 'logout', 'Signed out', '::1', '2026-12-02 05:04:17'),
(48, 1, 'login', 'Signed in from ::1', '::1', '2026-12-02 05:05:12'),
(49, 1, 'logout', 'Signed out', '::1', '2026-12-02 05:28:59'),
(50, 1, 'login', 'Signed in from ::1', '::1', '2026-12-02 05:29:33'),
(51, 1, 'logout', 'Signed out', '::1', '2026-12-02 06:48:41'),
(52, 1, 'login', 'Signed in from ::1', '::1', '2026-12-02 06:49:02'),
(53, 1, 'login', 'Signed in from ::1', '::1', '2026-12-07 01:26:31'),
(55, 1, 'login', 'Signed in from ::1', '::1', '2026-12-09 01:27:29'),
(56, 1, 'logout', 'Signed out', '::1', '2026-12-09 01:31:33');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_blog`
--

CREATE TABLE `tbl_blog` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext NOT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT 'general',
  `tags` longtext DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `views_count` int(11) DEFAULT 0,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_blog`
--

INSERT INTO `tbl_blog` (`id`, `user_id`, `title`, `slug`, `excerpt`, `content`, `featured_image`, `category`, `tags`, `is_published`, `views_count`, `published_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'Getting Started with Laravel 11', 'getting-started-with-laravel-11', 'A comprehensive guide to the latest Laravel framework features.', '<h2>Laravel 11 Overview</h2><p>Laravel 11 brings exciting new features...</p>', NULL, 'tutorial', '[\"Laravel\",\"PHP\",\"Web Development\"]', 1, 0, '2026-07-08 15:14:33', '2026-07-08 15:14:33', '2026-07-08 15:14:33'),
(2, 1, 'Building Scalable APIs with Node.js', 'building-scalable-apis-with-nodejs', 'Learn how to build production-ready REST APIs.', '<h2>Introduction</h2><p>API development is crucial...</p>', NULL, 'tutorial', '[\"Node.js\",\"API\",\"JavaScript\"]', 1, 0, '2026-07-08 15:14:33', '2026-07-08 15:14:33', '2026-07-08 15:14:33');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_certifications`
--

CREATE TABLE `tbl_certifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cert_name` varchar(255) NOT NULL,
  `issuer` varchar(255) NOT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `credential_id` varchar(255) DEFAULT NULL,
  `credential_url` varchar(255) DEFAULT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_certifications`
--

INSERT INTO `tbl_certifications` (`id`, `user_id`, `cert_name`, `issuer`, `issue_date`, `expiry_date`, `credential_id`, `credential_url`, `featured_image`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'Visual Graphic Design NCIII', 'TESDA', '2024-01-15', '0000-00-00', NULL, '', NULL, '', '2026-07-08 15:14:33', '2026-07-09 21:14:21'),
(2, 1, 'Computer Systems Servicing NCII', 'TESDA', '2023-08-20', '0000-00-00', NULL, '', NULL, '', '2026-07-08 15:14:33', '2026-07-09 21:13:48'),
(3, 1, 'Computer Hardware Servicing NCII', 'TESDA', '0000-00-00', '0000-00-00', NULL, '', NULL, '', '2026-07-09 21:14:33', '2026-07-09 21:14:33'),
(4, 1, 'IT Passport- Philippine National IT Standards (IP07-0041)', 'PhilNITS', '2016-10-06', '0000-00-00', NULL, 'https://itpec.org/statsandresults/all-passers-information/Philippines/2016A_IP.pdf', NULL, '', '2026-07-09 21:14:48', '2026-07-10 08:47:59'),
(5, 1, 'Adobe Certified Professional in Visual Design Using Adobe Photoshop', 'Certiport', '2024-03-07', '2027-03-07', NULL, 'https://www.credly.com/earner/earned/badge/3d0f243f-d456-4a8b-b8b1-0a938b0f1348', NULL, 'This Adobe Certified Professional certification is an industry-recognized validation of the individual\'s expertise in Adobe Photoshop. It requires an in-depth understanding of the key industry concepts and the program\'s interface to create and publish digital images.', '2026-07-09 21:15:02', '2026-07-10 08:51:28'),
(6, 1, 'Introduction to Data Science ', 'Cisco', '2026-02-02', '0000-00-00', NULL, 'https://www.credly.com/earner/earned/badge/e0bb2fea-7e1b-4e70-a2dd-3c1caf889ea3', NULL, 'Cisco verifies the earner of this badge successfully completed the Introduction to Data Science course. The holder of this student-level credential has a broad understanding in basic concepts of Data Analytics, Data Engineering, Data Science and AI/ML related job functions. They also have insight into opportunities available for pursuing career in various data roles.', '2026-07-09 21:15:29', '2026-07-10 08:54:51'),
(7, 1, 'Data Analytics Essentials ', 'Cisco', '2016-02-17', '0000-00-00', NULL, 'https://www.credly.com/earner/earned/badge/5fec3498-d566-4004-9f5d-ea050f8b5a03', NULL, 'Cisco verifies the earner of this badge successfully completed the Data Analytics Essentials course. The holder of this student-level credential has a broad understanding how the data analytics process creates value from data, can explain characteristics of data, including formats, availability and methods to acquire, can transform data and analyze data using basic statistical and data preparation techniques. The holder has completed hands-on activities using Excel, SQL, Tableau and other tools.', '2026-07-09 21:15:48', '2026-07-10 08:53:15'),
(8, 1, 'Data Science Essentials with Python ', 'Cisco', '2026-03-23', '0000-00-00', NULL, 'https://www.credly.com/earner/earned/badge/03809202-ded0-4896-8fd7-03d783cb699d', NULL, 'Cisco verifies the earner of this badge successfully completed the Data Science Essentials with Python course, demonstrating the ability to use Python and industry‑standard libraries to explore, visualize, and model data. Earner applied analytical thinking and communicated insights through guided projects.\r\n\r\nLearn Python for data analysis with Pandas and Matplotlib, and apply your skills through hands-on, project-based learning.', '2026-07-09 21:16:08', '2026-07-10 08:54:06');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_chatbot_knowledge`
--

CREATE TABLE `tbl_chatbot_knowledge` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `question` varchar(500) NOT NULL,
  `answer` text NOT NULL,
  `category` varchar(100) DEFAULT 'general',
  `keywords` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_chatbot_knowledge`
--

INSERT INTO `tbl_chatbot_knowledge` (`id`, `user_id`, `question`, `answer`, `category`, `keywords`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Who are you?', 'My name is John Doe. I am a passionate Full-Stack Developer with 5+ years of experience building modern web applications.', 'general', 'who,about,name', 1, '2026-07-08 15:14:33', '2026-07-08 15:14:33'),
(2, 1, 'What skills do you have?', 'I specialize in Laravel, Vue.js, React, PHP, JavaScript, TypeScript, MySQL, Docker, and many more technologies.', 'skills', 'skills,technologies,tech,stack', 1, '2026-07-08 15:14:33', '2026-07-08 15:14:33'),
(3, 1, 'What services do you offer?', 'I offer Web Development, Mobile App Development, UI/UX Design, API Development, Database Design, and DevOps services.', 'services', 'services,offer,provide', 1, '2026-07-08 15:14:33', '2026-07-08 15:14:33'),
(4, 1, 'How can I contact you?', 'You can reach me via the contact form on this website, or email me directly at john@example.com.', 'contact', 'contact,email,reach,phone', 1, '2026-07-08 15:14:33', '2026-07-08 15:14:33'),
(5, NULL, 'Tell me about your projects', 'I have worked on several projects including full-stack web applications, mobile apps, and more. You can check the projects section above to see my portfolio with detailed information about each project.', 'projects', 'project,portfolio,work,app,application', 1, NULL, NULL),
(6, NULL, 'What is your experience?', 'I have over 5 years of experience as a Full-Stack Developer, working with companies like Tech Innovations Inc and Digital Solutions Agency. My experience includes developing web applications, leading teams, and implementing CI/CD pipelines.', 'experience', 'experience,work,job,career,years', 1, NULL, NULL),
(7, NULL, 'Tell me about your education', 'I hold a Bachelor of Science in Computer Science from the University of Technology, where I graduated Magna Cum Laude with a 3.8 GPA.', 'education', 'education,school,university,degree,study', 1, NULL, NULL),
(8, NULL, 'Do you have any certifications?', 'Yes, I have several certifications including AWS Certified Solutions Architect, Google Cloud Professional Developer, and Meta Front-End Developer Certificate.', 'certifications', 'certification,certificate,aws,google,meta', 1, NULL, NULL),
(9, NULL, 'What achievements do you have?', 'I have won the Best Developer Award 2023, contributed to 50+ open source projects, and published several technical articles.', 'achievements', 'achievement,award,win,publication', 1, NULL, NULL),
(10, NULL, 'Can I see testimonials?', 'Yes! Client testimonials are available in the testimonials section. Clients have praised my work for its quality and professionalism.', 'testimonials', 'testimonial,review,feedback,client', 1, NULL, NULL),
(11, NULL, 'How much do you charge?', 'Pricing depends on the project scope and requirements. Please use the contact form to discuss your project needs and I will provide a custom quote.', 'pricing', 'price,pricing,cost,charge,rate,fee', 1, NULL, NULL),
(12, NULL, 'Are you available for hire?', 'Yes, I am currently available for freelance projects and full-time opportunities. Feel free to reach out through the contact form or email.', 'availability', 'hire,available,freelance,job,opportunity', 1, NULL, NULL),
(13, NULL, 'What is your tech stack?', 'My tech stack includes PHP, Laravel, Vue.js, React, JavaScript, TypeScript, MySQL, Docker, and various other modern web technologies.', 'skills', 'stack,tech,technologies,php,laravel,vue,react', 1, NULL, NULL),
(14, NULL, 'Tell me about yourself', 'My name is John Doe. I am a passionate Full-Stack Developer specializing in modern web applications.', 'about', 'about,myself,introduce,who,name', 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_contactus`
--

CREATE TABLE `tbl_contactus` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_education`
--

CREATE TABLE `tbl_education` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `institution` varchar(255) NOT NULL,
  `degree` varchar(255) NOT NULL,
  `department` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `str_year` varchar(4) DEFAULT NULL,
  `end_year` varchar(4) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_education`
--

INSERT INTO `tbl_education` (`id`, `user_id`, `institution`, `degree`, `department`, `description`, `str_year`, `end_year`, `created_at`, `updated_at`) VALUES
(1, 1, 'State University of Northern Negros (formerly NONESCOST)', 'Master in Information Technology (MIT)', 'Graduate School', 'Focused on advanced advance database, software engineering, machine learning, and distributed systems.', '2016', '2018', '2026-07-08 15:14:33', '2026-07-09 21:07:45'),
(2, 1, 'State University of Northern Negros (formerly NONESCOST)', 'Bachelor of Science in Information Technology (BSIT)', 'College of Information and Communications Technology and Enginerring', 'Core studies in graphic designing, programming, platform technologies, algorithms, data structures, database systems, and web technologies.', '2010', '2014', '2026-07-08 15:14:33', '2026-07-09 21:06:02'),
(4, 1, 'State University of Northern Negros', 'Doctor in Information Technology (DIT)', 'Graduate School', 'Focused on Machine Learning, Artificial Intelligence, Internet of Things, Research publication, Cyber Security, Advance Data Management, Blockchain and IT Auditing', '2022', '2025', '2026-07-09 07:49:18', '2026-07-09 21:10:03');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_experience`
--

CREATE TABLE `tbl_experience` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `company` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `technologies` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`technologies`)),
  `location` varchar(255) DEFAULT NULL,
  `str_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_experience`
--

INSERT INTO `tbl_experience` (`id`, `user_id`, `title`, `company`, `description`, `technologies`, `location`, `str_date`, `end_date`, `is_current`, `created_at`, `updated_at`) VALUES
(1, 1, 'Technical Expert/ Layout and Graphic Artist', 'International Research Journal of Science, Technology, Education, and Management', '•	Created visually appealing and user-friendly designs that enhanced the overall user experience.\r\n•	Designed website layouts that were aesthetically pleasing, well-organized, and intuitive for users to navigate.\r\n•	Created various graphic elements such as banners, icons, buttons, and illustrations that complemented the website’s design and reinforced its branding.\r\n•	Maintained visual consistency across all web pages and elements.\r\n•	Kept up with the latest design trends, technologies, and best practices in web design.\r\n', '[\"Photoshop\",\"Illustrator\",\"\"]', 'Sagay City, Negros Occidental, Philippines', '2023-06-01', '0000-00-00', 0, '2026-07-08 15:14:33', '2026-07-09 21:29:44'),
(2, 1, 'ICT Staff Technical Support', 'Northern Negros State College of Science and Technology', '•	Performed software and hardware installations.\r\n•	Configured basic networking (LAN/WLAN).\r\n•	Installed servers using Windows and Ubuntu operating systems.\r\n•	Installed and set up CCTV systems.\r\n•	Troubleshot, assembled, and disassembled computer hardware.\r\n', '[\"CCTV\",\"Ubuntu\",\"Networking\"]', 'Old Sagay, Sagay City', '2015-01-01', '2016-06-01', 0, '2026-07-08 15:14:33', '2026-07-09 21:27:51'),
(3, 1, 'Technical Expert/ Layout and Graphic Artist', 'Polaris Global Journal of Scholarly Research and Trends (PGJSRT)', '•	Created visually appealing and user-friendly designs that enhanced the overall user experience.\r\n•	Designed website layouts that were aesthetically pleasing, well-organized, and intuitive for users to navigate.\r\n•	Created various graphic elements such as banners, icons, buttons, and illustrations that complemented the website’s design and reinforced its branding.\r\n•	Maintained visual consistency across all web pages and elements.\r\n•	Kept up with the latest design trends, technologies, and best practices in web design.\r\n', '[\"Photoshop\",\"Illustrator\"]', 'Sagay City, Negros Occidental, Philippines', '0000-00-00', '0000-00-00', 0, '2026-07-09 21:30:17', '2026-07-09 21:32:37'),
(4, 1, 'Program Chair ', 'Bachelor of Science in Entertainment and Multimedia Computing State University of Northern Negros', '•	Developed and improved the departmental curriculum and supervised departmental programs, reviews, accreditation, evaluations, and other assessments.\r\n•	Evaluated the performance of the faculty in the department and developed procedures for assessing faculty accomplishments.\r\n•	Promoted the professional development and growth of the faculty and staff in the department.\r\n•	Developed procedures for resolving complaints about faculty, students, courses, and/or programs.\r\n•	Prepared monthly reports on departmental activities and accomplishments.\r\n', '[\"Curriculum\"]', 'Old Sagay, Sagay City', '0000-00-00', '0000-00-00', 0, '2026-07-09 21:30:50', '2026-07-09 21:30:50'),
(5, 1, 'Tech Certifications and Innovations Coordinator', 'College of Information and Communications Technology and Engineering', '•	Ensured CICTE students’ participation in certification exams (DICT Diagnostic Exam and TOPCIT Exam).\r\n•	Coordinated with external certification bodies and agencies.\r\n•	Conducted review sessions and pre-tests to prepare students for upcoming certification exams.\r\n', '[\"TOPCIT\"]', 'Sagay City, Negros Occidental, Philippines', '0000-00-00', '0000-00-00', 0, '2026-07-09 21:31:27', '2026-07-09 21:31:27'),
(6, 1, 'Assistant Professor 2', 'State University of Northern Negros', '•	Taught Business Intelligence (BI), Application Development and Emerging Technologies, Introduction to Entertainment and Multimedia Computing, Capstone 1 & 2, Advanced 3D Animation (Scripting–Python), Advanced 2D (Scripting–ActionScript), Image and Video Processing, and Computer Programming 1 & 2.\r\n•	Research interests included computer graphics, software development, machine learning, and the Internet of Things (IoT).\r\n', '[\"Teaching\",\"Curriculum\"]', 'Sagay City, Negros Occidental, Philippines', '0000-00-00', '0000-00-00', 0, '2026-07-09 21:32:08', '2026-07-09 21:32:08');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_gallery`
--

CREATE TABLE `tbl_gallery` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` enum('image','video','document') NOT NULL DEFAULT 'image',
  `file_size` int(11) DEFAULT NULL,
  `category` varchar(100) DEFAULT 'general',
  `tags` text DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_gallery`
--

INSERT INTO `tbl_gallery` (`id`, `user_id`, `title`, `description`, `file_path`, `file_type`, `file_size`, `category`, `tags`, `sort_order`, `is_featured`, `created_at`, `updated_at`) VALUES
(5, 1, 'logo1', '', '/uploads/gallery/gallery_6a509ded58261.png', 'image', NULL, 'collection', '[\"LOGO\"]', 5, 1, '2026-07-10 01:23:25', '2026-07-12 10:28:33'),
(7, 1, 'logo4 ', '', '/uploads/gallery/gallery_6a509e0b3e838.png', 'image', NULL, 'collection', '[\"LOGO\"]', 3, 1, '2026-07-10 01:23:55', '2026-07-12 10:27:33'),
(10, 1, 'Data Science Essentials with Python', '', '/uploads/gallery/gallery_6a50f4d4247d4.png', 'image', NULL, 'training', '[\"SHORT COURSE\"]', 2, 1, '2026-07-10 07:03:07', '2026-07-12 10:26:42'),
(13, 1, 'Online Training Course on Georeferencing and Mapping with Quantum Geographical Information System (QGIS)', '', '/uploads/gallery/gallery_6a50f6e611a96.png', 'image', NULL, 'training', '[\"TRAINING\"]', 1, 1, '2026-07-10 07:40:06', '2026-07-12 10:25:17'),
(14, 1, 'jersey1', '', '/uploads/gallery/gallery_6a5102dec505d.png', 'image', NULL, 'collection', '[\"JERSEY\"]', 1, 1, '2026-07-10 08:34:06', '2026-07-12 10:24:26'),
(15, 1, 'jersey2', '', '/uploads/gallery/gallery_6a5102f0613e4.png', 'image', NULL, 'collection', '[\"JERSEY\"]', 2, 1, '2026-07-10 08:34:24', '2026-07-12 10:24:40');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_projects`
--

CREATE TABLE `tbl_projects` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `project_url` varchar(255) DEFAULT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `gallery_images` longtext DEFAULT NULL,
  `tags` longtext DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `completion_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_projects`
--

INSERT INTO `tbl_projects` (`id`, `user_id`, `title`, `slug`, `description`, `project_url`, `featured_image`, `gallery_images`, `tags`, `is_published`, `completion_date`, `created_at`, `updated_at`) VALUES
(30, NULL, 'Fitnify: Mobile application', 'fitnify-mobile-application', '', 'https://scholar.google.com/citations?user=_9cmfjsAAAAJ&hl=en', 'uploads/projects/project_6a50c34d6a8d8.png', '[\"uploads\\/projects\\/temp_6a50b481b4a52.png\",\"uploads\\/projects\\/temp_6a50b483af226.png\",\"uploads\\/projects\\/temp_6a50b485d7f0c.png\",\"uploads\\/projects\\/temp_6a50b489d688b.png\",\"uploads\\/projects\\/temp_6a50b48de0706.png\",\"uploads\\/projects\\/temp_6a50b49039a03.png\"]', 'Mobile', 1, '2026-04-10', '2026-07-10 03:00:02', '2026-07-10 04:02:53'),
(31, NULL, 'Escalante City SWDO Data Archiving Information System ', 'escalante-city-swdo-data-archiving-information-system', '', '', 'uploads/projects/project_6a50b539c7961.png', '[\"uploads\\/projects\\/temp_6a50b5348a087.png\",\"uploads\\/projects\\/temp_6a50b536975b1.png\",\"uploads\\/projects\\/temp_6a50b53879cd7.png\"]', 'PHP, MySQL', 1, '2025-11-11', '2026-07-10 03:02:49', '2026-07-10 03:02:49'),
(32, NULL, 'Personal Portfolio Mangement System', 'personal-portfolio-mangement-system', '', '', 'uploads/projects/project_6a53c36d438d1.png', '[\"uploads\\/projects\\/temp_6a53c35ecf9ff.png\",\"uploads\\/projects\\/temp_6a53c36192eeb.png\",\"uploads\\/projects\\/temp_6a53c364bade5.png\",\"uploads\\/projects\\/temp_6a53c3674352a.png\",\"uploads\\/projects\\/temp_6a53c36b209bb.png\"]', 'PHP', 1, '0000-00-00', '2026-07-12 10:40:13', '2026-07-12 10:40:13');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_resources`
--

CREATE TABLE `tbl_resources` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(50) DEFAULT 'document',
  `file_size` int(11) DEFAULT NULL,
  `download_count` int(11) DEFAULT 0,
  `is_public` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_services`
--

CREATE TABLE `tbl_services` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `service_name` varchar(255) NOT NULL,
  `icon_class` varchar(255) DEFAULT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `gallery_images` longtext DEFAULT NULL,
  `description` text NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_services`
--

INSERT INTO `tbl_services` (`id`, `user_id`, `service_name`, `icon_class`, `featured_image`, `gallery_images`, `description`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Web Development', 'fas fa-code', NULL, NULL, 'Building responsive and modern web applications using the latest technologies.', 6, '2026-07-08 15:14:33', '2026-07-10 03:08:58'),
(2, 1, 'Mobile App Development', 'fas fa-mobile-alt', NULL, NULL, 'Creating cross-platform mobile applications with React Native and Flutter.', 7, '2026-07-08 15:14:33', '2026-07-10 03:09:03'),
(3, 1, 'UI/UX Design', 'fas fa-laptop-code', NULL, NULL, 'Designing intuitive and beautiful user interfaces with focus on user experience.', 5, '2026-07-08 15:14:33', '2026-07-10 03:10:50'),
(4, 1, 'API Development', 'fas fa-server', NULL, NULL, 'Developing robust RESTful APIs and GraphQL endpoints.', 8, '2026-07-08 15:14:33', '2026-07-10 03:09:09'),
(5, 1, 'Graphic Design', 'fas fa-pen-nib', NULL, NULL, 'Creating visually compelling designs including logos, posters, brochures, social media graphics, branding materials, and promotional campaigns that effectively communicate your message and strengthen your brand identity.', 1, '2026-07-10 03:07:10', '2026-07-10 03:10:21'),
(6, 1, 'Research Consultation', 'fas fa-search', NULL, NULL, 'Providing expert guidance in developing publishable research on software engineering, artificial intelligence, machine learning, data analytics, algorithms, IoT, multimedia computing, and emerging information technologies.', 2, '2026-07-10 03:07:43', '2026-07-10 03:11:05'),
(7, 1, 'IT Support', 'fas fa-cog', NULL, NULL, 'Providing reliable technical support, system troubleshooting, hardware and software maintenance, network configuration, and technology consulting to ensure smooth and secure business operations.', 3, '2026-07-10 03:08:07', '2026-07-10 03:08:07'),
(8, 1, 'Portfolio & Information Systems', 'fas fa-code', NULL, NULL, 'Creating customized management information systems, portfolio websites, dashboards, and enterprise applications with modern technologies, automation, and AI-powered features.', 4, '2026-07-10 03:08:38', '2026-07-10 03:08:38');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_settings`
--

CREATE TABLE `tbl_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_settings`
--

INSERT INTO `tbl_settings` (`id`, `user_id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(1, NULL, 'theme', 'dark', NULL, '2026-07-10 02:11:51'),
(2, NULL, 'primary_color', '#6366f1', NULL, '2026-07-10 02:11:51'),
(3, NULL, 'bg_color', '#0f172a', NULL, '2026-07-10 02:11:51'),
(4, NULL, 'text_color', '#f1f5f9', NULL, '2026-07-10 02:11:51'),
(5, NULL, 'font_family', 'Inter', NULL, '2026-07-10 02:11:51'),
(6, NULL, 'border_radius', '0.75rem', NULL, '2026-07-10 02:11:51'),
(7, NULL, 'accent_color', '#8b5cf6', NULL, '2026-07-10 02:11:51'),
(8, NULL, 'sidebar_bg', '#1e293b', '2026-07-10 01:49:08', '2026-07-10 02:11:51'),
(9, NULL, 'card_bg', '#1e293b', '2026-07-10 01:49:08', '2026-07-10 02:11:51'),
(10, NULL, 'nav_bg', '#ff0000', '2026-07-10 01:49:08', '2026-07-10 02:11:51');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_skills`
--

CREATE TABLE `tbl_skills` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `skills_name` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `proficiency` enum('beginner','intermediate','advanced','expert') NOT NULL DEFAULT 'beginner',
  `icon_path` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT 'general',
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_skills`
--

INSERT INTO `tbl_skills` (`id`, `user_id`, `skills_name`, `description`, `proficiency`, `icon_path`, `category`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Laravel', 'PHP Framework for building robust web applications', 'beginner', NULL, 'backend', 0, '2026-07-08 15:14:33', '2026-07-09 21:35:26'),
(2, 1, 'Vue.js', 'Progressive JavaScript framework for building UIs', 'beginner', NULL, 'frontend', 0, '2026-07-08 15:14:33', '2026-07-09 21:35:20'),
(3, 1, 'React', 'JavaScript library for building user interfaces', 'beginner', NULL, 'frontend', 0, '2026-07-08 15:14:33', '2026-07-09 21:34:43'),
(4, 1, 'PHP', 'Server-side scripting language', 'expert', NULL, 'backend', 0, '2026-07-08 15:14:33', '2026-07-08 15:14:33'),
(5, 1, 'JavaScript', 'Dynamic programming language for web development', 'advanced', NULL, 'frontend', 0, '2026-07-08 15:14:33', '2026-07-09 21:35:12'),
(7, 1, 'MySQL', 'Relational database management system', 'advanced', NULL, 'database', 0, '2026-07-08 15:14:33', '2026-07-08 15:14:33'),
(9, 1, 'Git', 'Version control system', 'advanced', NULL, 'tools', 0, '2026-07-08 15:14:33', '2026-12-02 05:32:46'),
(10, 1, 'TailwindCSS', 'Utility-first CSS framework', 'intermediate', NULL, 'frontend', 0, '2026-07-08 15:14:33', '2026-07-09 21:34:53'),
(12, 1, 'Python', 'General-purpose programming language', 'intermediate', NULL, 'backend', 0, '2026-07-08 15:14:33', '2026-07-08 15:14:33'),
(13, 1, 'Adobe Photoshop', 'Graphic Designing', 'expert', NULL, 'general', 0, '2026-07-09 21:36:08', '2026-07-09 21:36:32'),
(15, 1, 'Illustrator', 'Illustrator', 'intermediate', NULL, 'general', 0, '2026-07-12 07:48:18', '2026-07-12 07:48:18'),
(16, 1, 'Adobe Premier', 'Video Editing', 'intermediate', NULL, 'general', 0, '2026-07-12 07:48:44', '2026-07-12 07:48:44'),
(17, 1, 'Data Analyst', 'Data Analysis (SQL,Python, R, Power BI)', 'advanced', NULL, 'general', 0, '2026-07-12 07:49:35', '2026-07-12 07:49:35'),
(18, 1, 'Full-Stack Development', 'Full-stack system', 'advanced', NULL, 'general', 0, '2026-07-12 07:50:27', '2026-07-12 07:50:27'),
(19, 1, 'Blender', 'dfdfdfdf', 'expert', NULL, 'general', 0, '2026-12-02 05:32:07', '2026-12-02 05:32:07'),
(20, 1, 'Blender 1', 'bvbdfsbfjdsbf', 'advanced', NULL, 'general', 0, '2026-12-02 06:52:25', '2026-12-02 06:52:25'),
(21, 1, 'Godot', 'erterer', 'advanced', NULL, 'general', 0, '2026-12-07 01:27:07', '2026-12-07 01:27:07');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_testimonials`
--

CREATE TABLE `tbl_testimonials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `client_name` varchar(255) NOT NULL,
  `client_title` varchar(255) DEFAULT NULL,
  `client_company` varchar(255) DEFAULT NULL,
  `client_avatar` varchar(255) DEFAULT NULL,
  `rating` tinyint(1) DEFAULT 5,
  `testimonial_text` text NOT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tbl_testimonials`
--

INSERT INTO `tbl_testimonials` (`id`, `user_id`, `client_name`, `client_title`, `client_company`, `client_avatar`, `rating`, `testimonial_text`, `is_featured`, `created_at`, `updated_at`) VALUES
(4, 1, 'Rolando ', 'Graphic Design', 'TOPCIT', NULL, 5, 'Great!', 0, '2026-12-02 04:49:18', '2026-12-02 04:54:27'),
(5, 1, 'John Doe', 'MOdel', 'ACme', NULL, 4, 'Nice!', 1, '2026-12-02 04:55:04', '2026-12-02 04:55:04');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `username` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'user',
  `portfolio_title` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `social_links` longtext DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `subscription_required` tinyint(1) NOT NULL DEFAULT 1,
  `subscription_expires_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `email`, `role`, `portfolio_title`, `bio`, `avatar`, `website`, `social_links`, `is_active`, `subscription_required`, `subscription_expires_at`, `last_login_at`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Administrator', 'testing', 'testing@gmail.com', 'admin', NULL, NULL, NULL, NULL, NULL, 1, 1, NULL, '2026-12-09 01:27:29', NULL, '$2y$10$9isJSNLPRmfYUJ3NTWxGV.DNuK3r6HkeZk.nY3bRWwIzz78X78xrO', NULL, '2026-07-08 15:14:33', '2026-12-09 01:31:26');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `messages_user_id_status_index` (`user_id`,`status`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `tbl_aboutus`
--
ALTER TABLE `tbl_aboutus`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_aboutus_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_achievements`
--
ALTER TABLE `tbl_achievements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_achievements_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_activity_log`
--
ALTER TABLE `tbl_activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_activity_log_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_blog`
--
ALTER TABLE `tbl_blog`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tbl_blog_slug_unique` (`slug`),
  ADD KEY `tbl_blog_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_certifications`
--
ALTER TABLE `tbl_certifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_certifications_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_chatbot_knowledge`
--
ALTER TABLE `tbl_chatbot_knowledge`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_chatbot_knowledge_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_contactus`
--
ALTER TABLE `tbl_contactus`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_contactus_is_read_index` (`is_read`);

--
-- Indexes for table `tbl_education`
--
ALTER TABLE `tbl_education`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_education_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_experience`
--
ALTER TABLE `tbl_experience`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_experience_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_gallery`
--
ALTER TABLE `tbl_gallery`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_gallery_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_projects`
--
ALTER TABLE `tbl_projects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tbl_projects_slug_unique` (`slug`),
  ADD KEY `tbl_projects_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_resources`
--
ALTER TABLE `tbl_resources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_resources_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_services`
--
ALTER TABLE `tbl_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_services_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_settings`
--
ALTER TABLE `tbl_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key_unique` (`setting_key`);

--
-- Indexes for table `tbl_skills`
--
ALTER TABLE `tbl_skills`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_skills_user_id_foreign` (`user_id`);

--
-- Indexes for table `tbl_testimonials`
--
ALTER TABLE `tbl_testimonials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tbl_testimonials_user_id_foreign` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_username_unique` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbl_aboutus`
--
ALTER TABLE `tbl_aboutus`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `tbl_achievements`
--
ALTER TABLE `tbl_achievements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tbl_activity_log`
--
ALTER TABLE `tbl_activity_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `tbl_blog`
--
ALTER TABLE `tbl_blog`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tbl_certifications`
--
ALTER TABLE `tbl_certifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `tbl_chatbot_knowledge`
--
ALTER TABLE `tbl_chatbot_knowledge`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `tbl_contactus`
--
ALTER TABLE `tbl_contactus`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `tbl_education`
--
ALTER TABLE `tbl_education`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `tbl_experience`
--
ALTER TABLE `tbl_experience`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tbl_gallery`
--
ALTER TABLE `tbl_gallery`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `tbl_projects`
--
ALTER TABLE `tbl_projects`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `tbl_resources`
--
ALTER TABLE `tbl_resources`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbl_services`
--
ALTER TABLE `tbl_services`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `tbl_settings`
--
ALTER TABLE `tbl_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `tbl_skills`
--
ALTER TABLE `tbl_skills`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `tbl_testimonials`
--
ALTER TABLE `tbl_testimonials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_aboutus`
--
ALTER TABLE `tbl_aboutus`
  ADD CONSTRAINT `tbl_aboutus_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_achievements`
--
ALTER TABLE `tbl_achievements`
  ADD CONSTRAINT `tbl_achievements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_activity_log`
--
ALTER TABLE `tbl_activity_log`
  ADD CONSTRAINT `tbl_activity_log_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_blog`
--
ALTER TABLE `tbl_blog`
  ADD CONSTRAINT `tbl_blog_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_certifications`
--
ALTER TABLE `tbl_certifications`
  ADD CONSTRAINT `tbl_certifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_chatbot_knowledge`
--
ALTER TABLE `tbl_chatbot_knowledge`
  ADD CONSTRAINT `tbl_chatbot_knowledge_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_education`
--
ALTER TABLE `tbl_education`
  ADD CONSTRAINT `tbl_education_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_experience`
--
ALTER TABLE `tbl_experience`
  ADD CONSTRAINT `tbl_experience_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_gallery`
--
ALTER TABLE `tbl_gallery`
  ADD CONSTRAINT `tbl_gallery_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_projects`
--
ALTER TABLE `tbl_projects`
  ADD CONSTRAINT `tbl_projects_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_resources`
--
ALTER TABLE `tbl_resources`
  ADD CONSTRAINT `tbl_resources_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_services`
--
ALTER TABLE `tbl_services`
  ADD CONSTRAINT `tbl_services_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_skills`
--
ALTER TABLE `tbl_skills`
  ADD CONSTRAINT `tbl_skills_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_testimonials`
--
ALTER TABLE `tbl_testimonials`
  ADD CONSTRAINT `tbl_testimonials_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
