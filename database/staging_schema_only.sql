-- eDoc Staging schema only. No patient rows, no demo accounts, no passwords.
-- Import into a dedicated Staging MySQL/MariaDB database (never production Aiven).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `specialties` (
  `id` int NOT NULL,
  `sname` varchar(80) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `facility` (
  `facility_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `city` varchar(80) NOT NULL,
  `area_label` varchar(80) NOT NULL,
  `is_demo` tinyint(1) NOT NULL DEFAULT 0,
  `record_source` varchar(40) NOT NULL DEFAULT 'staging',
  `verification_status` varchar(40) NOT NULL DEFAULT 'unverified',
  PRIMARY KEY (`facility_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `admin` (
  `aemail` varchar(255) NOT NULL,
  `apassword` varchar(255) DEFAULT NULL,
  `is_demo` tinyint(1) NOT NULL DEFAULT 0,
  `record_source` varchar(40) NOT NULL DEFAULT 'staging',
  PRIMARY KEY (`aemail`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `webuser` (
  `email` varchar(255) NOT NULL,
  `usertype` char(1) DEFAULT NULL,
  `is_demo` tinyint(1) NOT NULL DEFAULT 0,
  `record_source` varchar(40) NOT NULL DEFAULT 'staging',
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `doctor` (
  `docid` int NOT NULL AUTO_INCREMENT,
  `docemail` varchar(255) DEFAULT NULL,
  `docname` varchar(255) DEFAULT NULL,
  `docpassword` varchar(255) DEFAULT NULL,
  `docnic` varchar(32) DEFAULT NULL,
  `doctel` varchar(32) DEFAULT NULL,
  `specialties` int NOT NULL,
  `facility_id` int DEFAULT NULL,
  `avatar_kind` varchar(32) NOT NULL DEFAULT 'initials',
  `is_demo` tinyint(1) NOT NULL DEFAULT 0,
  `record_source` varchar(40) NOT NULL DEFAULT 'staging',
  `verification_status` varchar(40) NOT NULL DEFAULT 'unverified',
  PRIMARY KEY (`docid`),
  UNIQUE KEY `doctor_email` (`docemail`),
  KEY `specialties` (`specialties`),
  KEY `facility_id` (`facility_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `patient` (
  `pid` int NOT NULL AUTO_INCREMENT,
  `pemail` varchar(255) DEFAULT NULL,
  `pname` varchar(255) DEFAULT NULL,
  `ppassword` varchar(255) DEFAULT NULL,
  `paddress` varchar(255) DEFAULT NULL,
  `pnic` varchar(32) DEFAULT NULL,
  `pdob` date DEFAULT NULL,
  `ptel` varchar(32) DEFAULT NULL,
  `is_demo` tinyint(1) NOT NULL DEFAULT 0,
  `record_source` varchar(40) NOT NULL DEFAULT 'staging',
  `verification_status` varchar(40) NOT NULL DEFAULT 'unverified',
  PRIMARY KEY (`pid`),
  UNIQUE KEY `patient_email` (`pemail`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `schedule` (
  `scheduleid` int NOT NULL AUTO_INCREMENT,
  `docid` varchar(255) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `scheduledate` date DEFAULT NULL,
  `scheduletime` time DEFAULT NULL,
  `nop` int DEFAULT NULL,
  `is_demo` tinyint(1) NOT NULL DEFAULT 0,
  `record_source` varchar(40) NOT NULL DEFAULT 'staging',
  `verification_status` varchar(40) NOT NULL DEFAULT 'unverified',
  PRIMARY KEY (`scheduleid`),
  KEY `docid` (`docid`),
  UNIQUE KEY `schedule_slot` (`docid`, `scheduledate`, `scheduletime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `appointment` (
  `appoid` int NOT NULL AUTO_INCREMENT,
  `pid` int DEFAULT NULL,
  `apponum` int DEFAULT NULL,
  `scheduleid` int DEFAULT NULL,
  `appodate` date DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `is_demo` tinyint(1) NOT NULL DEFAULT 0,
  `record_source` varchar(40) NOT NULL DEFAULT 'staging',
  `verification_status` varchar(40) NOT NULL DEFAULT 'unverified',
  PRIMARY KEY (`appoid`),
  KEY `pid` (`pid`),
  KEY `scheduleid` (`scheduleid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ai_noshow_shadow` (
  `shadow_id` int NOT NULL AUTO_INCREMENT,
  `appoid` int NOT NULL,
  `status` varchar(32) NOT NULL,
  `skip_reason` varchar(255) DEFAULT NULL,
  `raw_score` double DEFAULT NULL,
  `calibrated_score` double DEFAULT NULL,
  `risk_band` varchar(32) DEFAULT NULL,
  `recommended_admin_action` varchar(160) DEFAULT NULL,
  `model_version` varchar(80) DEFAULT NULL,
  `ood_warnings` varchar(512) DEFAULT NULL,
  `scored_at` datetime NOT NULL,
  PRIMARY KEY (`shadow_id`),
  KEY `appoid` (`appoid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
