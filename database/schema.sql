-- ============================================================
-- The Pit Gym — Database schema + seed data
-- Safe to re-run: it DROPS and recreates all tables.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `pit_gym`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pit_gym`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `enquiries`;
DROP TABLE IF EXISTS `plans`;
DROP TABLE IF EXISTS `testimonials`;
DROP TABLE IF EXISTS `classes`;
DROP TABLE IF EXISTS `trainers`;
DROP TABLE IF EXISTS `admin_users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- admin_users ----------
CREATE TABLE `admin_users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(50)  NOT NULL,
  `email`         VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('admin','editor') NOT NULL DEFAULT 'admin',
  `last_login`    DATETIME NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- trainers ----------
CREATE TABLE `trainers` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100) NOT NULL,
  `slug`        VARCHAR(120) NOT NULL,
  `title`       VARCHAR(120) NOT NULL,
  `bio`         TEXT NOT NULL,
  `specialties` VARCHAR(255) NOT NULL DEFAULT '',
  `image`       VARCHAR(255) NOT NULL,
  `instagram`   VARCHAR(100) NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order`  SMALLINT NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_trainer_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- classes ----------
CREATE TABLE `classes` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`             VARCHAR(100) NOT NULL,
  `slug`             VARCHAR(120) NOT NULL,
  `description`      TEXT NOT NULL,
  `image`            VARCHAR(255) NOT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL,
  `difficulty`       ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
  `trainer_id`       INT UNSIGNED NULL,
  `schedule`         VARCHAR(150) NOT NULL DEFAULT '',
  `is_featured`      TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order`       SMALLINT NOT NULL DEFAULT 0,
  `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_class_slug` (`slug`),
  KEY `idx_class_trainer` (`trainer_id`),
  CONSTRAINT `fk_class_trainer` FOREIGN KEY (`trainer_id`)
    REFERENCES `trainers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- testimonials ----------
CREATE TABLE `testimonials` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_name`   VARCHAR(100) NOT NULL,
  `member_title`  VARCHAR(120) NOT NULL DEFAULT '',
  `review`        TEXT NOT NULL,
  `rating`        TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `before_image`  VARCHAR(255) NULL DEFAULT NULL,
  `after_image`   VARCHAR(255) NULL DEFAULT NULL,
  `result_note`   VARCHAR(120) NOT NULL DEFAULT '',
  `is_featured`   TINYINT(1) NOT NULL DEFAULT 0,
  `is_approved`   TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- plans ----------
CREATE TABLE `plans` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           VARCHAR(80) NOT NULL,
  `slug`           VARCHAR(100) NOT NULL,
  `tagline`        VARCHAR(160) NOT NULL DEFAULT '',
  `price`          DECIMAL(10,2) NOT NULL,
  `billing_period` VARCHAR(20) NOT NULL DEFAULT 'month',
  `features`       TEXT NOT NULL COMMENT 'One feature per line',
  `is_popular`     TINYINT(1) NOT NULL DEFAULT 0,
  `is_active`      TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order`     SMALLINT NOT NULL DEFAULT 0,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_plan_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- enquiries ----------
CREATE TABLE `enquiries` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `phone`      VARCHAR(30) NULL,
  `interest`   VARCHAR(80) NOT NULL DEFAULT 'Free Trial',
  `message`    TEXT NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_enquiry_read` (`is_read`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- login_attempts (rate limiting: 5 / IP / 10 min) ----------
CREATE TABLE `login_attempts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address`   VARCHAR(45) NOT NULL,
  `username`     VARCHAR(150) NOT NULL DEFAULT '',
  `attempted_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_attempt_ip_time` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin login:  username "admin"  /  password "PitAdmin@2026"  (CHANGE AFTER FIRST LOGIN)
INSERT INTO `admin_users` (`username`,`email`,`password_hash`,`role`) VALUES
('admin','admin@thepitgym.local','$2y$10$Q2/qvzDQNO9gtLrUVn96pOecpikomdBNNhEFiOcKux0bQFsszbzpu','admin');

INSERT INTO `trainers` (`name`,`slug`,`title`,`bio`,`specialties`,`image`,`instagram`,`is_featured`,`sort_order`) VALUES
('Marcus Vale','marcus-vale','Head of Strength',
 'Former national powerlifting medallist with 14 years coaching elite athletes and executives. Marcus builds strength that lasts through precise programming and uncompromising technique.',
 'Powerlifting, Hypertrophy, Strength Programming',
 'https://images.unsplash.com/photo-1567013127542-490d757e51fc?auto=format&fit=crop&w=800&q=80','@marcusvale.pit',1,1),
('Sienna Cross','sienna-cross','HIIT & Conditioning Lead',
 'Sienna designs high-intensity sessions that torch fat and sharpen endurance. A certified sports scientist, she turns data into relentless, rewarding workouts.',
 'HIIT, Metabolic Conditioning, Fat Loss',
 'https://images.unsplash.com/photo-1594381898411-846e7d193883?auto=format&fit=crop&w=800&q=80','@sienna.cross',1,2),
('Rafael Okoye','rafael-okoye','Boxing & Combat Coach',
 'A former professional boxer, Rafael blends footwork, power and discipline into sessions that build confidence as much as fitness.',
 'Boxing, Combat Conditioning, Agility',
 'https://images.unsplash.com/photo-1583454110551-21f2fa2afe61?auto=format&fit=crop&w=800&q=80','@rafa.okoye',1,3),
('Anika Rao','anika-rao','Yoga & Mobility Director',
 'With 10 years of teaching experience, Anika restores balance through mindful flow, mobility work and breath training for high-performance bodies.',
 'Vinyasa Yoga, Mobility, Recovery',
 'https://images.unsplash.com/photo-1518611012118-696072aa579a?auto=format&fit=crop&w=800&q=80','@anika.flow',0,4);

INSERT INTO `classes` (`name`,`slug`,`description`,`image`,`duration_minutes`,`difficulty`,`trainer_id`,`schedule`,`is_featured`,`sort_order`) VALUES
('Iron Foundations','iron-foundations',
 'Master the big lifts — squat, bench, deadlift and press — with small-group coaching and structured progression.',
 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1200&q=80',60,'intermediate',1,'Mon, Wed, Fri · 6:30 AM',1,1),
('Inferno HIIT','inferno-hiit',
 'Forty-five minutes of intervals, kettlebells and sleds. Maximum output, minimum wasted time.',
 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&w=1200&q=80',45,'advanced',2,'Tue, Thu · 7:00 AM & 6:00 PM',1,2),
('Gold Standard Boxing','gold-standard-boxing',
 'Pad work, bag rounds and footwork drills taught by a former pro. No experience required, no mercy given.',
 'https://images.unsplash.com/photo-1549060279-7e168fcee0c2?auto=format&fit=crop&w=1200&q=80',60,'intermediate',3,'Mon, Thu · 7:30 PM',1,3),
('Ember Flow Yoga','ember-flow-yoga',
 'A strong, grounding vinyasa practice that builds flexibility, balance and calm.',
 'https://images.unsplash.com/photo-1518611012118-696072aa579a?auto=format&fit=crop&w=1200&q=80',60,'beginner',4,'Tue, Sat · 8:00 AM',0,4),
('Power Hour Barbell','power-hour-barbell',
 'Olympic lifting and heavy compound complexes for experienced lifters chasing new personal bests.',
 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=1200&q=80',75,'advanced',1,'Sat · 9:30 AM',0,5),
('Sunrise Mobility','sunrise-mobility',
 'A gentle 30-minute reset of hips, spine and shoulders to start the day moving freely.',
 'https://images.unsplash.com/photo-1540497077202-7c8a3999166f?auto=format&fit=crop&w=1200&q=80',30,'beginner',4,'Daily · 6:00 AM',0,6);

INSERT INTO `testimonials` (`member_name`,`member_title`,`review`,`rating`,`result_note`,`is_featured`,`is_approved`) VALUES
('Aarav Mehta','Founder, Fintech Startup','The Pit is the only gym that matches the standard I hold my business to. Immaculate facilities, coaches who actually care, and results in 12 weeks.',5,'9 kg lighter in 12 weeks',1,1),
('Priya Nair','Corporate Lawyer','I travel constantly and still never miss a session. The Elite plan pays for itself — Sienna''s HIIT classes changed my energy completely.',5,'',1,1),
('Daniel Roberts','Retired Marine','Marcus rebuilt my deadlift and my confidence after a back injury. Serious coaching, zero ego.',5,'Deadlift 100 kg to 160 kg',1,1),
('Kavya Sharma','Architect','The atmosphere is unlike anywhere else — quiet luxury, serious training. Ember Flow Yoga is my weekly sanctuary.',4,'',0,1),
('Rohan Kapoor','Cricketer','Gold Standard Boxing improved my footwork and stamina more than any other training I''ve done.',5,'Stamina up 30% in 10 weeks',1,1),
('Meera Iyer','Product Designer','Beautiful space, spotless locker rooms and a community that pushes you. Worth every rupee.',5,'',0,1);

INSERT INTO `plans` (`name`,`slug`,`tagline`,`price`,`billing_period`,`features`,`is_popular`,`is_active`,`sort_order`) VALUES
('Essential','essential','Everything you need to start strong',4999.00,'month',
 'Full gym floor access (6 AM – 10 PM)\n2 group classes per week\nLocker & towel service\nQuarterly body assessment\nMobile app booking',0,1,1),
('Elite','elite','Our most-loved membership',8999.00,'month',
 'Unlimited 24/7 gym access\nUnlimited group classes\n2 personal training sessions / month\nSauna & recovery lounge\nMonthly body composition scan\nGuest pass (2 / month)',1,1,2),
('Black','black','The complete Pit experience',15999.00,'month',
 'Everything in Elite\n8 personal training sessions / month\nCustom nutrition & programming\nPriority class booking\nPrivate locker & towel concierge\nUnlimited guest access\nFree merchandise kit',0,1,3);

INSERT INTO `enquiries` (`name`,`email`,`phone`,`interest`,`message`,`ip_address`,`is_read`) VALUES
('Sample Visitor','visitor@example.com','+91 98765 43210','Free Trial','Hi, I would like to book a free trial session this weekend.','127.0.0.1',0),
('Test Enquirer','test@example.com',NULL,'Elite Membership','Can you share details on corporate membership packages?','127.0.0.1',1);
