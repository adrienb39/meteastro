ALTER TABLE `users`
    ADD COLUMN `is_admin` TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE `astronomie`
    ADD COLUMN `moderation_status` VARCHAR(20) NOT NULL DEFAULT 'pending',
    ADD COLUMN `rejection_reason` TEXT DEFAULT NULL,
    ADD COLUMN `reviewed_at` DATETIME DEFAULT NULL,
    ADD COLUMN `reviewed_by` INT(11) DEFAULT NULL,
    ADD INDEX `IDX_ASTRONOMIE_MODERATION_STATUS` (`moderation_status`);

ALTER TABLE `meteorologie`
    ADD COLUMN `moderation_status` VARCHAR(20) NOT NULL DEFAULT 'pending',
    ADD COLUMN `rejection_reason` TEXT DEFAULT NULL,
    ADD COLUMN `reviewed_at` DATETIME DEFAULT NULL,
    ADD COLUMN `reviewed_by` INT(11) DEFAULT NULL,
    ADD INDEX `IDX_METEOROLOGIE_MODERATION_STATUS` (`moderation_status`);

UPDATE `astronomie`
SET `moderation_status` = IF(`verified` = 1, 'approved', 'pending');

UPDATE `meteorologie`
SET `moderation_status` = IF(`verified` = 1, 'approved', 'pending');

UPDATE `users`
SET `is_admin` = 1
WHERE LOWER(`email`) = LOWER('meteastro.contact@gmail.com');
