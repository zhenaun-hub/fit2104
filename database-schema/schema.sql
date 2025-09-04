SET NAMES utf8mb4;
SET
FOREIGN_KEY_CHECKS = 0;

-- Drop existing tables (if any) to allow re-creation (incase i rerun this sql script again)
DROP TABLE IF EXISTS `volunteer_event`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `events`;
DROP TABLE IF EXISTS `volunteers`;
DROP TABLE IF EXISTS `organisations`;
DROP TABLE IF EXISTS `contact_messages`;

SET
FOREIGN_KEY_CHECKS = 1;


-- Users are created after volunteers to allow FK to volunteers


CREATE TABLE `organisations`
(
    `organisation_id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `org_name`                 VARCHAR(200) NOT NULL,
    `contact_person_full_name` VARCHAR(200) NOT NULL,
    `email`                    VARCHAR(254) NULL,
    `phone`                    VARCHAR(30) NULL,
    PRIMARY KEY (`organisation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE `volunteers`
(
    `volunteer_id`    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name`       VARCHAR(200) NOT NULL,
    `email`           VARCHAR(254) NULL,
    `phone`           VARCHAR(30) NULL,
    `skills`          TEXT NULL,
    `profile_picture` VARCHAR(512) NULL,
    `status`          TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=inactive, 1=active',
    PRIMARY KEY (`volunteer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `users`
(
    `user_id`       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username`      VARCHAR(100)    NOT NULL,
    `password`      VARCHAR(255)    NOT NULL,
    `is_admin`      TINYINT(1)      NOT NULL DEFAULT 0,
    `volunteer_id`  BIGINT UNSIGNED NULL,
    PRIMARY KEY (`user_id`),
    UNIQUE KEY `uk_users_username` (`username`),
    UNIQUE KEY `uk_users_volunteer_id` (`volunteer_id`),
    CONSTRAINT `fk_users_volunteer`
        FOREIGN KEY (`volunteer_id`) REFERENCES `volunteers` (`volunteer_id`)
            ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE `events`
(
    `event_id`        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title`           VARCHAR(200) NOT NULL,
    `location`        VARCHAR(255) NULL,
    `description`     TEXT NULL,
    `date`            DATETIME     NOT NULL,
    `organisation_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`event_id`),
    KEY               `idx_events_organisation_id` (`organisation_id`),
    CONSTRAINT `fk_events_organisation`
        FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`organisation_id`)
            ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE `volunteer_event`
(
    `event_id`     BIGINT UNSIGNED NOT NULL,
    `volunteer_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`event_id`, `volunteer_id`),
    KEY            `idx_volunteer_event_volunteer_id` (`volunteer_id`),
    CONSTRAINT `fk_volunteer_event_event`
        FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`)
            ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_volunteer_event_volunteer`
        FOREIGN KEY (`volunteer_id`) REFERENCES `volunteers` (`volunteer_id`)
            ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE `contact_messages`
(
    `contact_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name`  VARCHAR(200)     NOT NULL,
    `email`      VARCHAR(254)     NOT NULL,
    `phone`      VARCHAR(30)      NULL,
    `message`    TEXT             NOT NULL,
    `replied`    TINYINT(1)       NOT NULL DEFAULT 0,
    `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `replied_at` DATETIME         NULL     DEFAULT NULL,
    PRIMARY KEY (`contact_id`),
    KEY `idx_contact_messages_replied` (`replied`),
    KEY `idx_contact_messages_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


