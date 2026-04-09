
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

/*!40000 DROP DATABASE IF EXISTS `career_coach`*/;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `career_coach` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `career_coach`;
DROP TABLE IF EXISTS `ai_usage_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ai_usage_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `resume_id` int(10) unsigned DEFAULT NULL,
  `tokens_used` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ai_user_month` (`user_id`,`created_at`),
  CONSTRAINT `fk_aiu_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `ai_usage_log` WRITE;
/*!40000 ALTER TABLE `ai_usage_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_usage_log` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `appointments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_user_id` int(10) unsigned NOT NULL,
  `staff_user_id` int(10) unsigned NOT NULL,
  `staff_role` enum('coach','mentor') NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled','no_show') NOT NULL DEFAULT 'pending',
  `meeting_url` varchar(1024) DEFAULT NULL,
  `notes_student` text DEFAULT NULL,
  `notes_staff` text DEFAULT NULL,
  `priority_slot` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_appt_student` (`student_user_id`,`starts_at`),
  KEY `idx_appt_staff` (`staff_user_id`,`starts_at`),
  CONSTRAINT `fk_appt_staff` FOREIGN KEY (`staff_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_appt_student` FOREIGN KEY (`student_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `appointments` WRITE;
/*!40000 ALTER TABLE `appointments` DISABLE KEYS */;
INSERT INTO `appointments` VALUES (1,5,3,'mentor','2026-03-19 00:09:00','2026-03-19 00:54:00','pending',NULL,NULL,NULL,1,'2026-03-29 00:09:40'),(2,8,5,'mentor','2026-03-30 23:46:00','2026-03-31 00:31:00','confirmed',NULL,NULL,NULL,0,'2026-03-29 23:48:12'),(3,8,5,'mentor','2026-03-30 23:46:00','2026-03-31 00:31:00','cancelled',NULL,NULL,NULL,0,'2026-03-29 23:53:20');
/*!40000 ALTER TABLE `appointments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `career_recommendations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `career_recommendations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `summary` text DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `source` varchar(64) DEFAULT 'rules' COMMENT 'rules|ml|manual',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cr_user` (`user_id`),
  CONSTRAINT `fk_cr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `career_recommendations` WRITE;
/*!40000 ALTER TABLE `career_recommendations` DISABLE KEYS */;
INSERT INTO `career_recommendations` VALUES (1,4,'Data Analyst','Based on your skills and interests, data analyst roles are a strong fit.',82.50,'rules','2026-03-28 23:44:48'),(2,4,'Junior Developer','Consider software engineering paths with mentorship focus.',76.00,'rules','2026-03-28 23:44:48'),(11,8,'Explore roles','Add skills and interests on your profile—we will generate tailored paths here.',70.00,'rules','2026-03-29 23:53:44'),(12,12,'Cloud / DevOps engineer','Containers and cloud platforms suit platform teams, SRE, and infrastructure engineering.',84.00,'rules','2026-03-30 00:40:10'),(13,12,'Data Analyst','Tableau and Excel are core for reporting, dashboards, and business partnering.',81.00,'rules','2026-03-30 00:40:10'),(14,12,'Scrum Master / PM','Agile practice maps to delivery roles that facilitate teams and stakeholders.',77.00,'rules','2026-03-30 00:40:10'),(15,5,'Data Analyst','Your Python/SQL toolkit maps well to analytics and reporting roles.',82.00,'rules','2026-03-30 12:02:39'),(16,5,'Frontend Developer','JavaScript pairs with product-minded teams building web apps and design systems.',80.00,'rules','2026-03-30 12:02:39'),(17,5,'Team Lead / Project Coordinator','Strong communication and leadership fit cross-functional coordination and stakeholder updates.',78.00,'rules','2026-03-30 12:02:39'),(18,13,'Frontend Developer','React and TypeScript are in demand for modern web apps and design systems.',82.00,'rules','2026-03-30 12:04:15'),(19,13,'Product designer','Figma fluency supports product design, UX collaboration, and handoff to engineering.',79.00,'rules','2026-03-30 12:04:15'),(20,13,'Scrum Master / PM','Agile practice maps to delivery roles that facilitate teams and stakeholders.',77.00,'rules','2026-03-30 12:04:15'),(21,13,'Marketing Coordinator','Content, campaigns, and measurement across digital and partner channels.',76.00,'rules','2026-03-30 12:04:15');
/*!40000 ALTER TABLE `career_recommendations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `career_resources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `career_resources` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(128) NOT NULL,
  `body` mediumtext DEFAULT NULL,
  `min_plan_code` enum('basic','plus','premium') NOT NULL DEFAULT 'plus',
  `published` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_res_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `career_resources` WRITE;
/*!40000 ALTER TABLE `career_resources` DISABLE KEYS */;
INSERT INTO `career_resources` VALUES (1,'Negotiating your first offer','negotiation-101','Compare total compensation, not only base pay. List your priorities: salary, flexibility, growth, and title. Research market ranges for your role and location so your ask is grounded in data.\n\nPractice your talking points with a friend before you speak with the recruiter. Ask for the full offer in writing, including bonus targets, equity vesting, PTO, and benefits. If you need time, it is reasonable to request a short window to decide.\n\nFrame negotiation as solving a fit problem together. Be specific about what would make you sign today versus what you need to think through.','plus',1),(2,'STAR method for interviews','star-method','Situation: one sentence on context (team, goal, constraint).\nTask: what you were responsible for.\nAction: what you did, tools you used, and how you collaborated.\nResult: measurable outcome, lesson learned, or impact on users or revenue.\n\nPrepare at least five stories that map to the job description. Lead with outcomes, then add detail if the interviewer asks. Keep answers under two minutes unless they probe deeper.','basic',1),(3,'LinkedIn headline and About that get views','linkedin-about-basics','Your headline should state role, niche, and outcome (for example: Data analyst turning messy spreadsheets into decisions). Avoid only your job title.\n\nIn About, open with who you help and how. Add two proof points: projects, metrics, or education. End with a clear call to action: open to roles, coffee chats, or portfolio link.\n\nUpdate once a quarter when skills or goals change. A clear profile reduces back-and-forth in recruiter screens.','basic',1),(4,'Networking when you dislike small talk','networking-practical','Start with curiosity about the other person work: what they are shipping this quarter, what they read, or how they got into the field. People like explaining craft more than generic icebreakers.\n\nOffer something small: an article, intro, or feedback on a slide. Follow up within 48 hours with one concrete reference from your chat.\n\nTrack contacts in a simple list: name, context, next step. Quality beats volume; five real relationships beat fifty shallow connections.','plus',1),(5,'Salary research before you apply','salary-research','Use multiple sources: government labor data, paid salary bands where available, and posted ranges on similar roles. Normalize for location and seniority.\n\nBuild a range with a target in the middle third of the band you believe fits your experience. Be ready to explain how you add value relative to that band.\n\nIf a posting has no range, ask early in the process what the budgeted band is so you do not waste cycles on a mismatch.','basic',1),(6,'Resume ATS checklist','resume-ats-checklist','Use standard section headings: Experience, Education, Skills. Avoid tables, text boxes, and multi-column layouts that parsers break.\n\nMirror keywords from the job description where truthful. One column, 10 to 12 pt font, export PDF unless the site asks for Word.\n\nProofread for dates and titles; mismatches with LinkedIn raise red flags in screening.','basic',1),(7,'Switching careers without starting at zero','career-pivot','Map transferable skills: communication, analysis, stakeholder management, and tools. Reframe past titles toward outcomes, not only tasks.\n\nFill gaps with projects, volunteering, or short courses you can cite with artifacts. Your story should explain why the pivot now and what you already bring.\n\nTarget roles that blend old and new domains (for example: PM in a domain you know) before jumping to a pure new craft.','plus',1),(8,'Executive presence on video calls','remote-executive-presence','Premium teams judge clarity and reliability on video. Lighting facing you, camera at eye level, and a quiet background signal respect for others time.\n\nSpeak in short chunks; pause so others can jump in. Summarize decisions and owners at the end of the meeting.\n\nDress one notch above the team norm when stakes are high: interviews, board reviews, or first client calls.','premium',1),(9,'Weekly job search rhythm','job-search-rhythm','Block time: applications, networking, and skill practice each week. Track companies and roles in one place to avoid duplicate submissions.\n\nBatch similar tasks: customize two cover letters, then send. Review rejections for patterns: maybe titles or levels need adjustment.\n\nCelebrate small wins: recruiter replies, referrals, and interviews count as progress even before an offer.','basic',1);
/*!40000 ALTER TABLE `career_resources` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `consultation_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `consultation_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_user_id` int(10) unsigned NOT NULL,
  `mentor_user_id` int(10) unsigned NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `body` text NOT NULL,
  `sender_role` enum('student','mentor') NOT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cm_thread` (`student_user_id`,`mentor_user_id`,`created_at`),
  KEY `fk_cm_mentor` (`mentor_user_id`),
  CONSTRAINT `fk_cm_mentor` FOREIGN KEY (`mentor_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cm_student` FOREIGN KEY (`student_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `consultation_messages` WRITE;
/*!40000 ALTER TABLE `consultation_messages` DISABLE KEYS */;
INSERT INTO `consultation_messages` VALUES (1,5,3,NULL,'hello','student',NULL,'2026-03-29 00:05:48'),(2,12,5,NULL,'Hello','student',NULL,'2026-03-30 00:20:49'),(3,12,5,NULL,'hello jasmeet','mentor',NULL,'2026-03-30 00:26:18'),(4,12,5,NULL,'gsdg','student',NULL,'2026-03-30 00:40:30'),(5,12,5,NULL,'okkk','mentor',NULL,'2026-03-30 00:40:56'),(6,13,5,NULL,'hello priya, please suggest me courses for 2nd year','student',NULL,'2026-03-30 12:06:51'),(7,13,5,NULL,'hello priya','student',NULL,'2026-03-30 12:07:02'),(8,13,5,NULL,'Yes sure, take advanced web application from proffesor Caesar Jude Clemente. He is best','mentor',NULL,'2026-03-30 12:08:29');
/*!40000 ALTER TABLE `consultation_messages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `extra_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `extra_services` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(32) NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `price_cents` int(10) unsigned NOT NULL,
  `duration_minutes` smallint(5) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_es_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `extra_services` WRITE;
/*!40000 ALTER TABLE `extra_services` DISABLE KEYS */;
INSERT INTO `extra_services` VALUES (1,'resume_review','Resume review session',NULL,4999,45),(2,'mock_interview','Mock interview',NULL,7999,60),(3,'industry_mentor','Industry mentor consultation',NULL,9999,45);
/*!40000 ALTER TABLE `extra_services` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `interests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `interests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_interests_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `interests` WRITE;
/*!40000 ALTER TABLE `interests` DISABLE KEYS */;
INSERT INTO `interests` VALUES (1,'Data science'),(4,'Marketing'),(2,'Product management'),(3,'Software engineering');
/*!40000 ALTER TABLE `interests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_listings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_listings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `external_id` varchar(128) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `company` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `skill_tags` varchar(512) DEFAULT NULL COMMENT 'Comma-separated; align with skills.name',
  `apply_url` varchar(1024) DEFAULT NULL,
  `posted_at` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_job_posted` (`posted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `job_listings` WRITE;
/*!40000 ALTER TABLE `job_listings` DISABLE KEYS */;
INSERT INTO `job_listings` VALUES (1,NULL,'Junior Data Analyst','Acme Analytics','Remote','Analyze metrics and build dashboards. SQL and Python preferred.','Python, SQL, Tableau','https://example.com/apply','2026-03-28','2026-03-28 23:44:48'),(2,NULL,'Associate Software Engineer','Northwind Labs','Seattle, WA','Full-stack development with mentorship program.','JavaScript, TypeScript, React','https://example.com/jobs/1','2026-03-25','2026-03-28 23:44:48'),(3,NULL,'Marketing Coordinator','Bright Co','Portland, OR','Content and campaigns for B2B SaaS.','Communication, Salesforce','https://example.com/jobs/2','2026-03-18','2026-03-28 23:44:48'),(4,NULL,'Product Designer','Pixel Forge','San Francisco, CA','Design systems, prototyping in Figma, and collaboration with PM and engineering.','Figma, Communication','https://example.com/jobs/pd','2026-03-26','2026-03-29 00:31:03'),(5,NULL,'HR Specialist','PeopleFirst Inc','Austin, TX','Employee onboarding, policy questions, and HRIS updates.','Communication, Leadership','https://example.com/jobs/hr','2026-03-25','2026-03-29 00:31:03'),(6,NULL,'Financial Analyst','Meridian Capital','New York, NY','Forecasting, variance analysis, and monthly reporting for leadership.','Excel, SQL','https://example.com/jobs/fa','2026-03-24','2026-03-29 00:31:03'),(7,NULL,'Customer Success Manager','CloudNine SaaS','Denver, CO','Own renewals, health scores, and executive business reviews.','Communication, Salesforce','https://example.com/jobs/csm','2026-03-23','2026-03-29 00:31:03'),(8,NULL,'DevOps Engineer','StackWorks','Remote','CI/CD pipelines, cloud infrastructure, and on-call rotation.','AWS, Kubernetes, Docker','https://example.com/jobs/devops','2026-03-22','2026-03-29 00:31:03'),(9,NULL,'UX Researcher','Insight Labs','Boston, MA','Usability studies, interview synthesis, and journey maps.','Communication, Figma','https://example.com/jobs/uxr','2026-03-21','2026-03-29 00:31:03'),(10,NULL,'Sales Development Representative','Velocity Sales','Miami, FL','Outbound outreach, qualification, and handoff to account executives.','Communication, Salesforce','https://example.com/jobs/sdr','2026-03-20','2026-03-29 00:31:03'),(11,NULL,'Content Strategist','Storyline Media','Los Angeles, CA','Editorial calendar, SEO briefs, and cross-channel messaging.','Communication, JavaScript','https://example.com/jobs/cs','2026-03-19','2026-03-29 00:31:03'),(12,NULL,'QA Automation Engineer','QualityFirst','Atlanta, GA','End-to-end tests, API checks, and release sign-off.','JavaScript, Python','https://example.com/jobs/qa','2026-03-18','2026-03-29 00:31:03'),(13,NULL,'Project Manager','Bridge Partners','Dallas, TX','Waterfall and agile hybrids, RAID logs, and stakeholder updates.','Leadership, Agile','https://example.com/jobs/pm','2026-03-17','2026-03-29 00:31:03'),(14,NULL,'Data Engineer','Pipeline Co','Remote','ETL jobs, warehouse modeling, and data quality monitoring.','Python, SQL, AWS','https://example.com/jobs/de','2026-03-16','2026-03-29 00:31:03'),(15,NULL,'Frontend Developer','WebCraft Studio','Toronto, ON','React, accessibility, and performance for consumer web apps.','React, TypeScript, JavaScript','https://example.com/jobs/fe','2026-03-15','2026-03-29 00:31:03'),(16,NULL,'Operations Associate','OpsGrid','Phoenix, AZ','Vendor coordination, process docs, and KPI tracking.','Excel, Communication','https://example.com/jobs/ops','2026-03-14','2026-03-29 00:31:03'),(17,NULL,'Technical Writer','Docsify','Remote','API docs, developer guides, and release notes.','Communication, JavaScript','https://example.com/jobs/tw','2026-03-13','2026-03-29 00:31:03'),(18,NULL,'Business Intelligence Analyst','Insight BI','Chicago, IL','Semantic models, dashboards, and ad hoc analysis for teams.','SQL, Tableau, Excel','https://example.com/jobs/bi','2026-03-12','2026-03-29 00:31:03'),(19,NULL,'Recruiting Coordinator','Talent Bridge','Seattle, WA','Scheduling, candidate experience, and ATS hygiene.','Communication, Leadership','https://example.com/jobs/rc','2026-03-11','2026-03-29 00:31:03'),(20,NULL,'Junior Accountant','Ledger & Co','Minneapolis, MN','AP/AR support, reconciliations, and month-end close tasks.','Excel','https://example.com/jobs/ja','2026-03-10','2026-03-29 00:31:03'),(21,NULL,'Cybersecurity Analyst','ShieldSec','Washington, DC','SIEM alerts, vulnerability triage, and policy awareness.','AWS, Kubernetes','https://example.com/jobs/sec','2026-03-09','2026-03-29 00:31:03');
/*!40000 ALTER TABLE `job_listings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `type` varchar(64) NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` text DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`read_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,4,'welcome','Welcome to Career Coach','Complete your profile and explore career recommendations.',NULL,'2026-03-28 23:44:49'),(2,5,'welcome','Welcome','Your Basic plan is active. Complete your profile to get better recommendations.',NULL,'2026-03-28 23:45:50'),(3,8,'welcome','Welcome','Your account is active. Complete your profile to get better recommendations.',NULL,'2026-03-29 23:39:08'),(4,12,'welcome','Welcome','Your account is active. Complete your profile to get better recommendations.',NULL,'2026-03-30 00:18:14'),(5,5,'consultation','New message','You received a message from Jasmeet Singh.',NULL,'2026-03-30 00:40:30'),(6,12,'consultation','Mentor replied','You received a reply from Jasmeet Singh.',NULL,'2026-03-30 00:40:56'),(7,13,'welcome','Welcome','Your account is active. Complete your profile to get better recommendations.',NULL,'2026-03-30 12:03:31'),(8,5,'consultation','New message','You received a message from Example John.',NULL,'2026-03-30 12:06:51'),(9,5,'consultation','New message','You received a message from Example John.',NULL,'2026-03-30 12:07:02'),(10,13,'consultation','Mentor replied','You received a reply from Priya Nair.',NULL,'2026-03-30 12:08:29'),(11,8,'appointment','Appointment updated','Your appointment is now: completed. Start: 2026-03-30 23:46:00.',NULL,'2026-03-30 12:08:38'),(12,8,'appointment','Appointment updated','Your appointment is now: cancelled. Start: 2026-03-30 23:46:00.',NULL,'2026-03-30 12:08:42'),(13,8,'appointment','Appointment updated','Your appointment is now: cancelled. Start: 2026-03-30 23:46:00.',NULL,'2026-03-30 12:08:45'),(14,8,'appointment','Appointment updated','Your appointment is now: cancelled. Start: 2026-03-30 23:46:00.',NULL,'2026-03-30 12:08:48');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `progress_milestones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `progress_milestones` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `key_name` varchar(64) NOT NULL,
  `label` varchar(255) NOT NULL,
  `percent` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `completed_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prog_user_key` (`user_id`,`key_name`),
  CONSTRAINT `fk_prog_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `progress_milestones` WRITE;
/*!40000 ALTER TABLE `progress_milestones` DISABLE KEYS */;
INSERT INTO `progress_milestones` VALUES (1,4,'profile','Complete profile',60,NULL,'2026-03-28 23:44:48'),(2,4,'resume','Build résumé',40,NULL,'2026-03-28 23:44:48'),(3,4,'apply','Apply to roles',20,NULL,'2026-03-28 23:44:48'),(4,12,'profile','Complete profile',60,'2026-03-30 00:40:10','2026-03-30 00:40:10'),(5,5,'profile','Complete profile',60,'2026-03-30 12:02:39','2026-03-30 12:02:39'),(6,13,'profile','Complete profile',60,'2026-03-30 12:04:15','2026-03-30 12:04:15'),(7,12,'resume','Build resume',40,'2026-03-31 12:53:58','2026-03-31 12:53:58');
/*!40000 ALTER TABLE `progress_milestones` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `resume_ai_suggestions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `resume_ai_suggestions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `resume_id` int(10) unsigned NOT NULL,
  `section` varchar(64) NOT NULL,
  `suggestion_text` text NOT NULL,
  `applied` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_ras_resume` (`resume_id`),
  CONSTRAINT `fk_ras_resume` FOREIGN KEY (`resume_id`) REFERENCES `resumes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `resume_ai_suggestions` WRITE;
/*!40000 ALTER TABLE `resume_ai_suggestions` DISABLE KEYS */;
INSERT INTO `resume_ai_suggestions` VALUES (2,4,'summary','Suggestion: Strengthen your summary with quantified outcomes (e.g. metrics, scale). Add action verbs at the start of each bullet.',0,'2026-03-29 00:13:55'),(3,4,'summary','Suggestion: Strengthen your summary with quantified outcomes (e.g. metrics, scale). Add action verbs at the start of each bullet.',0,'2026-03-29 00:14:16'),(4,10,'summary','Suggestion: Strengthen your summary with quantified outcomes (e.g. metrics, scale). Add action verbs at the start of each bullet.',0,'2026-03-30 00:01:14'),(5,12,'summary','Suggestion: Strengthen your summary with quantified outcomes (e.g. metrics, scale). Add action verbs at the start of each bullet.',0,'2026-03-31 12:54:40'),(6,12,'summary','Suggestion: Strengthen your summary with quantified outcomes (e.g. metrics, scale). Add action verbs at the start of each bullet.',0,'2026-03-31 12:54:44'),(7,12,'summary','Suggestion: Strengthen your summary with quantified outcomes (e.g. metrics, scale). Add action verbs at the start of each bullet.',0,'2026-03-31 12:54:45'),(8,12,'summary','Suggestion: Strengthen your summary with quantified outcomes (e.g. metrics, scale). Add action verbs at the start of each bullet.',0,'2026-03-31 12:54:50');
/*!40000 ALTER TABLE `resume_ai_suggestions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `resume_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `resume_templates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(64) NOT NULL,
  `name` varchar(120) NOT NULL,
  `preview_image` varchar(512) DEFAULT NULL,
  `min_plan_code` enum('basic','plus','premium') NOT NULL DEFAULT 'basic',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tpl_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `resume_templates` WRITE;
/*!40000 ALTER TABLE `resume_templates` DISABLE KEYS */;
INSERT INTO `resume_templates` VALUES (1,'minimal','Minimal',NULL,'basic',1),(2,'professional','Professional',NULL,'plus',1),(3,'executive','Executive',NULL,'premium',1);
/*!40000 ALTER TABLE `resume_templates` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `resumes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `resumes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `template_id` int(10) unsigned NOT NULL,
  `title` varchar(200) NOT NULL DEFAULT 'My resume',
  `content_json` longtext NOT NULL COMMENT 'Structured sections: experience, education, etc.',
  `pdf_path` varchar(512) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_resumes_user` (`user_id`),
  KEY `fk_res_tpl` (`template_id`),
  CONSTRAINT `fk_res_tpl` FOREIGN KEY (`template_id`) REFERENCES `resume_templates` (`id`),
  CONSTRAINT `fk_res_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `resumes` WRITE;
/*!40000 ALTER TABLE `resumes` DISABLE KEYS */;
INSERT INTO `resumes` VALUES (1,4,1,'Demo résumé','{\"summary\":\"Motivated graduate seeking data-focused roles.\",\"experience\":[{\"title\":\"Intern\",\"org\":\"Campus Lab\",\"dates\":\"2024\",\"bullets\":[\"Built reports in SQL\"]}],\"education\":[{\"school\":\"State University\",\"degree\":\"B.S.\",\"field\":\"Information Systems\",\"year\":\"2025\"}],\"skills\":[\"Python\",\"SQL\"]}',NULL,'2026-03-28 23:44:49','2026-03-28 23:44:49'),(4,5,2,'My resume','{\"summary\"Hello I am jasmeet singh\"\",\"experience\":[bestbuy],\"education\":[],\"skills\":[]}',NULL,'2026-03-29 00:05:13','2026-03-29 00:14:15'),(8,8,2,'Professional resume','{\"summary\":\"Results-driven professional focused on measurable impact. I combine relevant skills with clear communication to deliver outcomes for teams.\",\"experience\":[{\"title\":\"Intern / Project Contributor\",\"org\":\"Company / Team\",\"dates\":\"YYYY - YYYY\",\"bullets\":[\"Led a small initiative end-to-end (ship, learn, improve) with measurable results.\",\"Improved a workflow/process and reduced time or errors by a tangible amount.\"]}],\"education\":[{\"school\":\"University\",\"degree\":\"Bachelors / Masters\",\"field\":\"Major / Program\",\"year\":\"YYYY\"}],\"skills\":[\"Communication\",\"Leadership\",\"Python\",\"SQL\"],\"projects\":[{\"title\":\"Project name\",\"stack\":[\"Python\",\"SQL\"],\"outcomes\":[\"Built a portfolio project that demonstrates real-world problem solving.\"]}]}',NULL,'2026-03-30 00:00:16','2026-03-30 00:00:16'),(9,8,1,'Minimal resume','{\"summary\":\"Early-career candidate focused on learning quickly and contributing with clear impact.\",\"experience\":[{\"title\":\"Role / Internship\",\"org\":\"Company / Team\",\"dates\":\"\",\"bullets\":[\"Add 1-2 impact bullets (what you did, how, and the result).\"]}],\"education\":[{\"school\":\"School\",\"degree\":\"\",\"field\":\"\",\"year\":\"\"}],\"skills\":[]}',NULL,'2026-03-30 00:00:33','2026-03-30 00:00:33'),(10,8,3,'Executive resume','{\"summary\":\"Executive-ready leader who drives strategy into execution. I align stakeholders, simplify ambiguity, and deliver high-impact outcomes through clear communication and systems thinking.\",\"highlights\":[\"Scaled a process or product by focusing on metrics, owners, and iteration cycles.\",\"Partnered cross-functionally to align priorities and deliver against business goals.\"],\"experience\":[{\"title\":\"Lead / Manager\",\"org\":\"Organization\",\"dates\":\"YYYY - YYYY\",\"bullets\":[\"Owned strategic roadmap milestones and translated them into execution plans for teams.\",\"Improved quality/reliability or delivery speed using data, experimentation, and stakeholder feedback.\"]}],\"education\":[{\"school\":\"University\",\"degree\":\"MBA / MS / PhD\",\"field\":\"Program\",\"year\":\"YYYY\"}],\"skills\":[\"Communication\",\"Leadership\",\"Agile\",\"Stakeholder Management\"],\"projects\":[{\"title\":\"Executive project / initiative\",\"stack\":[],\"outcomes\":[\"Defined success metrics and drove measurable improvements.\",\"Built repeatable processes and reduced operational friction.\"]}]}',NULL,'2026-03-30 00:01:07','2026-03-30 00:01:07'),(11,12,3,'Executive resume','{\"summary\":\"Executive-ready leader who drives strategy into execution. I align stakeholders, simplify ambiguity, and deliver high-impact outcomes through clear communication and systems thinking.\",\"experience\":[{\"title\":\"Lead / Manager\",\"org\":\"Organization\",\"dates\":\"YYYY - YYYY\",\"bullets\":[\"Owned strategic roadmap milestones and translated them into execution plans for teams.\",\"Improved quality/reliability or delivery speed using data, experimentation, and stakeholder feedback.\"]}],\"education\":[{\"school\":\"University\",\"degree\":\"MBA / MS / PhD\",\"field\":\"Program\",\"year\":\"YYYY\"}],\"skills\":[\"Communication\",\"Leadership\",\"Agile\",\"Stakeholder Management\"]}',NULL,'2026-03-30 00:27:05','2026-03-31 12:48:35'),(12,12,2,'Professional resume','{\"summary\":\"Results-driven professional focused on measurable impact. I combine relevant skills with clear communication to deliver outcomes for teams.\",\"experience\":[{\"title\":\"Intern / Project Contributor\",\"org\":\"Company / Team\",\"dates\":\"YYYY - YYYY\",\"bullets\":[\"Led a small initiative end-to-end (ship, learn, improve) with measurable results.\",\"Improved a workflow/process and reduced time or errors by a tangible amount.\"]}],\"education\":[{\"school\":\"University\",\"degree\":\"Bachelors / Masters\",\"field\":\"Major / Program\",\"year\":\"YYYY\"}],\"skills\":[\"Communication\",\"Leadership\",\"Python\",\"SQL\"],\"projects\":[{\"title\":\"Project name\",\"stack\":[\"Python\",\"SQL\"],\"outcomes\":[\"Built a portfolio project that demonstrates real-world problem solving.\"]}]}',NULL,'2026-03-30 00:27:06','2026-03-30 00:27:06'),(13,12,1,'Minimal resume','{\"summary\":\"Early-career candidate focused on learning quickly and contributing with clear impact.\",\"experience\":[{\"title\":\"Role / Internship\",\"org\":\"Company / Team\",\"dates\":\"\",\"bullets\":[\"Add 1-2 impact bullets (what you did, how, and the result).\"]}],\"education\":[{\"school\":\"School\",\"degree\":\"\",\"field\":\"\",\"year\":\"\"}],\"skills\":[]}',NULL,'2026-03-30 00:27:08','2026-03-30 00:27:08'),(14,12,1,'Minimal resume','{\"summary\":\"Early-career candidate focused on learning quickly and contributing with clear impact.\",\"experience\":[{\"title\":\"Role / Internship\",\"org\":\"Company / Team\",\"dates\":\"\",\"bullets\":[\"Add 1-2 impact bullets (what you did, how, and the result).\"]}],\"education\":[{\"school\":\"School\",\"degree\":\"\",\"field\":\"\",\"year\":\"\"}],\"skills\":[]}',NULL,'2026-03-31 12:53:52','2026-03-31 12:53:52'),(15,12,3,'Executive resume','{\"summary\":\"Executive-ready leader who drives strategy into execution. I align stakeholders, simplify ambiguity, and deliver high-impact outcomes through clear communication and systems thinking.\",\"highlights\":[\"Scaled a process or product by focusing on metrics, owners, and iteration cycles.\",\"Partnered cross-functionally to align priorities and deliver against business goals.\"],\"experience\":[{\"title\":\"Lead / Manager\",\"org\":\"Organization\",\"dates\":\"YYYY - YYYY\",\"bullets\":[\"Owned strategic roadmap milestones and translated them into execution plans for teams.\",\"Improved quality/reliability or delivery speed using data, experimentation, and stakeholder feedback.\"]}],\"education\":[{\"school\":\"University\",\"degree\":\"MBA / MS / PhD\",\"field\":\"Program\",\"year\":\"YYYY\"}],\"skills\":[\"Communication\",\"Leadership\",\"Agile\",\"Stakeholder Management\"],\"projects\":[{\"title\":\"Executive project / initiative\",\"stack\":[],\"outcomes\":[\"Defined success metrics and drove measurable improvements.\",\"Built repeatable processes and reduced operational friction.\"]}]}',NULL,'2026-03-31 12:53:58','2026-03-31 12:53:58');
/*!40000 ALTER TABLE `resumes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `saved_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `saved_jobs` (
  `user_id` int(10) unsigned NOT NULL,
  `job_id` int(10) unsigned NOT NULL,
  `saved_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`job_id`),
  KEY `fk_sj_job` (`job_id`),
  CONSTRAINT `fk_sj_job` FOREIGN KEY (`job_id`) REFERENCES `job_listings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sj_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `saved_jobs` WRITE;
/*!40000 ALTER TABLE `saved_jobs` DISABLE KEYS */;
INSERT INTO `saved_jobs` VALUES (5,5,'2026-03-29 02:06:47'),(8,1,'2026-03-30 00:01:27'),(8,11,'2026-03-30 00:01:30'),(8,18,'2026-03-30 00:01:32');
/*!40000 ALTER TABLE `saved_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `service_bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_bookings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `service_id` int(10) unsigned NOT NULL,
  `staff_user_id` int(10) unsigned DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `payment_status` enum('pending','paid','refunded') NOT NULL DEFAULT 'pending',
  `status` enum('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_sb_user` (`user_id`),
  KEY `fk_sb_svc` (`service_id`),
  CONSTRAINT `fk_sb_svc` FOREIGN KEY (`service_id`) REFERENCES `extra_services` (`id`),
  CONSTRAINT `fk_sb_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `service_bookings` WRITE;
/*!40000 ALTER TABLE `service_bookings` DISABLE KEYS */;
/*!40000 ALTER TABLE `service_bookings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `skills` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_skills_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `skills` WRITE;
/*!40000 ALTER TABLE `skills` DISABLE KEYS */;
INSERT INTO `skills` VALUES (15,'Agile'),(8,'AWS'),(3,'Communication'),(12,'Docker'),(10,'Excel'),(9,'Figma'),(5,'JavaScript'),(11,'Kubernetes'),(4,'Leadership'),(1,'Python'),(6,'React'),(13,'Salesforce'),(2,'SQL'),(14,'Tableau'),(7,'TypeScript');
/*!40000 ALTER TABLE `skills` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `staff_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_profiles` (
  `user_id` int(10) unsigned NOT NULL,
  `headline` varchar(255) DEFAULT NULL,
  `specialties` text DEFAULT NULL COMMENT 'Comma or JSON; keep flexible',
  `hourly_rate_cents` int(10) unsigned DEFAULT NULL,
  `years_experience` smallint(5) unsigned DEFAULT NULL,
  `accepting_bookings` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_staff_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `staff_profiles` WRITE;
/*!40000 ALTER TABLE `staff_profiles` DISABLE KEYS */;
INSERT INTO `staff_profiles` VALUES (2,'Certified career coach','Interviews, resumes, networking',NULL,8,1),(3,'Senior PM mentor','Product management, roadmaps, leadership',NULL,12,1),(5,'Engineering director — platform','System design, leveling, growth in engineering orgs',NULL,14,1),(6,'Principal product manager','Discovery, metrics, stakeholder management',NULL,10,1),(7,'Marketing executive — B2B','Brand, growth marketing, executive interviews',NULL,18,1),(8,'Lead coach — interviews & executive presence','Mock interviews, resume review, negotiation',NULL,9,1),(9,'Coach — career transitions & product storytelling','Career pivots, stakeholder alignment, communication',NULL,7,1),(10,'Coach — engineering resumes & system thinking','Engineering resumes, project storytelling, technical interview prep',NULL,6,1);
/*!40000 ALTER TABLE `staff_profiles` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `subscription_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subscription_plans` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(32) NOT NULL COMMENT 'basic|plus|premium',
  `name` varchar(120) NOT NULL,
  `stripe_price_id` varchar(255) DEFAULT NULL COMMENT 'Stripe Price id (price_...)',
  `price_monthly_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `resume_template_max` smallint(5) unsigned NOT NULL DEFAULT 1 COMMENT '9999 = effectively unlimited',
  `ai_suggestions_monthly` smallint(5) unsigned NOT NULL DEFAULT 0,
  `coach_sessions_monthly` smallint(5) unsigned NOT NULL DEFAULT 0,
  `mentor_consultations_monthly` smallint(5) unsigned NOT NULL DEFAULT 0,
  `job_search_level` enum('limited','advanced','full') NOT NULL DEFAULT 'limited',
  `resource_library` tinyint(1) NOT NULL DEFAULT 0,
  `progress_reports` tinyint(1) NOT NULL DEFAULT 0,
  `priority_booking` tinyint(1) NOT NULL DEFAULT 0,
  `roadmap_personalized` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_plan_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subscription_plans` WRITE;
/*!40000 ALTER TABLE `subscription_plans` DISABLE KEYS */;
INSERT INTO `subscription_plans` VALUES (1,'basic','Basic',NULL,0,1,0,0,0,'limited',0,0,0,0),(2,'plus','Plus','prod_UEhbY9P6Krw46B',1200,50,10,2,2,'advanced',1,1,0,0),(3,'premium','Premium','prod_UEhbYcuujFV8Zx',3900,9999,9999,9999,9999,'full',1,1,1,1);
/*!40000 ALTER TABLE `subscription_plans` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `usage_counters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usage_counters` (
  `user_id` int(10) unsigned NOT NULL,
  `period_ym` char(7) NOT NULL COMMENT 'YYYY-MM',
  `ai_suggestions_used` smallint(5) unsigned NOT NULL DEFAULT 0,
  `coach_sessions_used` smallint(5) unsigned NOT NULL DEFAULT 0,
  `mentor_sessions_used` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`,`period_ym`),
  CONSTRAINT `fk_uc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `usage_counters` WRITE;
/*!40000 ALTER TABLE `usage_counters` DISABLE KEYS */;
INSERT INTO `usage_counters` VALUES (5,'2026-03',3,0,2),(8,'2026-03',1,0,2),(12,'2026-03',4,0,2),(13,'2026-03',0,0,2);
/*!40000 ALTER TABLE `usage_counters` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user_interests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_interests` (
  `user_id` int(10) unsigned NOT NULL,
  `interest_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`interest_id`),
  KEY `fk_ui_interest` (`interest_id`),
  CONSTRAINT `fk_ui_interest` FOREIGN KEY (`interest_id`) REFERENCES `interests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ui_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user_interests` WRITE;
/*!40000 ALTER TABLE `user_interests` DISABLE KEYS */;
INSERT INTO `user_interests` VALUES (4,1),(4,3),(13,4);
/*!40000 ALTER TABLE `user_interests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_profiles` (
  `user_id` int(10) unsigned NOT NULL,
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `phone` varchar(40) DEFAULT NULL,
  `avatar_path` varchar(512) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `city` varchar(120) DEFAULT NULL,
  `country` varchar(120) DEFAULT NULL,
  `education_level` varchar(80) DEFAULT NULL,
  `linkedin_url` varchar(512) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user_profiles` WRITE;
/*!40000 ALTER TABLE `user_profiles` DISABLE KEYS */;
INSERT INTO `user_profiles` VALUES (1,'Admin','User',NULL,NULL,'Platform administrator',NULL,NULL,'',NULL),(2,'Alex','Coach',NULL,NULL,'Career coaching and interview prep.',NULL,NULL,'Masters',NULL),(3,'Jordan','Mitchell',NULL,NULL,'VP Product — roadmaps, leadership, and stakeholder alignment.',NULL,NULL,'MBA',NULL),(4,'Sam','Student',NULL,NULL,'Early-career job seeker.',NULL,NULL,'Bachelors',NULL),(5,'Priya','Nair',NULL,NULL,'Director of Engineering — platform, reliability, and growing ICs.','','','M.S. CS',''),(6,'Marcus','Chen',NULL,NULL,'Principal PM — B2B SaaS, APIs, and cross-functional leadership.',NULL,NULL,'MBA',NULL),(7,'Elena','Vasquez',NULL,NULL,'CMO — brand, demand generation, and marketing career pivots.',NULL,NULL,'B.A.',NULL),(8,'Tariq','Awad',NULL,NULL,'Career coach focused on interview performance and narrative clarity.','','','M.B.A.',''),(9,'Maria','Ross',NULL,NULL,'Coaching for product/tech transitions and stakeholder-ready communication.',NULL,NULL,'M.S.',NULL),(10,'Liam','Patel',NULL,NULL,'Resume + systems mindset coach for engineers targeting growth roles.',NULL,NULL,'B.Sc.',NULL),(11,'Super','Admin',NULL,NULL,'Full management access (demo).',NULL,NULL,'',NULL),(12,'Jasmeet','Singh',NULL,NULL,'','','','',''),(13,'Example','John',NULL,NULL,'Hello, I am example','Surrey','Canada','M.S. CS','');
/*!40000 ALTER TABLE `user_profiles` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_skills` (
  `user_id` int(10) unsigned NOT NULL,
  `skill_id` int(10) unsigned NOT NULL,
  `proficiency` tinyint(3) unsigned DEFAULT NULL COMMENT '1-5 optional',
  PRIMARY KEY (`user_id`,`skill_id`),
  KEY `fk_us_skill` (`skill_id`),
  CONSTRAINT `fk_us_skill` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_us_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user_skills` WRITE;
/*!40000 ALTER TABLE `user_skills` DISABLE KEYS */;
INSERT INTO `user_skills` VALUES (4,1,NULL),(4,3,NULL),(5,1,NULL),(5,2,NULL),(5,3,NULL),(5,4,NULL),(5,5,NULL),(12,3,NULL),(12,8,NULL),(12,10,NULL),(12,15,NULL),(13,7,NULL),(13,9,NULL),(13,15,NULL);
/*!40000 ALTER TABLE `user_skills` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user_subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_subscriptions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `plan_id` int(10) unsigned NOT NULL,
  `status` enum('active','cancelled','past_due','trialing') NOT NULL DEFAULT 'active',
  `current_period_start` date NOT NULL,
  `current_period_end` date NOT NULL,
  `external_ref` varchar(128) DEFAULT NULL COMMENT 'Stripe subscription id, etc.',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sub_user` (`user_id`),
  KEY `fk_sub_plan` (`plan_id`),
  CONSTRAINT `fk_sub_plan` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`),
  CONSTRAINT `fk_sub_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user_subscriptions` WRITE;
/*!40000 ALTER TABLE `user_subscriptions` DISABLE KEYS */;
INSERT INTO `user_subscriptions` VALUES (1,4,1,'active','2026-03-28','2027-03-28',NULL,'2026-03-28 23:44:48'),(2,5,3,'active','2026-03-29','2027-03-29',NULL,'2026-03-28 23:45:50'),(3,8,3,'active','2026-03-30','2026-04-30','cs_test_a1G0yCZdoXYgzCcxHT88tFoOiDJhRi16o2wcqwencOtPLpBBNVrgOtBWGr','2026-03-29 23:39:08'),(4,12,3,'active','2026-03-30','2026-04-30','cs_test_a1azjSuZtIjkr8D6kgyNcD4hvUjFt1kQztfpsXNq9zGfNmWh8xCojgR9Wp','2026-03-30 00:18:14'),(5,13,2,'active','2026-03-30','2026-04-30','cs_test_a1ZtKejMbF8UPa6miff0uIoKeHc6RWRCS33fs2orOQ6UBwFqcoApoMTCdd','2026-03-30 12:03:31');
/*!40000 ALTER TABLE `user_subscriptions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('student','coach','mentor','admin') NOT NULL DEFAULT 'student',
  `status` enum('active','suspended','pending') NOT NULL DEFAULT 'active',
  `email_verified_at` datetime DEFAULT NULL,
  `stripe_customer_id` varchar(255) DEFAULT NULL COMMENT 'Stripe Customer id (cus_...)',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin@careercoach.local','$2y$10$LoGh0bgXIzbCxbKzVu8wreVHCUnTClI0pIpgmPG6mioEwyuChG44u','admin','active',NULL,NULL,'2026-03-28 23:44:48','2026-03-28 23:44:48'),(2,'coach@careercoach.local','$2y$10$uP97kgMQYAiUBnZ76HChxuWSu0N7VUcxxq/OM9sSj4./zIVtPE1uK','coach','active',NULL,NULL,'2026-03-28 23:44:48','2026-03-28 23:44:48'),(3,'jordan.mitchell@example.com','$2y$10$l2pTv9pVT5XF509MiJQjQeUB4OKTaeV1rnmt9w3IvS8jfKIVAx0Pu','mentor','active',NULL,NULL,'2026-03-28 23:44:48','2026-03-29 00:26:10'),(4,'student@careercoach.local','$2y$10$zep7fUWiPU2lGW4QBvJ7n.J82Y9YAhAIpgjHx9AzksXC59tFnvNcW','student','active',NULL,NULL,'2026-03-28 23:44:48','2026-03-28 23:44:48'),(5,'priya.nair@mentor.example','$2y$10$KjwDn0CQYATkzC.VVAYj7uSR/m6tRr7OSMP8SwxWHel7uQsXx.8Gi','mentor','active',NULL,NULL,'2026-03-28 23:45:50','2026-03-29 00:26:10'),(6,'marcus.chen@industrymentors.demo','$2y$10$l2pTv9pVT5XF509MiJQjQeUB4OKTaeV1rnmt9w3IvS8jfKIVAx0Pu','mentor','active',NULL,NULL,'2026-03-29 00:26:10','2026-03-29 00:26:10'),(7,'elena.vasquez@careerpath.sample','$2y$10$l2pTv9pVT5XF509MiJQjQeUB4OKTaeV1rnmt9w3IvS8jfKIVAx0Pu','mentor','active',NULL,NULL,'2026-03-29 00:26:10','2026-03-29 00:26:10'),(8,'tariq.awad@coach.example','$2y$10$seS3lqqhPw57NLO3FyREaeO41IOrIHDnYvYC3NG2ImCV8aeVgLc7G','coach','active',NULL,'cus_UF3eLEjcKtIFFG','2026-03-29 23:39:08','2026-03-29 23:49:40'),(9,'maria.ross@coach.example','$2y$10$uP97kgMQYAiUBnZ76HChxuWSu0N7VUcxxq/OM9sSj4./zIVtPE1uK','coach','active',NULL,NULL,'2026-03-29 23:49:40','2026-03-29 23:49:40'),(10,'liam.patel@coach.example','$2y$10$uP97kgMQYAiUBnZ76HChxuWSu0N7VUcxxq/OM9sSj4./zIVtPE1uK','coach','suspended',NULL,NULL,'2026-03-29 23:49:40','2026-03-30 00:51:27'),(11,'superadmin@careercoach.local','$2y$10$Mjz3OgjZ2VVsRqvIyNyeXu5BGeBSzjcDHsPUFIvxUe2CGVjKViT6O','admin','active',NULL,NULL,'2026-03-30 00:08:28','2026-03-30 00:08:28'),(12,'jassoffline586@gmail.com','$2y$10$gzT/sqhv9hyJj.On95sM0OC.lFM0uxGumdnRxxuesBddEt.8oeFIK','student','active',NULL,'cus_UF4G9kr5IAQIIK','2026-03-30 00:18:14','2026-03-30 00:20:30'),(13,'example@gmail.com','$2y$10$bBjh4PcJr.6V9Kg6MWjH8OXwu1YdfT54fO2uZA4PC6RCzLARqPAJm','student','active',NULL,'cus_UFFddNeOyRvoOi','2026-03-30 12:03:31','2026-03-30 12:06:09');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

