-- ============================================================
--  IFFI360 - Full Real-Time MySQL Database
--  Database: system
-- ============================================================

CREATE DATABASE IF NOT EXISTS `system`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `system`;

-- ============================================================
--  TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(20)      NOT NULL,
  `email`         VARCHAR(255)     NOT NULL,
  `password`      VARCHAR(255)     NOT NULL,
  `dateofbirth`   DATE             NOT NULL,
  `gender`        ENUM('Male','Female','Other') NOT NULL,
  `profile_image` VARCHAR(255)     DEFAULT NULL,
  `role`          ENUM('user','admin') NOT NULL DEFAULT 'user',
  `is_active`     TINYINT(1)       NOT NULL DEFAULT 1,
  `last_login`    TIMESTAMP        NULL DEFAULT NULL,
  `created_at`    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email`    (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: user_images
-- ============================================================
CREATE TABLE IF NOT EXISTS `user_images` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED  NOT NULL,
  `filename`      VARCHAR(255)  NOT NULL,
  `original_name` VARCHAR(255)  NOT NULL,
  `file_path`     VARCHAR(500)  NOT NULL,
  `mime_type`     VARCHAR(100)  NOT NULL,
  `file_size`     INT UNSIGNED  NOT NULL,
  `is_active`     TINYINT(1)    NOT NULL DEFAULT 1,
  `uploaded_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id`     (`user_id`),
  KEY `idx_user_active` (`user_id`, `is_active`),
  CONSTRAINT `fk_user_images_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: tasks
-- ============================================================
CREATE TABLE IF NOT EXISTS `tasks` (
  `id`          INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED   NOT NULL,
  `title`       VARCHAR(200)   NOT NULL,
  `description` TEXT           DEFAULT NULL,
  `priority`    ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `status`      ENUM('pending','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
  `category`    VARCHAR(50)    DEFAULT 'General',
  `due_date`    DATE           DEFAULT NULL,
  `due_time`    TIME           DEFAULT NULL,
  `completed_at` TIMESTAMP     NULL DEFAULT NULL,
  `created_at`  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id`   (`user_id`),
  KEY `idx_status`    (`status`),
  KEY `idx_due_date`  (`due_date`),
  KEY `idx_priority`  (`priority`),
  CONSTRAINT `fk_tasks_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: notifications
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED  NOT NULL,
  `title`      VARCHAR(150)  NOT NULL,
  `message`    VARCHAR(500)  NOT NULL,
  `type`       ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  `icon`       VARCHAR(60)   NOT NULL DEFAULT 'fas fa-bell',
  `is_read`    TINYINT(1)    NOT NULL DEFAULT 0,
  `link`       VARCHAR(255)  DEFAULT NULL,
  `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_unread` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: activity_log
-- ============================================================
CREATE TABLE IF NOT EXISTS `activity_log` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED  NOT NULL,
  `action`      VARCHAR(100)  NOT NULL,
  `description` VARCHAR(500)  NOT NULL,
  `icon`        VARCHAR(60)   NOT NULL DEFAULT 'fas fa-circle',
  `color`       VARCHAR(20)   NOT NULL DEFAULT 'blue',
  `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id`  (`user_id`),
  KEY `idx_created`  (`created_at`),
  CONSTRAINT `fk_activity_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  SAMPLE DATA
-- ============================================================

INSERT IGNORE INTO `users` (`username`, `email`, `password`, `dateofbirth`, `gender`, `role`) VALUES
('admin',      'admin@iffi360.com',  '$2y$12$6T2iS/aDpSKPdVb7YuDnXeGqVJ8yFkL7A1zMpWNBXHcD3QeK5rT7u', '1990-01-15', 'Male',   'admin'),
('john_doe',   'john@example.com',   '$2y$12$9Kv1RXzPmN3oQLw8BtYcAeH5uJ2dFk0sC4nVpWMBXIeD6ReL8sU9v', '1995-06-22', 'Male',   'user'),
('jane_smith', 'jane@example.com',   '$2y$12$3Lw2SYaQmO4pRMx9CuZdBeI6vK3eGl1tD5oWqNBYJfE7SfM0tV0w', '1998-11-30', 'Female', 'user');

-- Sample tasks for user 1 (admin)
INSERT IGNORE INTO `tasks` (`user_id`,`title`,`description`,`priority`,`status`,`category`,`due_date`) VALUES
(1,'Set up project structure','Initialize folders, config files and database','high','completed','Development','2024-01-10'),
(1,'Design login & register pages','Build responsive auth UI with validation','high','completed','Design','2024-01-12'),
(1,'Build dashboard layout','Sidebar, stats cards, profile section','medium','completed','Development','2024-01-15'),
(1,'Add profile image upload','Allow users to upload and change profile photos','medium','in_progress','Development','2024-02-01'),
(1,'Implement real-time notifications','AJAX polling for live notification badge','high','in_progress','Development','2024-02-05'),
(1,'Write API endpoints','JSON API for tasks, stats, activity feed','medium','pending','Development','2024-02-10'),
(1,'Add task management module','Full CRUD tasks with priorities and due dates','urgent','pending','Development','2024-02-12'),
(1,'User roles & permissions','Admin vs regular user access control','low','pending','Security','2024-02-20'),
(1,'Mobile responsive fixes','Fix sidebar and cards on small screens','low','pending','Design','2024-02-25'),
(1,'Deploy to production','Set up server, SSL, domain','urgent','pending','DevOps','2024-03-01');

-- Sample notifications for user 1
INSERT IGNORE INTO `notifications` (`user_id`,`title`,`message`,`type`,`icon`) VALUES
(1,'Welcome to IFFI360!','Your account has been set up successfully. Start by creating your first task.','success','fas fa-party-horn'),
(1,'Task Due Soon','Task "Add profile image upload" is due in 2 days.','warning','fas fa-clock'),
(1,'New Feature Available','Real-time notifications are now live on your dashboard.','info','fas fa-bell'),
(1,'Profile Incomplete','Add a profile photo to complete your account setup.','info','fas fa-user-circle');

-- Sample activity for user 1
INSERT IGNORE INTO `activity_log` (`user_id`,`action`,`description`,`icon`,`color`) VALUES
(1,'task_completed','Completed task: Design login & register pages','fas fa-check-circle','green'),
(1,'task_completed','Completed task: Set up project structure','fas fa-check-circle','green'),
(1,'task_created','Created new task: Add task management module','fas fa-plus-circle','blue'),
(1,'profile_updated','Updated profile information','fas fa-user-edit','purple'),
(1,'task_created','Created new task: Deploy to production','fas fa-plus-circle','blue'),
(1,'login','Logged in to dashboard','fas fa-sign-in-alt','indigo');

