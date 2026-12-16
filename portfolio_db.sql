-- =============================================================================
-- Portfolio Database Schema & Seed Data
-- Database: portfolio_db
-- Engine: InnoDB (MariaDB / MySQL, utf8mb4)
-- =============================================================================

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+00:00';

START TRANSACTION;

-- -----------------------------------------------------------------------------
-- 1. Create & Select Database
-- -----------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `portfolio_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `portfolio_db`;

-- -----------------------------------------------------------------------------
-- 2. Table Structures
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `portfolio_cms_content` (
  `section_key` VARCHAR(40) NOT NULL,
  `content_json` LONGTEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP(),
  PRIMARY KEY (`section_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `portfolio_cms_settings` (
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` LONGTEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `personal_info` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `birth_date` DATE NOT NULL,
  `email` VARCHAR(50) NOT NULL,
  `mobile_number` INT(11) NOT NULL,
  `city` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `skills` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `type` VARCHAR(30) NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `certificates` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `url` TEXT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- 3. Seed / Upsert CMS Content
-- -----------------------------------------------------------------------------
INSERT INTO `portfolio_cms_content` (`section_key`, `content_json`, `updated_at`) VALUES
(
  'home',
  '{"greeting":"Hi! This is","headline":"Graziella Marife Saavedra","role":"Aspiring Full-Stack Developer","intro":"I create web applications by combining thoughtful frontend experiences with functional backend systems and databases."}',
  '2026-12-06 07:25:33'
),
(
  'about',
  '{"biography":"I\'m a Computer Science student who enjoys turning ideas into working web applications. I started with frontend development and I\'m now learning how the backend and databases fit behind every screen.\\r\\n\\r\\nI\'m interested in both sides of the stack, and I like building practical software that solves real problems. Right now I\'m focused on growing into a full-stack developer, one project at a time.","profile_image":"public/storage/images/images-0bca54f56d1e2838972987c5.jpg"}',
  '2026-09-28 09:12:47'
),
(
  'experience',
  '[{"year":"2026","title":"ICT / Web Development Intern","organization":"DepEd Zamboanga","tasks":"Developed web-based systems\\r\\nWorked with PHP, Laravel, and MySQL\\r\\nImplemented CRUD functionality\\r\\nWorked with authentication\\r\\nTested and debugged application feature"},{"year":"2025","title":"Web Dev Student","organization":"WMSU","tasks":"s\\r\\ns\\r\\ns"}]',
  '2026-09-28 08:44:58'
),
(
  'skills',
  '[{"category":"Frontend","description":"How the Ai Shit","skills":[{"title":"HTML","description":"fsdfdsfds","image":""},{"title":"CSS","description":"","image":""},{"title":"JavaScript","description":"","image":""},{"title":"TypeScript","description":"","image":""},{"title":"React","description":"","image":""},{"title":"Tailwind CSS","description":"","image":""}]},{"category":"Backend","description":"","skills":[{"title":"PHP","description":"","image":""},{"title":"Laravel","description":"","image":""},{"title":"REST API","description":"","image":""},{"title":"Authentication","description":"","image":""},{"title":"CRUD","description":"","image":""}]},{"category":"Database","description":"","skills":[{"title":"MySQL","description":"","image":""},{"title":"SQL","description":"","image":""},{"title":"Database Design","description":"","image":""}]},{"category":"Tools","description":"","skills":[{"title":"Git","description":"","image":""},{"title":"GitHub","description":"","image":""},{"title":"VS Code","description":"","image":""},{"title":"Postman","description":"","image":""},{"title":"XAMPPs","description":"","image":""}]}]',
  '2026-09-28 10:00:39'
),
(
  'projects',
  '[{"title":"LMS Management System","description":"A web-based learning management system designed to manage users, assessments, learning materials, and student activities.","highlight":"Users, Assessments, Learning materials","technologies":"Laravel, PHP, MySQL, Tailwind","github_url":"https://github.com/jajames-22/lms_deped_zambo","demo_url":"","image":"public/storage/images/projects/projects-7e9f8502673316339265a55c.png"}]',
  '2026-12-16 12:59:21'
),
(
  'education',
  '[{"years":"2024-Present","degree":"Bachelor of Science in Computer Science","institution":"Western Mindanao State University","description":"","focus":""},{"years":"4324","degree":"gsgs","institution":"fds","description":"df","focus":""}]',
  '2026-09-28 08:49:57'
),
(
  'contact',
  '{"message":"Please contact me","email":"graziellamssaavedra06@gmail.com","github":"https://github.com/GraziellaMS21","linkedin":"https://www.linkedin.com/in/graziella-marife-saavedra-32b37a3a7/"}',
  '2026-09-28 08:49:05'
)
ON DUPLICATE KEY UPDATE
  `content_json` = VALUES(`content_json`),
  `updated_at` = VALUES(`updated_at`);

-- -----------------------------------------------------------------------------
-- 4. Seed / Upsert CMS Settings
-- -----------------------------------------------------------------------------
INSERT INTO `portfolio_cms_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
(
  'section_order',
  '["home","about","experience","skills","projects","education","contact"]',
  '2026-09-28 10:03:14'
)
ON DUPLICATE KEY UPDATE
  `setting_value` = VALUES(`setting_value`),
  `updated_at` = VALUES(`updated_at`);

COMMIT;
