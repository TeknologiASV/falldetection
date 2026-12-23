ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS `buildings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `building_name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_buildings_name` (`building_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `floors` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `building_id` INT UNSIGNED NOT NULL,
    `floor_name` VARCHAR(100) NOT NULL,
    `floor_number` VARCHAR(30) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_floors_building_number` (`building_id`, `floor_number`),
    KEY `idx_floors_building` (`building_id`),
    CONSTRAINT `fk_floors_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rooms` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `floor_id` INT UNSIGNED NOT NULL,
    `room_name` VARCHAR(100) NOT NULL,
    `room_number` VARCHAR(50) NOT NULL,
    `description` TEXT NULL,
    `room_image` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rooms_floor_number` (`floor_id`, `room_number`),
    KEY `idx_rooms_floor` (`floor_id`),
    CONSTRAINT `fk_rooms_floor` FOREIGN KEY (`floor_id`) REFERENCES `floors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `device_room_assignments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `device_id` BIGINT UNSIGNED NOT NULL,
    `room_id` INT UNSIGNED NOT NULL,
    `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `unassigned_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_assignment_device_current` (`device_id`, `unassigned_at`),
    KEY `idx_assignment_room` (`room_id`),
    CONSTRAINT `fk_assignment_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`),
    CONSTRAINT `fk_assignment_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Convert the earlier MVP role names without changing account credentials.
UPDATE `users` SET `role` = 'sadmin' WHERE `username` = 'sadmin';

-- Seed sadmin only when absent. Existing sadmin passwords are left unchanged.
INSERT INTO `users` (`name`, `username`, `password`, `salt`, `role`, `is_active`)
SELECT
    'System Administrator',
    'sadmin',
    '$2y$12$DxgEvFSmMQrYOLitHQe.AuKRfVNxkc6IgrZSDTUtpzuUNHatVuIum',
    '7e14b4de8b08803a51cc6bf4dbbd47ca175902fb4386dc198aac3887e0023e23',
    'sadmin',
    1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `username` = 'sadmin');
